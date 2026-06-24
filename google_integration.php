<?php

// Ensure the OAuth endpoints always share the same session settings as the app
$sessionDir = __DIR__ . '/uploads/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}

if (session_status() === PHP_SESSION_NONE) {
    if (session_name() !== 'MCQ_SESSID') {
        session_name('MCQ_SESSID');
    }

    if (is_dir($sessionDir)) {
        session_save_path($sessionDir);
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    $cookieParams = [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ];

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($cookieParams);
    } else {
        session_set_cookie_params(
            $cookieParams['lifetime'],
            $cookieParams['path'] . '; samesite=' . $cookieParams['samesite'],
            $cookieParams['domain'],
            $cookieParams['secure'],
            $cookieParams['httponly']
        );
    }

    session_start();
}

if (!isset($_SESSION['faculty_id']) && isset($_SESSION['id'])) {
    $_SESSION['faculty_id'] = (int) $_SESSION['id'];
}

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Forms;
use Google\Service\Forms\BatchUpdateFormRequest;
use Google\Service\Forms\Form as GoogleForm;
use Google\Service\Sheets;


// Load google-specific helpers first (must be before any output)
require_once __DIR__ . '/includes/config.google.php';
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/question_sanitizer.php';

// Ensure DB helpers available
require_once __DIR__ . '/includes/config.php';

// IMPORTANT: do NOT include the app-wide session/auth guard here. This
// endpoint manages its own flow and must not be redirected to the homepage
// by a global guard. We still rely on $_SESSION['id'] for per-faculty token
// storage; if missing we'll surface an informative message in the callback/diag.

$action = $_GET['action'] ?? 'connect';
$facultyId = isset($_SESSION['id']) ? (int)$_SESSION['id'] : 0;
log_oauth('action=' . $action . ' uri=' . ($_SERVER['REQUEST_URI'] ?? '') . ' faculty=' . $facultyId);

try {
    switch ($action) {
        case 'connect':
            handleConnect($facultyId);
            break;
        case 'google_auth':
            handleGoogleAuth($facultyId);
            break;
        case 'google_callback':
            handleCallback($facultyId);
            break;
        case 'create_form':
            handleCreateForm($facultyId);
            break;
        case 'disconnect':
            handleDisconnect($facultyId);
            break;
        case 'diag':
            handleDiag($facultyId);
            break;
        default:
            go('view_questions.php');
    }
} catch (GoogleServiceException $gse) {
    log_oauth('google service exception: ' . $gse->getMessage());
    setFlash('error', 'Google API error. Please try again.', ['log' => tail_oauth_log(50)]);
    go('view_questions.php?flash=error');
} catch (Exception $e) {
    log_oauth('unhandled exception: ' . $e->getMessage());
    setFlash('error', 'Unexpected error while processing your request.', ['log' => tail_oauth_log(50)]);
    go('view_questions.php?flash=error');
}

function handleConnect(int $facultyId): void
{
    // Legacy: redirect to explicit auth action
    $next = $_GET['next'] ?? 'create_form';
    $params = ['action' => 'google_auth', 'next' => $next];
    if (!empty($_GET['topic'])) {
        $params['topic'] = $_GET['topic'];
    }
    go('google_integration.php?' . http_build_query($params));
}

function handleGoogleAuth($facultyId): void
{
    $sessionAlive = isset($_SESSION['faculty_id']) || isset($_SESSION['id']);
    log_oauth('google_auth init', [
        'session_alive' => $sessionAlive ? 'yes' : 'no',
        'requested_next' => $_GET['next'] ?? 'create_form',
    ]);

    if (!$sessionAlive) {
        setFlash('error', 'Session expired. Please login and try again.');
        go('index.php');
    }

    $facultyId = (int) ($_SESSION['faculty_id'] ?? $_SESSION['id']);
    $_SESSION['faculty_id'] = $facultyId;
    $_SESSION['id'] = $facultyId;

    $client = googleClient();
    $statePayload = buildOauthState([
        'next' => $_GET['next'] ?? 'create_form',
        'faculty_id' => $facultyId,
        'faculty_email' => $_SESSION['email'] ?? ($_SESSION['user_email'] ?? null),
        'faculty_name' => $_SESSION['name'] ?? ($_SESSION['user_name'] ?? null),
        'topic' => $_SESSION['google_form_topic'] ?? ($_GET['topic'] ?? null),
    ]);
    $client->setState($statePayload);
    $_SESSION['pending_google_state'] = $statePayload;

    $url = $client->createAuthUrl();
    log_oauth('redirecting to Google auth', ['auth_url' => $url, 'state' => $statePayload]);
    header('Location: ' . $url);
    exit;
}

