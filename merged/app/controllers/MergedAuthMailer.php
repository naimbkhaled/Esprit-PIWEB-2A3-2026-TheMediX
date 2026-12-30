<?php

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

class MergedAuthMailer
{
    private static ?string $lastError = null;

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    public static function lastUserFacingError(): string
    {
        return self::formatUserFacingError((string) (self::$lastError ?? ''));
    }

    public static function formatUserFacingError(string $errorMessage): string
    {
        $lower = strtolower($errorMessage);

        if (str_contains($lower, 'unrecognised ip address') || str_contains($lower, 'unrecognized ip address')) {
            $ipHint = '';
            if (preg_match('/address\s+([0-9a-f.:]+)/i', $errorMessage, $matches)) {
                $ipHint = ' (' . rtrim($matches[1], '.') . ')';
            }
            return 'Brevo a bloqué l’envoi car votre adresse IP' . $ipHint
                . ' n’est pas autorisée. Ajoutez-la ou désactivez la restriction IP sur '
                . 'https://app.brevo.com/security/authorised_ips puis réessayez.';
        }

        if (str_contains($lower, 'key not found') || str_contains($lower, 'invalid api') || str_contains($lower, 'http 401')) {
            return 'La clé API Brevo est invalide ou expirée. Vérifiez app/config/MergedMail.php (MERGED_MAIL_BREVO_API_KEY).';
        }

        if (str_contains($lower, 'sender') && (str_contains($lower, 'not valid') || str_contains($lower, 'verified') || str_contains($lower, 'unauthorized'))) {
            return 'L’adresse e-mail d’expédition n’est pas vérifiée sur Brevo. Vérifiez https://app.brevo.com/senders.';
        }

        if (str_contains($lower, 'ssl certificate') || str_contains($lower, 'curl')) {
            return 'Erreur de connexion sécurisée vers Brevo (cURL/SSL). Consultez storage/logs/mail.log pour le détail.';
        }

        return 'L’envoi de l’e-mail via Brevo a échoué. Consultez storage/logs/mail.log pour le détail.';
    }

    private static function config(): array
    {
        static $cfg = null;
        if ($cfg === null) {
            $file = ROOT . '/app/config/MergedMail.php';
            $cfg = is_file($file) ? (require $file) : [];
        }
        return $cfg;
    }

    public static function isConfigured(): bool
    {
        $cfg = self::config();
        $fromEmail = trim((string) ($cfg['from_email'] ?? ''));
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (trim((string) ($cfg['brevo_api_key'] ?? '')) !== '') {
            return true;
        }
        return trim((string) ($cfg['smtp_host'] ?? '')) !== ''
            && trim((string) ($cfg['smtp_username'] ?? '')) !== ''
            && trim((string) ($cfg['smtp_password'] ?? '')) !== '';
    }

