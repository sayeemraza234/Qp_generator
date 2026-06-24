<?php
// Lightweight SMTP mailer using stream_socket_client
// Uses constants from app_secrets.php: SMTP_HOST, SMTP_PORT, SMTP_SECURE, SMTP_USERNAME, SMTP_PASSWORD, SMTP_FROM, SMTP_FROM_NAME

function smtp_send(string $to, string $subject, string $htmlBody, string $toName = ''): bool {
    if (!defined('SMTP_HOST') || !SMTP_HOST) {
        error_log('smtp_send: SMTP_HOST not configured');
        return false;
    }

    $host = SMTP_HOST;
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
    $secure = strtolower(defined('SMTP_SECURE') ? SMTP_SECURE : 'tls');
    $username = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
    $password = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
    $from = defined('SMTP_FROM') ? SMTP_FROM : 'noreply@example.com';
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Mailer';

    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $timeout = 15;
    $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        error_log("smtp_send: connection failed: $errno $errstr");
        return false;
    }
    stream_set_timeout($fp, $timeout);

    $read = function() use ($fp) {
        $line = '';
        while (!feof($fp)) {
            $l = fgets($fp, 515);
            $line .= $l;
            if (strlen($l) < 4) break;
            if (isset($l[3]) && $l[3] === ' ') break;
        }
        return $line;
    };
    $cmd = function($command) use ($fp, $read) {
        fwrite($fp, $command . "\r\n");
        return $read();
    };

    $greet = $read();
    if (substr($greet,0,1) !== '2') { fclose($fp); error_log('smtp_send: bad greeting ' . trim($greet)); return false; }

    $resp = $cmd('EHLO localhost');
    if (substr($resp,0,1) !== '2' && substr($resp,0,1) !== '5') { fclose($fp); error_log('smtp_send: EHLO failed ' . trim($resp)); return false; }

    if ($secure === 'tls') {
        $starttls = $cmd('STARTTLS');
        if (substr($starttls,0,3) !== '220') { fclose($fp); error_log('smtp_send: STARTTLS failed ' . trim($starttls)); return false; }
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp); error_log('smtp_send: enable_crypto failed'); return false;
        }
        $resp = $cmd('EHLO localhost');
        if (substr($resp,0,1) !== '2') { fclose($fp); error_log('smtp_send: EHLO after TLS failed ' . trim($resp)); return false; }
    }

    if ($username !== '') {
        $auth = $cmd('AUTH LOGIN');
        if (substr($auth,0,3) !== '334') { fclose($fp); error_log('smtp_send: AUTH LOGIN not accepted ' . trim($auth)); return false; }
        $userResp = $cmd(base64_encode($username));
        if (substr($userResp,0,3) !== '334') { fclose($fp); error_log('smtp_send: username rejected ' . trim($userResp)); return false; }
        $passResp = $cmd(base64_encode($password));
        if (substr($passResp,0,3) !== '235') { fclose($fp); error_log('smtp_send: password rejected ' . trim($passResp)); return false; }
    }

    $mailFrom = $cmd('MAIL FROM: <' . $from . '>');
    if (substr($mailFrom,0,1) !== '2') { fclose($fp); error_log('smtp_send: MAIL FROM failed ' . trim($mailFrom)); return false; }

    $rcptTo = $cmd('RCPT TO: <' . $to . '>');
    if (substr($rcptTo,0,1) !== '2' && substr($rcptTo,0,1) !== '3') { fclose($fp); error_log('smtp_send: RCPT TO failed ' . trim($rcptTo)); return false; }

    $dataResp = $cmd('DATA');
    if (substr($dataResp,0,3) !== '354') { fclose($fp); error_log('smtp_send: DATA not accepted ' . trim($dataResp)); return false; }

    $headers = [];
    $headers[] = 'From: ' . encode_address($from, $fromName);
    $headers[] = 'To: ' . encode_address($to, $toName ?: $to);
    $headers[] = 'Subject: ' . encode_header($subject);
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';

    $msg = implode("\r\n", $headers) . "\r\n\r\n" . dot_stuff($htmlBody) . "\r\n.";
    fwrite($fp, $msg . "\r\n");
    $final = $read();
    $cmd('QUIT');
    fclose($fp);
    if (substr($final,0,1) !== '2') { error_log('smtp_send: final response failed ' . trim($final)); return false; }
    return true;
}

function encode_header(string $str): string {
    return '=?UTF-8?B?' . base64_encode($str) . '?=';
}
function encode_address(string $email, string $name): string {
    $name = trim($name);
    return ($name !== '' ? encode_header($name) . ' ' : '') . '<' . $email . '>';
}
function dot_stuff(string $body): string {
    $body = str_replace(["\r\n","\r"], "\n", $body);
    $lines = explode("\n", $body);
    foreach ($lines as &$l) { if (isset($l[0]) && $l[0] === '.') $l = '.' . $l; }
    return implode("\r\n", $lines);
}