function handleCallback(int $facultyId): void
{
    $rawState = $_GET['state'] ?? ($_SESSION['pending_google_state'] ?? '');
    $stateData = parseOauthState($rawState);
    $sessionAlive = isset($_SESSION['faculty_id']) || isset($_SESSION['id']);
    log_oauth('callback start', [
        'qs' => $_SERVER['QUERY_STRING'] ?? '',
        'session_alive' => $sessionAlive ? 'yes' : 'no',
        'state_present' => $rawState !== '' ? 'yes' : 'no',
    ]);

    if (empty($_GET['code'])) {
        log_oauth('callback missing code', ['state_present' => $rawState !== '' ? 'yes' : 'no']);
        setFlash('error', 'Google authorization was cancelled.', ['log' => tail_oauth_log(50)]);
        go('view_questions.php?flash=oauth_error');
    }

    if (!$sessionAlive && !empty($stateData['faculty_id'])) {
        $_SESSION['faculty_id'] = (int) $stateData['faculty_id'];
        $_SESSION['id'] = (int) $stateData['faculty_id'];
        $_SESSION['loggedin'] = true;
        if (!empty($stateData['faculty_email'])) {
            $_SESSION['email'] = $stateData['faculty_email'];
        }
        if (!empty($stateData['faculty_name'])) {
            $_SESSION['name'] = $stateData['faculty_name'];
        }
        $sessionAlive = true;
        log_oauth('callback restored session from state', ['state_restored' => 'yes', 'faculty_id' => $_SESSION['faculty_id']]);
    }

    if (!empty($stateData['topic'])) {
        $_SESSION['google_form_topic'] = $stateData['topic'];
    }

    if (!$sessionAlive) {
        log_oauth('callback no faculty session present after restore attempt');
        setFlash('error', 'Session expired. Please login and try again.');
        go('index.php');
    }

    $facultyId = (int) ($_SESSION['faculty_id'] ?? $_SESSION['id']);
    $_SESSION['faculty_id'] = $facultyId;
    $_SESSION['id'] = $facultyId;

    log_oauth('callback session alive', ['session_alive' => 'yes', 'faculty_id' => $facultyId]);

    $client = googleClient();
    try {
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    } catch (Exception $e) {
        log_oauth('callback fetchAccessTokenWithAuthCode exception: ' . $e->getMessage());
        setFlash('error', 'Google authorization failed.');
        go('view_questions.php?flash=oauth_error');
    }

    if (isset($token['error'])) {
        log_oauth('callback token error: ' . json_encode($token));
        setFlash('error', 'Google authorization failed. Please try again.', ['log' => tail_oauth_log(50)]);
        go('view_questions.php?flash=oauth_error');
    }

    $refreshToken = $token['refresh_token'] ?? null;
    // Persist token (UPSERT)
    persistGoogleToken($facultyId, $token, $refreshToken);
    log_oauth('token persisted', ['faculty_id' => $facultyId, 'refresh_present' => $refreshToken ? 'yes' : 'no']);

    $next = sanitizeNextAction($stateData['next'] ?? 'create_form');
    $query = ['action' => $next];
    if (!empty($stateData['topic'])) {
        $query['topic'] = $stateData['topic'];
    }

    unset($_SESSION['pending_google_state']);

    // Resume the next action automatically
    go('google_integration.php?' . http_build_query($query));
}

