<?php

class MergedAuthOAuth
{
    private const PROVIDERS = [
        'google' => [
            'label' => 'Google',
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token',
            'scope' => 'openid email profile',
            'prompt' => 'select_account',
        ],
        'discord' => [
            'label' => 'Discord',
            'authorize' => 'https://discord.com/oauth2/authorize',
            'token' => 'https://discord.com/api/oauth2/token',
            'scope' => 'identify email',
            'prompt' => 'consent',
        ],
        'github' => [
            'label' => 'GitHub',
            'authorize' => 'https://github.com/login/oauth/authorize',
            'token' => 'https://github.com/login/oauth/access_token',
            'scope' => 'read:user user:email',
            'prompt' => '',
        ],
    ];

    public static function providers(): array
    {
        return [
            'google' => 'Google',
            'discord' => 'Discord',
            'github' => 'GitHub',
        ];
    }

    public static function start(string $provider): ?string
    {
        if (!isset(self::PROVIDERS[$provider])) {
            return 'Ce fournisseur de connexion n’est pas reconnu.';
        }

        $credentials = self::credentials($provider);
        if ($credentials['client_id'] === '' || $credentials['client_secret'] === '') {
            return 'La connexion avec ' . self::PROVIDERS[$provider]['label']
                . ' n’est pas configurée sur ce serveur (app/config/MergedOAuth.php).';
        }

        $state = bin2hex(random_bytes(32));
        $redirectUri = self::redirectUri();
        $_SESSION['merged_oauth'] = [
            'provider' => $provider,
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ];

        $providerConfig = self::PROVIDERS[$provider];
        $parameters = [
            'response_type' => 'code',
            'client_id' => $credentials['client_id'],
            'redirect_uri' => $redirectUri,
            'scope' => $providerConfig['scope'],
            'state' => $state,
        ];
        if ($providerConfig['prompt'] !== '') {
            $parameters['prompt'] = $providerConfig['prompt'];
        }

        header('Location: ' . $providerConfig['authorize'] . '?'
            . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986));
        exit;
    }

    public static function callback(array $query): array
    {
        $saved = $_SESSION['merged_oauth'] ?? null;
        unset($_SESSION['merged_oauth']);
        if (!is_array($saved) || !is_string($saved['provider'] ?? null)
            || !is_string($saved['state'] ?? null)) {
            throw new RuntimeException('La session de connexion a expiré. Réessayez.');
        }

        $provider = $saved['provider'];
        if (!isset(self::PROVIDERS[$provider])) {
            throw new RuntimeException('Le fournisseur de connexion n’est pas reconnu.');
        }
        $label = self::PROVIDERS[$provider]['label'];

        if (isset($query['error'])) {
            $errCode = is_string($query['error']) ? trim($query['error']) : 'unknown_error';
            $errDesc = is_string($query['error_description'] ?? null) ? trim($query['error_description']) : '';
            self::logError($provider, 'callback_error', $errCode . ($errDesc !== '' ? ': ' . $errDesc : ''));
            if ($errCode === 'access_denied') {
                throw new RuntimeException('La connexion avec ' . $label . ' a été annulée.');
            }
            if ($errCode === 'redirect_uri_mismatch') {
                throw new RuntimeException(
                    'URL de rappel OAuth invalide pour ' . $label . '. Consultez storage/logs/oauth.log.'
                );
            }
            throw new RuntimeException(
                'La connexion avec ' . $label . ' a échoué (' . $errCode . '). Consultez storage/logs/oauth.log.'
            );
        }

        $state = $query['state'] ?? null;
        $code = $query['code'] ?? null;
        if (!is_string($state) || !hash_equals($saved['state'], $state)
            || !is_string($code) || $code === '') {
            throw new RuntimeException('La vérification de connexion a échoué. Réessayez.');
        }

        $redirectUri = is_string($saved['redirect_uri'] ?? null) && $saved['redirect_uri'] !== ''
            ? $saved['redirect_uri']
            : self::redirectUri();

        $token = self::exchangeCode($provider, $code, $redirectUri);
        $profile = self::fetchProfile($provider, $token);
        if ($profile['id'] === '' || !$profile['verified']
            || !filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
            self::logError(
                $provider,
                'profile_incomplete',
                'missing id/verified email (has_id=' . ($profile['id'] !== '' ? '1' : '0')
                    . ', verified=' . ($profile['verified'] ? '1' : '0') . ')'
            );
            throw new RuntimeException('Le fournisseur ' . $label . ' n’a pas fourni une adresse e-mail vérifiée.');
        }

        return [
            'provider' => $provider,
            'provider_user_id' => $profile['id'],
            'email' => strtolower(trim($profile['email'])),
            'verified' => true,
            'display_name' => $profile['name'],
        ];
    }

    public static function redirectUri(): string
    {
        $configured = trim((string) getenv('MERGED_OAUTH_CALLBACK_URL'));
        if ($configured === '') {
            $cfg = self::config();
            $configured = trim((string) ($cfg['callback_url'] ?? ''));
        }
        if ($configured !== '') {
            return $configured;
        }

        return self::detectCallbackUrl();
    }

    private static function config(): array
    {
        static $cfg = null;
        if ($cfg === null) {
            $file = defined('ROOT')
                ? ROOT . '/app/config/MergedOAuth.php'
                : dirname(__DIR__) . '/config/MergedOAuth.php';
            $loaded = is_file($file) ? (require $file) : [];
            $cfg = is_array($loaded) ? $loaded : [];
        }
        return $cfg;
    }

    private static function credentials(string $provider): array
    {
        $prefix = 'MERGED_OAUTH_' . strtoupper($provider) . '_';
        $cfg = self::config();
        $providerCfg = is_array($cfg['providers'][$provider] ?? null) ? $cfg['providers'][$provider] : [];

        $envId = trim((string) getenv($prefix . 'CLIENT_ID'));
        $envSecret = trim((string) getenv($prefix . 'CLIENT_SECRET'));

        return [
            'client_id' => $envId !== '' ? $envId : trim((string) ($providerCfg['client_id'] ?? '')),
            'client_secret' => $envSecret !== '' ? $envSecret : trim((string) ($providerCfg['client_secret'] ?? '')),
        ];
    }

    private static function detectCallbackUrl(): string
    {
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
            $serverName = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
            $host = preg_match('/^[a-z0-9.-]+$/i', $serverName) ? $serverName : 'localhost';
        }

        $portSuffix = ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)
            ? ''
            : ':' . $port;
        $basePath = defined('BASE_URL') ? BASE_URL : '/public';
        return $scheme . '://' . $host . $portSuffix . $basePath . '/index.php?page=oauth_callback';
    }

    private static function exchangeCode(string $provider, string $code, string $redirectUri): string
    {
        $credentials = self::credentials($provider);
        $body = http_build_query([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $credentials['client_id'],
            'client_secret' => $credentials['client_secret'],
        ], '', '&', PHP_QUERY_RFC3986);
        $headers = ['Content-Type: application/x-www-form-urlencoded'];
        if ($provider !== 'google') {
            $headers[] = 'Accept: application/json';
        }

        $data = self::requestJson($provider, 'token', 'POST', self::PROVIDERS[$provider]['token'], $headers, $body, $redirectUri);
        if (!is_string($data['access_token'] ?? null) || $data['access_token'] === '') {
            $errCode = is_string($data['error'] ?? null) ? $data['error'] : 'missing_access_token';
            $errDesc = is_string($data['error_description'] ?? null) ? $data['error_description'] : '';
            self::logError($provider, 'token_error', $errCode . ($errDesc !== '' ? ': ' . $errDesc : '') . ' (redirect_uri=' . $redirectUri . ')');
            throw new RuntimeException(self::friendlyProviderError($provider, $errCode, $errDesc, $redirectUri));
        }
        return $data['access_token'];
    }

    private static function fetchProfile(string $provider, string $token): array
    {
        $authorization = ['Authorization: Bearer ' . $token];

        if ($provider === 'google') {
            $data = self::requestJson(
                $provider,
                'userinfo',
                'GET',
                'https://openidconnect.googleapis.com/v1/userinfo',
                $authorization
            );
            return [
                'id' => (string) ($data['sub'] ?? ''),
                'email' => (string) ($data['email'] ?? ''),
                'verified' => filter_var($data['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'name' => trim((string) ($data['name'] ?? '')),
            ];
        }

        if ($provider === 'github') {
            $headers = array_merge($authorization, [
                'Accept: application/vnd.github+json',
                'User-Agent: The-MediX',
            ]);
            $profile = self::requestJson($provider, 'user', 'GET', 'https://api.github.com/user', $headers);
            $emails = self::requestJson($provider, 'user_emails', 'GET', 'https://api.github.com/user/emails', $headers);
            $email = '';
            foreach ($emails as $row) {
                if (!is_array($row) || empty($row['verified'])) {
                    continue;
                }
                if (!empty($row['primary'])) {
                    $email = (string) ($row['email'] ?? '');
                    break;
                }
                if ($email === '') {
                    $email = (string) ($row['email'] ?? '');
                }
            }
            $rawName = trim((string) ($profile['name'] ?? ''));
            $rawLogin = trim((string) ($profile['login'] ?? ''));
            return [
                'id' => (string) ($profile['id'] ?? ''),
                'email' => $email,
                'verified' => $email !== '',
                'name' => $rawName !== '' ? $rawName : $rawLogin,
            ];
        }

        $data = self::requestJson($provider, 'userinfo', 'GET', 'https://discord.com/api/users/@me', $authorization);
        $globalName = trim((string) ($data['global_name'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        return [
            'id' => (string) ($data['id'] ?? ''),
            'email' => (string) ($data['email'] ?? ''),
            'verified' => filter_var($data['verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'name' => $globalName !== '' ? $globalName : $username,
        ];
    }

    private static function requestJson(
        string $provider,
        string $stage,
        string $method,
        string $url,
        array $headers,
        ?string $body = null,
        string $redirectUri = ''
    ): array {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('La connexion OAuth nécessite l’extension PHP cURL.');
        }

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('La connexion au fournisseur OAuth a échoué.');
        }
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'Medix-OAuth',
        ];
        $hasAcceptHeader = false;
        foreach ($headers as $header) {
            if (stripos($header, 'Accept:') === 0) {
                $hasAcceptHeader = true;
                break;
            }
        }
        $options[CURLOPT_HTTPHEADER] = $hasAcceptHeader
            ? $headers
            : array_merge(['Accept: application/json'], $headers);
        $caBundle = 'C:/xampp/apache/bin/curl-ca-bundle.crt';
        if ((string) ini_get('curl.cainfo') === '' && is_file($caBundle)) {
            $options[CURLOPT_CAINFO] = $caBundle;
        }
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if (!is_string($response) || $status < 200 || $status >= 300) {
            $errCode = '';
            $errDesc = '';
            if (is_string($response) && $response !== '') {
                $decoded = json_decode($response, true);
                if (is_array($decoded)) {
                    $errCode = is_string($decoded['error'] ?? null) ? $decoded['error'] : '';
                    $errDesc = is_string($decoded['error_description'] ?? null)
                        ? $decoded['error_description']
                        : (is_string($decoded['message'] ?? null) ? $decoded['message'] : '');
                }
            }
            $detail = 'HTTP ' . $status
                . ($curlError !== '' ? ' curl=' . $curlError : '')
                . ($errCode !== '' ? ' error=' . $errCode : '')
                . ($errDesc !== '' ? ' desc=' . $errDesc : '')
                . ($redirectUri !== '' ? ' redirect_uri=' . $redirectUri : '');
            self::logError($provider, $stage, $detail);
            throw new RuntimeException(self::friendlyProviderError($provider, $errCode, $errDesc, $redirectUri));
        }

        try {
            $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            self::logError($provider, $stage, 'invalid_json: ' . $exception->getMessage());
            throw new RuntimeException('Le fournisseur a renvoyé une réponse invalide.', 0, $exception);
        }
        if (!is_array($data)) {
            self::logError($provider, $stage, 'non_array_json');
            throw new RuntimeException('Le fournisseur a renvoyé une réponse invalide.');
        }
        return $data;
    }

    private static function friendlyProviderError(
        string $provider,
        string $errCode,
        string $errDesc,
        string $redirectUri
    ): string {
        $label = self::PROVIDERS[$provider]['label'] ?? ucfirst($provider);
        $combined = strtolower($errCode . ' ' . $errDesc);

        if (str_contains($combined, 'redirect_uri_mismatch') || str_contains($combined, 'redirect_uri')) {
            return 'URL de rappel ' . $label . ' non autorisée (' . $redirectUri . '). Vérifiez la configuration OAuth du fournisseur.';
        }
        if (str_contains($combined, 'invalid_client') || str_contains($combined, 'incorrect_client_credentials')) {
            return 'Identifiants OAuth ' . $label . ' invalides. Vérifiez Client ID et Client Secret dans app/config/MergedOAuth.php.';
        }
        if (str_contains($combined, 'invalid_grant') || str_contains($combined, 'bad_verification_code')) {
            return 'Le code de connexion ' . $label . ' a expiré ou est invalide. Réessayez.';
        }

        return 'Impossible de terminer la connexion avec ' . $label . '. Consultez storage/logs/oauth.log pour le détail.';
    }

    private static function logError(string $provider, string $stage, string $message): void
    {
        $root = defined('ROOT') ? ROOT : dirname(__DIR__, 2);
        $dir = $root . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $clean = preg_replace('/\s+/', ' ', trim($message)) ?? '';
        $clean = mb_substr($clean, 0, 500);
        $line = sprintf(
            "[%s] PROVIDER=%s | STAGE=%s | %s%s",
            date('Y-m-d H:i:s'),
            $provider,
            $stage,
            $clean,
            PHP_EOL
        );
        @file_put_contents($dir . '/oauth.log', $line, FILE_APPEND | LOCK_EX);
    }
}
