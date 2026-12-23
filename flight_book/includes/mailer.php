<?php
function skyway_mail_config() {
    $configFile = __DIR__ . "/../config/mail.php";
    if (!is_file($configFile)) return [];
    $config = require $configFile;
    return is_array($config) ? $config : [];
}

function skyway_mail_is_configured() {
    $config = skyway_mail_config();
    $required = ["host", "port", "username", "password", "from_email", "from_name", "to_email"];
    foreach ($required as $key) {
        if (!isset($config[$key]) || trim((string)$config[$key]) === "") return false;
    }
    if (strpos((string)$config["username"], "your-") !== false ||
        strpos((string)$config["password"], "your-") !== false ||
        strpos((string)$config["to_email"], "example.com") !== false) return false;
    return filter_var($config["from_email"], FILTER_VALIDATE_EMAIL) &&
           filter_var($config["to_email"], FILTER_VALIDATE_EMAIL) &&
           filter_var($config["username"], FILTER_VALIDATE_EMAIL);
}

function skyway_smtp_reply($socket) {
    $response = "";
    do {
        $line = fgets($socket, 515);
        if ($line === false) throw new RuntimeException("The mail server did not return a response.");
        $response .= $line;
        $continue = strlen($line) >= 4 && $line[3] === "-";
    } while ($continue);

    return [(int)substr($response, 0, 3), $response];
}

function skyway_smtp_command($socket, $command, $expectedCodes) {
    if ($command !== null && fwrite($socket, $command . "\r\n") === false) {
        throw new RuntimeException("Could not write to the mail server.");
    }

    [$code, $response] = skyway_smtp_reply($socket);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException("The mail server returned SMTP code " . $code . ".");
    }
    return $response;
}

function skyway_send_contact_email($senderName, $senderEmail, $subject, $message) {
    if (!skyway_mail_is_configured()) {
        throw new RuntimeException("Email sending is not configured yet.");
    }

    $config = skyway_mail_config();
    $host = trim((string)$config["host"]);
    $port = (int)$config["port"];
    $security = strtolower((string)($config["security"] ?? "tls"));
    $timeout = max(5, min(30, (int)($config["timeout"] ?? 15)));
    if ($port < 1 || $port > 65535 || !in_array($security, ["tls", "ssl"], true)) {
        throw new RuntimeException("The SMTP settings are invalid.");
    }
    if ($security === "tls" && !extension_loaded("openssl")) {
        throw new RuntimeException("PHP OpenSSL is required for secure email delivery.");
    }

    $transport = $security === "ssl" ? "ssl://" : "tcp://";
    $socket = @stream_socket_client($transport . $host . ":" . $port, $errno, $error, $timeout, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException("Could not connect to the configured mail server.");
    stream_set_timeout($socket, $timeout);

    try {
        skyway_smtp_command($socket, null, [220]);
        skyway_smtp_command($socket, "EHLO skyway.local", [250]);

        if ($security === "tls") {
            skyway_smtp_command($socket, "STARTTLS", [220]);
            $cryptoReady = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($cryptoReady !== true) throw new RuntimeException("Could not establish a secure SMTP connection.");
            skyway_smtp_command($socket, "EHLO skyway.local", [250]);
        }

        skyway_smtp_command($socket, "AUTH LOGIN", [334]);
        skyway_smtp_command($socket, base64_encode((string)$config["username"]), [334]);
        skyway_smtp_command($socket, base64_encode((string)$config["password"]), [235]);
        skyway_smtp_command($socket, "MAIL FROM:<" . $config["from_email"] . ">", [250]);
        skyway_smtp_command($socket, "RCPT TO:<" . $config["to_email"] . ">", [250, 251]);
        skyway_smtp_command($socket, "DATA", [354]);

        $safeName = trim(preg_replace("/[\r\n]+/", " ", (string)$senderName));
        $safeSubject = trim(preg_replace("/[\r\n]+/", " ", (string)$subject));
        $fromName = "=?UTF-8?B?" . base64_encode((string)$config["from_name"]) . "?=";
        $encodedSubject = "=?UTF-8?B?" . base64_encode($safeSubject) . "?=";
        $body = "New message sent from the SkyWay contact form\n\n";
        $body .= "Name: " . $safeName . "\n";
        $body .= "Email: " . $senderEmail . "\n";
        $body .= "Subject: " . $safeSubject . "\n\n";
        $body .= "Message:\n" . str_replace(["\r\n", "\r"], "\n", (string)$message) . "\n";
        $body = preg_replace("/^\./m", "..", $body);
        $body = str_replace("\n", "\r\n", $body);

        $headers = [
            "Date: " . gmdate("D, d M Y H:i:s O"),
            "From: " . $fromName . " <" . $config["from_email"] . ">",
            "To: <" . $config["to_email"] . ">",
            "Reply-To: <" . $senderEmail . ">",
            "Subject: " . $encodedSubject,
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=UTF-8",
            "Content-Transfer-Encoding: 8bit"
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        if (fwrite($socket, $payload . "\r\n.\r\n") === false) {
            throw new RuntimeException("Could not submit the message to the mail server.");
        }
        [$responseCode] = skyway_smtp_reply($socket);
        if ($responseCode !== 250) throw new RuntimeException("The mail server did not accept the message.");
        skyway_smtp_command($socket, "QUIT", [221]);
    } finally {
        fclose($socket);
    }
}