function handleCreateForm(int $facultyId): void
{
    $sessionFaculty = $_SESSION['faculty_id'] ?? $_SESSION['id'] ?? null;
    log_oauth('create_form start', [
        'faculty_param' => $facultyId,
        'session_alive' => $sessionFaculty ? 'yes' : 'no',
        'topic_hint' => $_SESSION['google_form_topic'] ?? ($_GET['topic'] ?? null),
    ]);

    if (!$sessionFaculty) {
        log_oauth('create_form without active session');
        setFlash('error', 'Please login to your account before creating a Google Form.');
        go('index.php');
    }

    $facultyId = (int) $sessionFaculty;
    $_SESSION['faculty_id'] = $facultyId;
    $_SESSION['id'] = $facultyId;

    $topic = $_SESSION['google_form_topic'] ?? ($_GET['topic'] ?? null);

    try {
        if (!$topic) {
            $topic = fetchLatestTopicForFaculty($facultyId);
        }

        if (!$topic) {
            throw new RuntimeException('No questions found for your account.');
        }

        $_SESSION['google_form_topic'] = $topic;

        $tokenRow = loadGoogleToken($facultyId);
        $client = getGoogleClientForFaculty($facultyId, $tokenRow);

        if (empty($tokenRow)) {
            log_oauth('no token stored; redirecting to google_auth', ['faculty_id' => $facultyId, 'topic' => $topic]);
            $params = [
                'action' => 'google_auth',
                'next' => 'create_form',
                'topic' => $topic,
            ];
            go('google_integration.php?' . http_build_query($params));
        }

        $questions = fetchQuestionsForForm($facultyId, $topic);
        if (empty($questions)) {
            throw new RuntimeException('No saved questions for topic "' . $topic . '".');
        }

        log_oauth('create_form questions ready', ['count' => count($questions), 'topic' => $topic]);

    $drive = new Drive($client);
    $forms = new Forms($client);
    $sheetsService = new Sheets($client);

        $baseFolderId = ensureDriveFolder($drive, 'MCQ-Exams');
        $facultyFolderId = ensureDriveFolder($drive, buildFacultyFolderName($facultyId), $baseFolderId);
        log_oauth('drive folders ready', ['faculty_id' => $facultyId, 'base_folder' => $baseFolderId, 'faculty_folder' => $facultyFolderId]);

        $formTitle = buildFormTitle($topic);
        $formDescription = 'Generated from AI MCQ Generator for topic: ' . $topic;
        $sheetMeta = [];
        $statusPriority = [
            'success' => 1,
            'partial' => 2,
            'needs_binding' => 3,
            'failed' => 4,
            'error' => 5
        ];
        $status = 'success';
        $setStatus = function (string $candidate) use (&$status, $statusPriority): void {
            if (!isset($statusPriority[$candidate])) {
                return;
            }
            if (($statusPriority[$candidate] ?? 0) > ($statusPriority[$status] ?? 0)) {
                $status = $candidate;
            }
        };
        $errorSegments = [];
        $formId = null;
        try {
            $sheetMeta = createSheetInFolder($drive, 'Responses - ' . $formTitle, $facultyFolderId);
            log_oauth('sheet created', ['form_title' => $formTitle, 'sheet_id' => $sheetMeta['id'] ?? null]);
            if (!empty($sheetMeta['id'])) {
                primeResponseSheet($sheetsService, $sheetMeta['id'], $questions);
            }
        } catch (Exception $e) {
            $setStatus('partial');
            $errorSegments[] = 'Response sheet: ' . $e->getMessage();
            log_oauth('sheet create error', ['form_title' => $formTitle, 'error' => $e->getMessage()]);
            $sheetMeta = [];
        }

        $responderUrl = null;
        $editorUrl = null;
        $primaryBatchSucceeded = false;

        try {
            $formPayload = [
                'info' => [
                    'title' => $formTitle
                ]
            ];

            $form = new GoogleForm($formPayload);
            $createdForm = $forms->forms->create($form);
            $formId = $createdForm->getFormId();
            log_oauth('form created', ['faculty_id' => $facultyId, 'form_id' => $formId]);
            $createPayload = method_exists($createdForm, 'serializeToJsonString')
                ? $createdForm->serializeToJsonString()
                : json_encode($createdForm);
            log_oauth('form create response', ['faculty_id' => $facultyId, 'form_id' => $formId, 'raw' => $createPayload]);
        } catch (GoogleServiceException $e) {
            log_oauth('form create error', ['faculty_id' => $facultyId, 'error' => $e->getMessage()]);
            throw new RuntimeException('Google Forms create failed: ' . $e->getMessage(), 0, $e);
        }

        try {
            moveFileToFolder($drive, $formId, $facultyFolderId);
            log_oauth('form moved to folder', ['form_id' => $formId, 'folder_id' => $facultyFolderId]);
        } catch (Exception $e) {
            $setStatus('partial');
            $errorSegments[] = 'Drive placement: ' . $e->getMessage();
            log_oauth('drive move error', ['form_id' => $formId, 'error' => $e->getMessage()]);
        }

        // Do NOT enable Forms quiz settings via the API. We avoid making the
        // Form a "quiz" so respondents cannot view scores. Grading will be
        // performed server-side and recorded in the response sheet instead.

        $batchRequests = [];
        if ($formDescription !== '') {
            $batchRequests[] = [
                'updateFormInfo' => [
                    'info' => [
                        'description' => $formDescription
                    ],
                    'updateMask' => 'description'
                ]
            ];
        }

        $headerRequests = buildHeaderRequests();
        $questionRequests = buildQuestionRequests($questions, $topic, count($headerRequests));

        // If enabled, add a request to mark the Form as a Quiz so we can set
        // correct answers on questions. Wrapped in a feature toggle to keep
        // backward compatibility with environments where quiz settings are not wanted.
        if (defined('ENABLE_GOOGLE_FORMS_QUIZ') && ENABLE_GOOGLE_FORMS_QUIZ) {
            $quizSettingsReq = [
                'updateSettings' => [
                    'settings' => [
                        'quizSettings' => [
                            'isQuiz' => true
                        ]
                    ],
                    'updateMask' => 'quizSettings.isQuiz'
                ]
            ];
            // ensure quiz settings update runs before items are created
            $batchRequests = array_merge([$quizSettingsReq], $batchRequests, $headerRequests, $questionRequests);
        } else {
            $batchRequests = array_merge($batchRequests, $headerRequests, $questionRequests);
        }

        if (!empty($batchRequests)) {
            $batchBody = new BatchUpdateFormRequest(['requests' => $batchRequests]);
            log_oauth('form batchUpdate request', [
                'form_id' => $formId,
                'request_count' => count($batchRequests),
                'payload' => json_encode($batchRequests)
            ]);
            try {
                $batchResponse = $forms->forms->batchUpdate($formId, $batchBody);
                $primaryBatchSucceeded = true;
                log_oauth('form batchUpdate response', [
                    'form_id' => $formId,
                    'response' => json_encode($batchResponse)
                ]);
            } catch (GoogleServiceException $e) {
                $setStatus('failed');
                $errorSegments[] = 'Batch update: ' . $e->getMessage();
                log_oauth('form batchUpdate error', [
                    'form_id' => $formId,
                    'error' => $e->getMessage(),
                    'payload' => json_encode($batchRequests)
                ]);
            } catch (Exception $e) {
                $setStatus('failed');
                $errorSegments[] = 'Batch update: ' . $e->getMessage();
                log_oauth('form batchUpdate exception', [
                    'form_id' => $formId,
                    'error' => $e->getMessage(),
                    'payload' => json_encode($batchRequests)
                ]);
            }
        }

        // If we created a response sheet earlier, write an 'Answer Key' tab with
        // correct answers and point values so the faculty can grade from the sheet.
        if (!empty($sheetMeta['id'])) {
            try {
                writeAnswerKeySheet($sheetsService, $sheetMeta['id'], $questions);
            } catch (Exception $e) {
                log_oauth('answer key write warning', ['sheet_id' => $sheetMeta['id'], 'error' => $e->getMessage()]);
            }
        }

        // Linking validation happens after fetching form info

        $linkedSheetId = null;
        try {
            $formInfo = $forms->forms->get($formId);
            $responderUrl = $formInfo->getResponderUri();
            if (method_exists($formInfo, 'getLinkedSheetId')) {
                $linkedSheetId = $formInfo->getLinkedSheetId();
            }
        } catch (Exception $e) {
            $setStatus('partial');
            $errorSegments[] = 'Responder URL: ' . $e->getMessage();
            log_oauth('form get error', ['form_id' => $formId, 'error' => $e->getMessage()]);
        }

        try {
            $formFileMeta = $drive->files->get($formId, ['fields' => 'id, webViewLink']);
            $editorUrl = $formFileMeta->getWebViewLink();
        } catch (Exception $e) {
            $setStatus('partial');
            $errorSegments[] = 'Editor URL: ' . $e->getMessage();
            log_oauth('drive get error', ['form_id' => $formId, 'error' => $e->getMessage()]);
        }

        // If we created a response sheet earlier but Forms API didn't auto-link it,
        // write a helper link into the sheet so the faculty can quickly open the form
        // and bind responses manually. The Forms API currently does not support
        // programmatic binding of an arbitrary existing sheet.
        if (!empty($sheetMeta['id']) && !empty($responderUrl)) {
            try {
                $spreadsheet = $sheetsService->spreadsheets->get($sheetMeta['id']);
                $sheetsList = $spreadsheet->getSheets();
                $linksSheetId = null;
                foreach ($sheetsList as $s) {
                    $p = $s->getProperties();
                    if ($p && strcasecmp($p->getTitle(), 'Form Links') === 0) {
                        $linksSheetId = $p->getSheetId();
                        break;
                    }
                }

                if ($linksSheetId === null) {
                    // add a small sheet titled 'Form Links'
                    $addRequests = [
                        [
                            'addSheet' => [
                                'properties' => [
                                    'title' => 'Form Links',
                                    'gridProperties' => ['rowCount' => 10, 'columnCount' => 4]
                                ]
                            ]
                        ]
                    ];
                    $batch = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest(['requests' => $addRequests]);
                    $sheetsService->spreadsheets->batchUpdate($sheetMeta['id'], $batch);
                }

                $values = [
                    ['Form Responder URL', $responderUrl],
                    ['Form Editor URL', $editorUrl ?? ''],
                    ['IMPORTANT: Disable respondent score visibility', 'Open Form Editor → Settings → Quizzes and ensure respondents cannot see scores/correct answers. Do NOT enable "Release grade immediately" or show students the correct answers.']
                ];
                // Calculate range rows to match the number of value rows to avoid
                // "Requested writing within range ... but tried writing to row" errors.
                $rowCount = count($values);
                $noteRange = 'Form Links!A1:B' . $rowCount;
                $body = new \Google\Service\Sheets\ValueRange([
                    'range' => $noteRange,
                    'values' => $values
                ]);
                $sheetsService->spreadsheets_values->update($sheetMeta['id'], $noteRange, $body, ['valueInputOption' => 'RAW']);
            } catch (Exception $e) {
                log_oauth('sheet write links warning', ['sheet_id' => $sheetMeta['id'], 'error' => $e->getMessage()]);
            }
        }

        if (!empty($sheetMeta['id'])) {
            if (empty($linkedSheetId)) {
                $setStatus('needs_binding');
                $errorSegments[] = 'Responses sheet created but Google did not auto-link it. Open the Form editor and choose Settings → Responses to bind the sheet.';
                log_oauth('sheet binding required', ['form_id' => $formId, 'sheet_id' => $sheetMeta['id']]);
            } elseif ($linkedSheetId !== $sheetMeta['id']) {
                $setStatus('needs_binding');
                $errorSegments[] = 'Form linked to a different sheet than expected.';
                log_oauth('sheet binding mismatch', ['form_id' => $formId, 'expected_sheet' => $sheetMeta['id'], 'linked_sheet' => $linkedSheetId]);
            }
        }

        $errorText = empty($errorSegments) ? null : implode(' | ', $errorSegments);

        if ($status !== 'failed' && !$primaryBatchSucceeded) {
            $setStatus('failed');
            if ($errorText === null) {
                $errorText = 'Batch update did not complete; form has no items.';
            }
        }

        saveGeneratedFormRecord(
            $facultyId,
            $formId,
            $formTitle,
            $responderUrl,
            $editorUrl,
            $facultyFolderId,
            $sheetMeta['id'] ?? null,
            $status,
            $errorText
        );

        $flashExtras = [
            'link' => $responderUrl,
            'edit_link' => $editorUrl,
            'sheet' => $sheetMeta['webViewLink'] ?? null
        ];

        if ($status === 'success') {
            setFlash('success', 'Google Form created successfully.', $flashExtras);
        } elseif ($status === 'needs_binding') {
            setFlash('success', 'Form created successfully. Responses sheet created and needs manual linking.', $flashExtras);
        } elseif ($status === 'failed') {
            setFlash('error', 'Google Form could not be populated. Review the diagnostics log.', [
                'log' => tail_oauth_log(50),
                'link' => $responderUrl,
                'edit_link' => $editorUrl,
                'sheet' => $sheetMeta['webViewLink'] ?? null
            ]);
        } else {
            setFlash('error', 'Google Form was created with warnings: ' . ($errorText ?? 'Unknown issue.'), [
                'log' => tail_oauth_log(50),
                'link' => $responderUrl,
                'edit_link' => $editorUrl,
                'sheet' => $sheetMeta['webViewLink'] ?? null
            ]);
        }
        log_oauth('create_form complete', ['faculty_id' => $facultyId, 'form_id' => $formId, 'status' => $status, 'topic' => $topic, 'errors' => $errorText]);

        $params = ['topic' => $topic, 'flash' => $status === 'success' ? 'created' : 'error'];
        go('view_questions.php?' . http_build_query($params));
    } catch (Exception $e) {
        log_oauth('create_form error', ['error' => $e->getMessage(), 'topic' => $topic]);
        setFlash('error', 'Unable to create Google Form. Please try again.', ['log' => tail_oauth_log(50)]);
        $redirectTopic = $topic ?? ($_SESSION['google_form_topic'] ?? null);
        if ($redirectTopic) {
            $params = ['topic' => $redirectTopic, 'flash' => 'error'];
            go('view_questions.php?' . http_build_query($params));
        }
        go('dashboard.php?flash=error');
    }
}

