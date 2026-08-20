<?php
// includes/SMTPMailer.php
// Zero-dependency Pure PHP Socket SMTP Mailer with SSL/TLS & Verbose Error Capture

class SMTPMailer {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption; // 'ssl', 'tls', or ''

    public function __construct($host, $port = 465, $username = '', $password = '', $encryption = 'ssl') {
        $this->host       = $host;
        $this->port       = $port;
        $this->username   = $username;
        $this->password   = $password;
        $this->encryption = strtolower($encryption);
    }

    public function send($fromEmail, $fromName, $toEmail, $subject, $htmlBody) {
        $connectionHost = ($this->encryption === 'ssl') ? 'ssl://' . $this->host : $this->host;
        
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            ]
        ]);

        $socket = @stream_socket_client(
            $connectionHost . ':' . $this->port,
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$socket) {
            return ['success' => false, 'error' => "SMTP connection failed to {$this->host}:{$this->port} - {$errstr} ({$errno})"];
        }

        $res = $this->getResponse($socket);

        // Send EHLO
        $res = $this->sendCommand($socket, "EHLO " . gethostname());

        if ($this->encryption === 'tls') {
            $res = $this->sendCommand($socket, "STARTTLS");
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return ['success' => false, 'error' => "TLS negotiation failed"];
            }
            $res = $this->sendCommand($socket, "EHLO " . gethostname());
        }

        // Authenticate if username is provided
        if (!empty($this->username) && !empty($this->password)) {
            $res = $this->sendCommand($socket, "AUTH LOGIN");
            if (substr($res, 0, 3) !== '334') {
                fclose($socket);
                return ['success' => false, 'error' => "AUTH LOGIN rejected: " . trim($res)];
            }

            $res = $this->sendCommand($socket, base64_encode($this->username));
            if (substr($res, 0, 3) !== '334') {
                fclose($socket);
                return ['success' => false, 'error' => "Username rejected: " . trim($res)];
            }

            $res = $this->sendCommand($socket, base64_encode($this->password));
            if (substr($res, 0, 3) !== '235') {
                fclose($socket);
                return ['success' => false, 'error' => "Password rejected by Gmail: " . trim($res)];
            }
        }

        // MAIL FROM
        $res = $this->sendCommand($socket, "MAIL FROM: <{$fromEmail}>");
        if (substr($res, 0, 3) !== '250') {
            fclose($socket);
            return ['success' => false, 'error' => "MAIL FROM rejected: " . trim($res)];
        }

        // RCPT TO
        $res = $this->sendCommand($socket, "RCPT TO: <{$toEmail}>");
        if (substr($res, 0, 3) !== '250') {
            fclose($socket);
            return ['success' => false, 'error' => "RCPT TO rejected: " . trim($res)];
        }

        // DATA
        $res = $this->sendCommand($socket, "DATA");
        if (substr($res, 0, 3) !== '354') {
            fclose($socket);
            return ['success' => false, 'error' => "DATA rejected: " . trim($res)];
        }

        // Headers & Body
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
        $headers .= "To: <{$toEmail}>\r\n";
        $headers .= "Subject: {$subject}\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "X-Mailer: DeliveryTracker-PHP/" . phpversion() . "\r\n";

        $message = $headers . "\r\n" . $htmlBody . "\r\n.";
        $res = $this->sendCommand($socket, $message);
        if (substr($res, 0, 3) !== '250') {
            fclose($socket);
            return ['success' => false, 'error' => "Message payload rejected: " . trim($res)];
        }

        // QUIT
        $this->sendCommand($socket, "QUIT");
        fclose($socket);

        return ['success' => true];
    }

    private function sendCommand($socket, $cmd) {
        fwrite($socket, $cmd . "\r\n");
        return $this->getResponse($socket);
    }

    private function getResponse($socket) {
        $response = "";
        while ($line = fgets($socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) === " ") {
                break;
            }
        }
        return $response;
    }
}