    public static function sendPasswordReset(array $user, string $token): void
    {
        $baseUrl = self::baseUrl();
        $resetUrl = $baseUrl . '/index.php?page=reset&token=' . rawurlencode($token);
        $name = htmlspecialchars((string) $user['display_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<p>Bonjour ' . $name . ',</p>'
            . '<p>Pour choisir un nouveau mot de passe MediX, utilisez le lien suivant. '
            . 'Il est valable pendant 60 minutes.</p>'
            . '<p><a href="' . $safeUrl . '">Réinitialiser mon mot de passe</a></p>'
            . '<p>Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.</p>';
        $text = 'Lien de réinitialisation (valable 60 minutes) : ' . $resetUrl;
        $subject = 'Réinitialisation de votre mot de passe – MediX';

        self::deliver($user, $subject, $html, $text, true);
    }

    public static function sendTwoFactorCode(array $user, string $code): bool
    {
        $name = htmlspecialchars((string) $user['display_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<p>Bonjour ' . $name . ',</p>'
            . '<p>Votre code de vérification en deux étapes The MediX est :</p>'
            . '<p style="font-size:24px;font-weight:700;letter-spacing:4px;">' . $safeCode . '</p>'
            . '<p>Ce code est valable 5 minutes et à usage unique.</p>';
        $text = 'Code de vérification 2FA MediX : ' . $code . ' (valable 5 minutes)';
        $subject = 'Votre code de vérification – MediX';

        return self::deliver($user, $subject, $html, $text, false);
    }

    private static function deliver(
        array $user,
        string $subject,
        string $html,
        string $text,
        bool $throwOnFailure
    ): bool {
        $cfg = self::config();
        self::$lastError = null;
        $fromEmail = trim((string) ($cfg['from_email'] ?? ''));
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            self::$lastError = 'Email sender is not configured.';
            if ($throwOnFailure) {
                throw new RuntimeException(self::$lastError);
            }
            return false;
        }
        $fromName = trim((string) ($cfg['from_name'] ?? '')) ?: 'The MediX';

        $brevoKey = trim((string) ($cfg['brevo_api_key'] ?? ''));
        $lastError = null;
        if ($brevoKey !== '') {
            try {
                self::sendViaBrevo($brevoKey, $fromEmail, $fromName, $user, $subject, $html, $text);
                return true;
            } catch (RuntimeException $exception) {
                $lastError = $exception->getMessage();
                self::$lastError = $lastError;
                error_log('Merged auth Brevo delivery failed: ' . $lastError);
                self::logFallback((string) $user['email'], 'BREVO_ERR: ' . $subject, $lastError);
            }
        }

        $host = trim((string) ($cfg['smtp_host'] ?? ''));
        $username = trim((string) ($cfg['smtp_username'] ?? ''));
        $password = (string) ($cfg['smtp_password'] ?? '');
        if ($host !== '' && $username !== '' && $password !== '') {
            try {
                self::sendViaSmtp(
                    $host,
                    $username,
                    $password,
                    (int) ($cfg['smtp_port'] ?? 587),
                    (string) ($cfg['smtp_secure'] ?? 'tls'),
                    $fromEmail,
                    $fromName,
                    $user,
                    $subject,
                    $html,
                    $text
                );
                self::$lastError = null;
                return true;
            } catch (RuntimeException $exception) {
                $lastError = $exception->getMessage();
                self::$lastError = $lastError;
                error_log('Merged auth SMTP delivery failed: ' . $lastError);
                self::logFallback((string) $user['email'], 'SMTP_ERR: ' . $subject, $lastError);
            }
        }

        self::$lastError = $lastError ?: 'Email delivery failed.';
        if (!$throwOnFailure) {
            self::logFallback((string) $user['email'], $subject, $text);
        }
        if ($throwOnFailure) {
            throw new RuntimeException(self::$lastError);
        }
        return false;
    }

    private static function logFallback(string $toEmail, string $subject, string $body): void
    {
        $dir = ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $line = sprintf(
            "[%s] TO=%s | SUBJECT=%s | BODY=%s%s",
            date('Y-m-d H:i:s'),
            $toEmail,
            $subject,
            preg_replace('/\s+/', ' ', trim($body)),
            PHP_EOL
        );
        @file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
    }

    private static function sendViaBrevo(
        string $apiKey,
        string $fromEmail,
        string $fromName,
        array $user,
        string $subject,
        string $html,
        string $text = ''
    ): void {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL is required for Brevo mail delivery.');
        }

        $curl = curl_init('https://api.brevo.com/v3/smtp/email');
        if ($curl === false) {
            throw new RuntimeException('Could not initialize Brevo mail delivery.');
        }
        $payload = [
            'sender' => ['name' => $fromName, 'email' => $fromEmail],
            'to' => [[
                'email' => (string) $user['email'],
                'name' => (string) ($user['display_name'] ?? $user['email']),
            ]],
            'subject' => $subject,
            'htmlContent' => $html,
        ];
        if (trim($text) !== '') {
            $payload['textContent'] = $text;
        }
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER => [
                'api-key: ' . $apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => $body,
        ]);
        $caBundle = 'C:/xampp/apache/bin/curl-ca-bundle.crt';
        if ((string) ini_get('curl.cainfo') === '' && is_file($caBundle)) {
            curl_setopt($curl, CURLOPT_CAINFO, $caBundle);
        }
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if (!is_string($response) || $status < 200 || $status >= 300) {
            throw new RuntimeException('Brevo did not accept email (HTTP ' . $status . '): ' . ($error ?: (string) $response));
        }
    }

    private static function sendViaSmtp(
        string $host,
        string $username,
        string $password,
        int $port,
        string $secure,
        string $fromEmail,
        string $fromName,
        array $user,
        string $subject,
        string $html,
        string $text
    ): void {
        require_once ROOT . '/app/libs/naim_doissier_medicale/PHPMailer/src/Exception.php';
        require_once ROOT . '/app/libs/naim_doissier_medicale/PHPMailer/src/PHPMailer.php';
        require_once ROOT . '/app/libs/naim_doissier_medicale/PHPMailer/src/SMTP.php';

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->Port = $port > 0 ? $port : 587;
            $mail->SMTPSecure = $secure === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress((string) $user['email'], (string) ($user['display_name'] ?? $user['email']));
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;
            if (!$mail->send()) {
                throw new RuntimeException('SMTP did not accept the email.');
            }
        } catch (PHPMailerException $exception) {
            throw new RuntimeException('SMTP could not send the email.', 0, $exception);
        }
    }

    private static function baseUrl(): string
    {
        $configured = trim((string) getenv('MERGED_PUBLIC_BASE_URL'));
        if ($configured !== '') {
            $parts = parse_url($configured);
            if (!filter_var($configured, FILTER_VALIDATE_URL)
                || !is_array($parts)
                || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
                || empty($parts['host'])) {
                throw new RuntimeException('The public MediX base URL is invalid.');
            }
            return rtrim($configured, '/');
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = '';
        $port = (int) ($_SERVER['SERVER_PORT'] ?? ($scheme === 'https' ? 443 : 80));
        if (!empty($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
            $rawHost = trim($_SERVER['HTTP_HOST']);
            if (preg_match('/^([a-z0-9.-]+)(?::([0-9]+))?$/i', $rawHost, $matches)) {
                $host = $matches[1];
                if (isset($matches[2]) && $matches[2] !== '') {
                    $port = (int) $matches[2];
                }
            }
        }
        if ($host === '') {
            $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
        }
        if (!preg_match('/^[a-z0-9.-]+$/i', $host)) {
            throw new RuntimeException('The public MediX host is invalid.');
        }
        $portSuffix = ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)
            ? ''
            : ':' . $port;
        $basePath = defined('BASE_URL') ? BASE_URL : '/public';
        return $scheme . '://' . $host . $portSuffix . $basePath;
    }
}