function getGoogleClientForFaculty(int $facultyId, ?array &$tokenRow = null): Client
{
    $credentialsPath = __DIR__ . '/credentials.json';
    if (!file_exists($credentialsPath)) {
        throw new RuntimeException('Missing credentials.json in project root.');
    }

    $client = new Client();
    $client->setApplicationName('AI MCQ Generator - Google Forms Integration');
    $client->setAuthConfig($credentialsPath);
    $client->setAccessType('offline');
    $client->setIncludeGrantedScopes(true);
    $client->setPrompt('consent');
    $client->setRedirectUri(app_url('google_integration.php?action=google_callback'));
    $client->setScopes([
        'https://www.googleapis.com/auth/forms.body',
        'https://www.googleapis.com/auth/drive.file',
        'https://www.googleapis.com/auth/drive'
    ]);

    $tokenRow = loadGoogleToken($facultyId);

    if (!empty($tokenRow)) {
        $storedToken = json_decode($tokenRow['access_token'], true);
        if (!is_array($storedToken) || !isset($storedToken['access_token'])) {
            $storedToken = ['access_token' => $tokenRow['access_token']];
        }

        $client->setAccessToken($storedToken);
    log_oauth('token loaded', ['faculty_id' => $facultyId]);

        if ($client->isAccessTokenExpired()) {
            log_oauth('token expired', ['faculty_id' => $facultyId]);
            if (!empty($tokenRow['refresh_token'])) {
                $newToken = $client->fetchAccessTokenWithRefreshToken($tokenRow['refresh_token']);
                if (isset($newToken['error'])) {
                    log_oauth('refresh error', ['faculty_id' => $facultyId, 'error' => $newToken['error']]);
                    deleteGoogleToken($facultyId);
                    $tokenRow = null;
                } else {
                    if (empty($newToken['refresh_token'])) {
                        $newToken['refresh_token'] = $tokenRow['refresh_token'];
                    }
                    persistGoogleToken($facultyId, $client->getAccessToken(), $newToken['refresh_token']);
                    $tokenRow = loadGoogleToken($facultyId);
                    log_oauth('token refreshed', ['faculty_id' => $facultyId]);
                }
            } else {
                log_oauth('no refresh token available', ['faculty_id' => $facultyId]);
                deleteGoogleToken($facultyId);
                $tokenRow = null;
            }
        }
    } else {
    log_oauth('no stored token', ['faculty_id' => $facultyId]);
    }

    return $client;
}

