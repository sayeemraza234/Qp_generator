<?php
require_once __DIR__ . '/../includes/app_secrets.php';

$config = [
    'AI_API_KEY' => getenv('AI_API_KEY') ?: (defined('AI_API_KEY') ? AI_API_KEY : ''),
    'OPENAI_API_KEY' => getenv('OPENAI_API_KEY'),
    'GEMINI_API_KEY' => getenv('GEMINI_API_KEY') ?: (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : ''),
    'USE_PRIMARY_AI' => (defined('USE_PRIMARY_AI') && USE_PRIMARY_AI) ? 'true' : 'false',
];

foreach ($config as $name => $value) {
    $status = ($value && strlen($value) >= 10) ? 'SET' : 'NOT SET';
    if ($value && strlen($value) >= 6) {
        $masked = substr($value, 0, 4) . '...' . substr($value, -4);
    } elseif ($value) {
        $masked = '[value present but short]';
    } else {
        $masked = '';
    }
    echo sprintf("%-16s : %-7s %s\n", $name, $status, $masked);
}

echo "\nPlace your key in .env or via setx AI_API_KEY " . PHP_EOL;
