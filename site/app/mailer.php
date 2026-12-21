<?php
declare(strict_types=1);

/* =========================================================
 * Envoi d'e-mails : SMTP (recommandé) ou mail() de l'hébergeur.
 * Aucune librairie externe nécessaire.
 * ========================================================= */

function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool {
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    if ($replyTo !== null && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $replyTo = null;

    $from     = cfg('from_email');
    $fromName = str_replace(["\r", "\n", '"'], '', (string)cfg('from_name', 'DTM'));
    $subject  = str_replace(["\r", "\n"], ' ', $subject);
    $domain   = substr(strrchr($from, '@') ?: '@localhost', 1);

    $headers = [
        'Date: ' . date('r'),
        'From: "' . encode_header($fromName) . '" <' . $from . '>',
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    if ($replyTo) $headers[] = 'Reply-To: ' . $replyTo;
    $encodedBody = rtrim(chunk_split(base64_encode($body), 76, "\r\n"));

    // Mode test : les e-mails sont écrits dans app/data/mails.log au lieu d'être envoyés
    if (cfg('mail_mode') === 'log') {
        $log = "=== " . date('c') . " ===\nÀ : $to\nObjet : $subject\nRéponse à : " . ($replyTo ?: '—') . "\n\n$body\n\n";
        return file_put_contents(DATA_DIR . '/mails.log', $log, FILE_APPEND | LOCK_EX) !== false;
    }

    if (cfg('smtp_host')) {
        try {
            return smtp_send($to, encode_header($subject), $headers, $encodedBody);
        } catch (Throwable $e) {
            error_log('[DTM] SMTP : ' . $e->getMessage());
            return false;
        }
    }
    return mail($to, encode_header($subject), $encodedBody, implode("\r\n", $headers), '-f' . $from);
}

function encode_header(string $s): string {
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

function smtp_send(string $to, string $subject, array $headers, string $body): bool {
    $host = cfg('smtp_host');
    $port = (int)cfg('smtp_port', 465);
    $ssl  = $port === 465;
    $ctx  = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("connexion impossible ($errstr)");
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $out = '';
        while (($line = fgets($fp, 515)) !== false) {
            $out .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $out;
    };
    $cmd = function (?string $c, array $ok) use ($fp, $read): string {
        if ($c !== null) fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) {
            throw new RuntimeException('réponse inattendue : ' . trim($r));
        }
        return $r;
    };

    $ehlo = 'EHLO ' . (parse_url((string)cfg('site_url'), PHP_URL_HOST) ?: 'localhost');
    $cmd(null, [220]);
    $cmd($ehlo, [250]);
    if (!$ssl) {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS impossible');
        $cmd($ehlo, [250]);
    }
    $cmd('AUTH LOGIN', [334]);
    $cmd(base64_encode((string)cfg('smtp_user')), [334]);
    $cmd(base64_encode((string)cfg('smtp_pass')), [235]);
    $cmd('MAIL FROM:<' . cfg('from_email') . '>', [250]);
    $cmd('RCPT TO:<' . $to . '>', [250, 251]);
    $cmd('DATA', [354]);
    $msg = implode("\r\n", array_merge(['To: <' . $to . '>', 'Subject: ' . $subject], $headers)) . "\r\n\r\n" . $body . "\r\n.";
    $cmd($msg, [250]);
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return true;
}