/**
 * Create a base google client (no per-faculty token applied).
 */
function googleClient(): Client
{
    $credentialsPath = __DIR__ . '/credentials.json';
    if (!file_exists($credentialsPath)) {
        throw new RuntimeException('Missing credentials.json in project root.');
    }
    $client = new Client();
    $client->setApplicationName('AI MCQ Generator - Google Forms Integration');
    $client->setAuthConfig($credentialsPath);
    $client->setAccessType('offline');
    $client->setIncludeGrantedScopes(true);
    $client->setPrompt('consent');
    $client->setRedirectUri(app_url('google_integration.php?action=google_callback'));
    $client->setScopes([
        'https://www.googleapis.com/auth/forms.body',
        'https://www.googleapis.com/auth/drive.file',
        'https://www.googleapis.com/auth/drive'
    ]);
    return $client;
}

function buildOauthState(array $overrides = []): string
{
    $base = [
        'next' => $_GET['next'] ?? 'create_form',
        'topic' => $_SESSION['google_form_topic'] ?? ($_GET['topic'] ?? null),
        'faculty_id' => $_SESSION['faculty_id'] ?? ($_SESSION['id'] ?? null),
        'faculty_email' => $_SESSION['email'] ?? ($_SESSION['user_email'] ?? null),
        'faculty_name' => $_SESSION['name'] ?? ($_SESSION['user_name'] ?? null),
        'ts' => time(),
    ];

    $payload = array_filter(array_merge($base, $overrides), function ($value) {
        return $value !== null && $value !== '';
    });

    return encodeOauthState($payload);
}

function parseOauthState(?string $state): array
{
    if (empty($state)) {
        return [];
    }
    return decodeOauthState($state);
}

function encodeOauthState(array $payload): string
{
    $json = json_encode($payload);
    $encoded = base64_encode($json);
    return rtrim(strtr($encoded, '+/', '-_'), '=');
}

function decodeOauthState(string $state): array
{
    $normalized = strtr($state, '-_', '+/');
    $mod = strlen($normalized) % 4;
    if ($mod) {
        $normalized .= str_repeat('=', 4 - $mod);
    }

    $decoded = base64_decode($normalized, true);
    if ($decoded === false) {
        return [];
    }

    $data = json_decode($decoded, true);
    return is_array($data) ? $data : [];
}

function sanitizeNextAction(string $action): string
{
    $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $action);
    return $clean !== '' ? $clean : 'create_form';
}

function handleDiag($facultyId)
{
    // Only allow logged in faculty to view diag
    if (empty($_SESSION['id'])) {
        log_oauth('diag access denied - no session');
        go('index.php');
    }

    $facultyId = (int)$_SESSION['id'];
    $redirectUri = app_url('google_integration.php?action=google_callback');
    $tokenRow = loadGoogleToken($facultyId);
    $tokenExists = $tokenRow ? 'yes' : 'no';

    // tail last 20 lines of oauth log
    $logFile = __DIR__ . '/uploads/oauth.log';
    $tail = [];
    if (file_exists($logFile)) {
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $tail = array_slice($lines, -40);
    }

    header('Content-Type: text/html; charset=utf-8');
    echo '<h2>OAuth Diagnostic</h2>';
    echo '<p><strong>faculty_id:</strong> ' . htmlspecialchars((string)$facultyId) . '</p>';
    echo '<p><strong>redirect URI:</strong> ' . htmlspecialchars($redirectUri) . '</p>';
    echo '<p><strong>token exists:</strong> ' . htmlspecialchars($tokenExists) . '</p>';
    echo '<h3>Last OAuth Log (tail)</h3><pre>' . htmlspecialchars(implode("\n", $tail)) . '</pre>';
    exit;
}

function handleDisconnect(int $facultyId): void
{
    $sessionFaculty = $_SESSION['faculty_id'] ?? $_SESSION['id'] ?? null;
    if (!$sessionFaculty) {
        log_oauth('disconnect attempted without active session');
        setFlash('error', 'Please login before disconnecting Google.');
        go('index.php');
    }

    $facultyId = (int)$sessionFaculty;
    try {
        deleteGoogleToken($facultyId);
        unset($_SESSION['google_form_topic']);
        log_oauth('google token deleted for faculty', ['faculty_id' => $facultyId]);
        setFlash('success', 'Google account disconnected. You will be prompted to re-authorize on next Create Form.');
    } catch (Exception $e) {
        log_oauth('error deleting google token', ['faculty_id' => $facultyId, 'error' => $e->getMessage()]);
        setFlash('error', 'Unable to disconnect Google account. Check logs.');
    }

    $topic = $_GET['topic'] ?? ($_SESSION['google_form_topic'] ?? null);
    if ($topic) {
        go('view_questions.php?topic=' . urlencode($topic));
    }
    go('view_questions.php');
}

function redirectForConsent(Client $client, string $state): void
{
    $client->setState($state);
    $authUrl = $client->createAuthUrl();
    header('Location: ' . $authUrl);
    exit;
}

function loadGoogleToken(int $facultyId): ?array
{
    $conn = getDbConnection();
    $stmt = executeQuery($conn, 'SELECT * FROM google_oauth_tokens WHERE faculty_id = ? LIMIT 1', 'i', [$facultyId]);
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function persistGoogleToken(int $facultyId, array $accessToken, ?string $refreshToken): void
{
    $conn = getDbConnection();
    $jsonToken = json_encode($accessToken);
    executeQuery(
        $conn,
        'INSERT INTO google_oauth_tokens (faculty_id, access_token, refresh_token, created_at, updated_at)
         VALUES (?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE access_token = VALUES(access_token), refresh_token = VALUES(refresh_token), updated_at = NOW()',
        'iss',
        [$facultyId, $jsonToken, $refreshToken]
    );
}

function deleteGoogleToken(int $facultyId): void
{
    $conn = getDbConnection();
    executeQuery($conn, 'DELETE FROM google_oauth_tokens WHERE faculty_id = ?', 'i', [$facultyId]);
}

function fetchQuestionsForForm(int $facultyId, string $topic): array
{
    $conn = getDbConnection();
    $stmt = executeQuery(
        $conn,
        'SELECT question_text, option_a, option_b, option_c, option_d, correct_answer, topic FROM questions WHERE faculty_id = ? AND topic = ? ORDER BY created_at ASC',
        'is',
        [$facultyId, $topic]
    );
    $result = $stmt->get_result();
    $questions = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $questions;
}

function fetchLatestTopicForFaculty(int $facultyId): ?string
{
    $conn = getDbConnection();
    $stmt = executeQuery(
        $conn,
        'SELECT topic FROM questions WHERE faculty_id = ? ORDER BY created_at DESC LIMIT 1',
        'i',
        [$facultyId]
    );
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row['topic'] ?? null;
}

function ensureDriveFolder(Drive $drive, string $name, ?string $parentId = null): string
{
    $escapedName = addslashes($name);
    $query = "mimeType='application/vnd.google-apps.folder' and name='{$escapedName}' and trashed=false";
    if ($parentId) {
        $query .= " and '{$parentId}' in parents";
    }

    $files = $drive->files->listFiles([
        'q' => $query,
        'fields' => 'files(id, name)',
        'spaces' => 'drive',
        'pageSize' => 1
    ])->getFiles();

    if (!empty($files)) {
        return $files[0]->getId();
    }

    $fileMetadata = new DriveFile([
        'name' => $name,
        'mimeType' => 'application/vnd.google-apps.folder',
        'parents' => $parentId ? [$parentId] : []
    ]);

    $created = $drive->files->create($fileMetadata, ['fields' => 'id']);
    return $created->getId();
}

function moveFileToFolder(Drive $drive, string $fileId, string $newParentId): string
{
    $file = $drive->files->get($fileId, ['fields' => 'parents']);
    $previousParents = $file->getParents();
    $removeParents = $previousParents ? implode(',', $previousParents) : null;

    $params = [
        'addParents' => $newParentId,
        'fields' => 'id, parents'
    ];
    if ($removeParents) {
        $params['removeParents'] = $removeParents;
    }

    $updated = $drive->files->update($fileId, new DriveFile(), $params);

    return $updated->getId();
}

function createSheetInFolder(Drive $drive, string $name, string $parentId): array
{
    $metadata = new DriveFile([
        'name' => $name,
        'mimeType' => 'application/vnd.google-apps.spreadsheet',
        'parents' => [$parentId]
    ]);

    $file = $drive->files->create($metadata, ['fields' => 'id, webViewLink']);
    return ['id' => $file->getId(), 'webViewLink' => $file->getWebViewLink()];
}

function primeResponseSheet(Sheets $sheets, string $sheetId, array $questions): void
{
    try {
        $spreadsheet = $sheets->spreadsheets->get($sheetId);
        $sheetsList = $spreadsheet->getSheets();
        $targetTitle = 'Form Responses 1';
        if (!empty($sheetsList)) {
            $firstSheet = $sheetsList[0];
            $properties = $firstSheet->getProperties();
            if ($properties && strcasecmp($properties->getTitle(), $targetTitle) !== 0) {
                $requests = [[
                    'updateSheetProperties' => [
                        'properties' => [
                            'sheetId' => $properties->getSheetId(),
                            'title' => $targetTitle
                        ],
                        'fields' => 'title'
                    ]
                ]];
                $sheets->spreadsheets->batchUpdate($sheetId, new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
                    'requests' => $requests
                ]));
            }
        }

        $headers = ['Timestamp', 'Student Name', 'USN'];
        $questionCount = count($questions);
        for ($i = 0; $i < $questionCount; $i++) {
            $headers[] = 'Q' . ($i + 1) . ' Answer';
        }
        $headers[] = 'Score';

        $lastColumn = sheetColumnLetter(count($headers));
        $range = $targetTitle . '!A1:' . $lastColumn . '1';
        $body = new \Google\Service\Sheets\ValueRange([
            'range' => $range,
            'values' => [$headers]
        ]);
        $sheets->spreadsheets_values->update($sheetId, $range, $body, ['valueInputOption' => 'RAW']);
    } catch (Exception $e) {
        log_oauth('sheet prime warning', ['sheet_id' => $sheetId, 'error' => $e->getMessage()]);
    }
}

function sheetColumnLetter(int $columns): string
{
    $columns = max(1, $columns);
    $letter = '';
    while ($columns > 0) {
        $columns--;
        $letter = chr(65 + ($columns % 26)) . $letter;
        $columns = intdiv($columns, 26);
    }
    return $letter;
}

function saveGeneratedFormRecord(
    int $facultyId,
    string $formId,
    string $title,
    ?string $responderUrl,
    ?string $editorUrl,
    string $folderId,
    ?string $sheetId,
    string $status = 'success',
    ?string $errorText = null
): void
{
    $conn = getDbConnection();
    executeQuery(
        $conn,
        'INSERT INTO generated_forms (faculty_id, form_id, form_title, responder_url, editor_url, drive_folder_id, response_sheet_id, status, error_text, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE responder_url = VALUES(responder_url), editor_url = VALUES(editor_url), drive_folder_id = VALUES(drive_folder_id), response_sheet_id = VALUES(response_sheet_id), status = VALUES(status), error_text = VALUES(error_text), updated_at = NOW()',
        'issssssss',
        [$facultyId, $formId, $title, $responderUrl, $editorUrl, $folderId, $sheetId, $status, $errorText]
    );
}

function writeAnswerKeySheet(Sheets $sheetsService, string $sheetId, array $questions): void
{
    try {
        // Ensure there's an 'Answer Key' sheet
        $spreadsheet = $sheetsService->spreadsheets->get($sheetId);
        $sheetsList = $spreadsheet->getSheets();
        $answerSheetId = null;
        foreach ($sheetsList as $s) {
            $p = $s->getProperties();
            if ($p && strcasecmp($p->getTitle(), 'Answer Key') === 0) {
                $answerSheetId = $p->getSheetId();
                break;
            }
        }

        if ($answerSheetId === null) {
            $addRequests = [
                [
                    'addSheet' => [
                        'properties' => [
                            'title' => 'Answer Key',
                            'gridProperties' => ['rowCount' => max(2, count($questions) + 2), 'columnCount' => 4]
                        ]
                    ]
                ]
            ];
            $batch = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest(['requests' => $addRequests]);
            $sheetsService->spreadsheets->batchUpdate($sheetId, $batch);
        }

        $rows = [];
        $rows[] = ['Question No', 'Correct Answer', 'PointValue', 'Raw Correct Value'];
        $i = 1;
        foreach ($questions as $q) {
            $correctLetter = strtoupper((string) ($q['correct_answer'] ?? ''));
            $map = [
                'A' => $q['option_a'] ?? '',
                'B' => $q['option_b'] ?? '',
                'C' => $q['option_c'] ?? '',
                'D' => $q['option_d'] ?? '',
            ];
            $correctValue = isset($map[$correctLetter]) ? sanitize_exam_phrase($map[$correctLetter]) : '';
            $rows[] = ['Q' . $i, $correctLetter, 1, $correctValue];
            $i++;
        }

        $range = 'Answer Key!A1:D' . (count($rows));
        $body = new \Google\Service\Sheets\ValueRange(['range' => $range, 'values' => $rows]);
        $sheetsService->spreadsheets_values->update($sheetId, $range, $body, ['valueInputOption' => 'RAW']);
    } catch (Exception $e) {
        throw $e;
    }
}

function buildFormTitle(string $topic): string
{
    $timestamp = date('M j, Y g:ia');
    return 'AI Quiz - ' . $topic . ' - ' . $timestamp;
}

function buildFacultyFolderName(int $facultyId): string
{
    $email = $_SESSION['email'] ?? null;
    if ($email) {
        $sanitized = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $email);
        return $sanitized ?: 'faculty_' . $facultyId;
    }
    return 'faculty_' . $facultyId;
}

function buildHeaderRequests(): array
{
    $fields = [
        ['label' => 'Student Name', 'helpText' => 'Enter your full name', 'paragraph' => false],
        ['label' => 'USN', 'helpText' => 'University Seat Number', 'paragraph' => false],
    ];

    $requests = [];
    foreach ($fields as $index => $field) {
        $requests[] = [
            'createItem' => [
                'item' => [
                    'title' => $field['label'],
                    'description' => $field['helpText'],
                    'questionItem' => [
                        'question' => [
                            'required' => true,
                            'textQuestion' => [
                                'paragraph' => (bool) ($field['paragraph'] ?? false)
                            ]
                        ]
                    ]
                ],
                'location' => ['index' => $index]
            ]
        ];
    }

    // After Student Name and USN, insert a section header and a required Division field
    $sectionIndex = count($requests);
    // Required Division short answer directly after USN (no extra header)
    $requests[] = [
        'createItem' => [
            'item' => [
                'title' => 'Division',
                'description' => 'Enter your division',
                'questionItem' => [
                    'question' => [
                        'required' => true,
                        'textQuestion' => [
                            'paragraph' => false
                        ]
                    ]
                ]
            ],
            'location' => ['index' => $sectionIndex]
        ]
    ];

    return $requests;
}

function buildQuestionRequests(array $questions, string $topic, int $startIndex = 0): array
{
    $requests = [];
    $index = $startIndex;

    foreach ($questions as $question) {
        $optionMap = [
            'A' => sanitize_exam_phrase($question['option_a'] ?? ''),
            'B' => sanitize_exam_phrase($question['option_b'] ?? ''),
            'C' => sanitize_exam_phrase($question['option_c'] ?? ''),
            'D' => sanitize_exam_phrase($question['option_d'] ?? ''),
        ];

        $options = [];
        foreach ($optionMap as $letter => $value) {
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                $options[] = ['value' => $trimmed];
            }
        }

        if (count($options) < 2) {
            continue;
        }

        $correctLetter = strtoupper((string) ($question['correct_answer'] ?? ''));
        $correctValue = null;
        if (isset($optionMap[$correctLetter])) {
            $correctValue = $optionMap[$correctLetter];
        }

        $questionText = sanitize_exam_phrase($question['question_text'] ?? '');
        if ($questionText === '') {
            continue;
        }

        $questionPayload = [
            'required' => true,
            'choiceQuestion' => [
                'type' => 'RADIO',
                'shuffle' => false,
                'options' => $options,
            ],
        ];

        // If quiz support is enabled, attach grading information so the Form
        // marks correct answers. If a correct answer is not available we
        // still include the question to preserve original ordering; it will
        // simply have no grading attached and must be graded manually later.
        if (defined('ENABLE_GOOGLE_FORMS_QUIZ') && ENABLE_GOOGLE_FORMS_QUIZ && !empty($correctValue)) {
            // The Forms API expects correct answers wrapped under an 'answers'
            // key rather than a plain array. Use the expected shape to avoid
            // "Unknown name \"0\"" errors from the API.
            $questionPayload['grading'] = [
                'correctAnswers' => [
                    'answers' => [
                        ['value' => (string) $correctValue]
                    ]
                ],
                'pointValue' => 1
            ];
        }

        // Do not include a 'Topic: ...' description to keep questions concise for exam context
        // Prefix the question with a numbered label so students see Q1., Q2., etc.
        $questionNumber = ($index - $startIndex) + 1;
        $numberedTitle = 'Q' . $questionNumber . '. ' . $questionText;

        $request = [
            'createItem' => [
                'item' => [
                    'title' => $numberedTitle,
                    'questionItem' => [
                        'question' => $questionPayload
                    ]
                ],
                'location' => ['index' => $index]
            ]
        ];

        $requests[] = $request;
        $index++;
    }

    return $requests;
}

function setFlash(string $type, string $message, array $extra = []): void
{
    $_SESSION['flash'] = array_merge([
        'type' => $type,
        'message' => $message
    ], $extra);
}

function getCurrentFacultyId(): int
{
    if (!isset($_SESSION['id'])) {
        throw new RuntimeException('Faculty session missing.');
    }

    return (int) $_SESSION['id'];
}
