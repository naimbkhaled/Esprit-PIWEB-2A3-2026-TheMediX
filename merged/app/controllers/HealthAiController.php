<?php

require_once ROOT . '/app/models/HealthAiMessageModel.php';

class HealthAiController
{
    private const MAX_HISTORY = 24;
    private const MIN_LEN = 2;
    private const MAX_LEN = 1000;

    public function history(): void
    {
        $this->requireApiAuth();
        $cfg = $this->effectiveConfig();
        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'active_model' => $this->activeModelLabel($cfg),
            'provider' => $this->activeProvider($cfg),
            'messages' => $this->serializedHistory(),
        ]);
    }

    public function ask(): void
    {
        $this->requireApiAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Méthode POST requise.'], 405);
        }

        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $this->json(['ok' => false, 'error' => 'Session expirée. Rechargez la page et réessayez.'], 403);
        }

        $rawMessage = is_string($_POST['message'] ?? null) ? $_POST['message'] : '';
        $message = trim((string) preg_replace('/[\p{C}&&[^\n\t]]+/u', '', $rawMessage));
        $len = mb_strlen($message, 'UTF-8');

        if ($len === 0) {
            $this->json(['ok' => false, 'error' => 'Veuillez saisir une question santé avant d’envoyer.'], 422);
        }
        if ($len < self::MIN_LEN) {
            $this->json(['ok' => false, 'error' => 'Votre question doit contenir au moins 2 caractères.'], 422);
        }
        if ($len > self::MAX_LEN) {
            $this->json(['ok' => false, 'error' => 'Votre message ne doit pas dépasser 1000 caractères.'], 422);
        }

        $role = MergedAuth::role() ?: 'patient';
        $userModel = new HealthAiMessageModel(
            null,
            'user',
            $message,
            'utilisateur',
            'chat',
            $role,
            date('H:i')
        );

        $history = $this->getHistoryModels();
        $cfg = $this->effectiveConfig();

        try {
            $result = $this->generateHealthReply($userModel, $history, $cfg);
        } catch (Throwable $e) {
            error_log('HealthAiController error: ' . $e->getMessage());
            $this->json([
                'ok' => false,
                'csrf' => MergedAuth::csrfToken(),
                'error' => 'Le modèle IA est temporairement indisponible ou limité. Réessayez dans quelques secondes.',
            ], 502);
        }

        $assistantModel = new HealthAiMessageModel(
            null,
            'assistant',
            $result['text'],
            $result['model'],
            $result['source'],
            $role,
            date('H:i')
        );

        $history[] = $userModel;
        $history[] = $assistantModel;
        $this->saveHistoryModels($history);

        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'active_model' => $this->activeModelLabel($cfg),
            'provider' => $this->activeProvider($cfg),
            'user' => $this->modelToArray($userModel),
            'reply' => $this->modelToArray($assistantModel),
        ]);
    }

    public function configure(): void
    {
        $this->requireApiAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Méthode POST requise.'], 405);
        }

        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $this->json(['ok' => false, 'error' => 'Session expirée. Rechargez la page.'], 403);
        }

        $provider = trim((string) ($_POST['provider'] ?? 'pollinations'));
        $apiKey = trim((string) ($_POST['api_key'] ?? ''));
        $model = trim((string) ($_POST['model'] ?? ''));
        $apiUrl = trim((string) ($_POST['api_url'] ?? ''));

        if (!in_array($provider, ['pollinations', 'gemini', 'huggingface', 'openai'], true)) {
            $this->json(['ok' => false, 'error' => 'Fournisseur IA invalide.'], 422);
        }
        if (in_array($provider, ['gemini', 'huggingface', 'openai'], true) && $apiKey === '' && !$this->hasKeyFor($provider, $this->baseConfig())) {
            $this->json(['ok' => false, 'error' => 'Saisissez une clé API valide pour ce fournisseur.'], 422);
        }
        if ($apiUrl !== '' && !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            $this->json(['ok' => false, 'error' => 'URL de l’API invalide.'], 422);
        }
        if (mb_strlen($apiKey) > 300 || mb_strlen($model) > 120) {
            $this->json(['ok' => false, 'error' => 'Clé ou nom de modèle trop long.'], 422);
        }

        if ($provider === 'pollinations' && $model === '' && $apiUrl === '') {
            unset($_SESSION['health_ai_cfg']);
        } else {
            $_SESSION['health_ai_cfg'] = [
                'provider' => $provider,
                'api_key' => $apiKey,
                'model' => $model,
                'api_url' => $apiUrl,
            ];
        }

        $cfg = $this->effectiveConfig();
        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'active_model' => $this->activeModelLabel($cfg),
            'provider' => $this->activeProvider($cfg),
        ]);
    }

    public function clear(): void
    {
        $this->requireApiAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Méthode POST requise.'], 405);
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $this->json(['ok' => false, 'error' => 'Session expirée.'], 403);
        }

        unset($_SESSION['health_ai_history']);
        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'messages' => [],
        ]);
    }

    private function generateHealthReply(HealthAiMessageModel $userMsg, array $history, array $cfg): array
    {
        $prompt = $userMsg->getMessage();
        $provider = $this->activeProvider($cfg);

        if ($provider === 'gemini' && $cfg['gemini_api_key'] !== '') {
            $text = $this->callGeminiApi($prompt, $history, $userMsg->getUserRole(), $cfg);
            return [
                'text' => $text,
                'model' => $cfg['gemini_model'],
                'source' => 'Google Gemini Health AI',
            ];
        }

        if ($provider === 'huggingface' && $cfg['hf_token'] !== '') {
            $result = $this->callHuggingFaceHealthApi($prompt, $history, $userMsg->getUserRole(), $cfg);
            return [
                'text' => $result['text'],
                'model' => $result['model'],
                'source' => 'Hugging Face Health AI',
            ];
        }

        if ($provider === 'openai' && $cfg['openai_key'] !== '') {
            $text = $this->callOpenAiCompatibleApi($prompt, $history, $userMsg->getUserRole(), $cfg);
            return [
                'text' => $text,
                'model' => $cfg['openai_model'],
                'source' => 'Health AI API',
            ];
        }

        // Primary free keyless AI model API: Pollinations AI
        try {
            $text = $this->callPollinationsApi($prompt, $history, $userMsg->getUserRole(), $cfg);
            return [
                'text' => $text,
                'model' => $cfg['pollinations_model'] ?: 'openai-fast',
                'source' => 'Pollinations Health IA (API gratuite)',
            ];
        } catch (RuntimeException $e) {
            error_log('Pollinations Health AI failed: ' . $e->getMessage());
            // Secondary free public health API: NIH MedlinePlus Health Topics API
            $medline = $this->fetchMedlinePlusSummary($prompt, (string) $cfg['medlineplus_endpoint']);
            if ($medline !== null) {
                return [
                    'text' => $medline['title'] . " :\n\n" . $medline['summary']
                        . "\n\nNote : Source médicale publique NIH MedlinePlus. Consultez un médecin MediX pour un avis personnalisé.",
                    'model' => 'NIH MedlinePlus',
                    'source' => 'NIH MedlinePlus API',
                ];
            }
            throw $e;
        }
    }

    private function systemPrompt(string $userRole): string
    {
        $roleContext = match ($userRole) {
            'doctor' => "L'utilisateur est un médecin sur The MediX (réponses cliniques synthétiques et rigoureuses).",
            'admin' => "L'utilisateur est administrateur sur The MediX (réponses claires de santé publique).",
            default => "L'utilisateur est un patient sur The MediX (réponses bienveillantes, claires et accessibles).",
        };

        return "Tu es MediX Health IA, un assistant médical intelligent intégré à la plateforme de santé The MediX.\n"
            . $roleContext . "\n"
            . "Instructions :\n"
            . "1. Réponds dans la langue de l'utilisateur (français par défaut) de façon claire, structurée et concise.\n"
            . "2. Aide sur les questions de santé générale, symptômes, glycémie, diabète, vaccinations, prévention et médicaments.\n"
            . "3. Rappelle brièvement qu'une réponse IA ne remplace pas une consultation médicale, et indique d'appeler les urgences (190 / 15 / 112) en cas de signe grave.";
    }

    private function callPollinationsApi(string $prompt, array $history, string $userRole, array $cfg): string
    {
        $url = $cfg['pollinations_url'] ?: 'https://text.pollinations.ai/';
        $model = $cfg['pollinations_model'] ?: 'openai-fast';

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($userRole)]];
        foreach (array_slice($history, -8) as $item) {
            $messages[] = [
                'role' => $item->getSender() === 'user' ? 'user' : 'assistant',
                'content' => $item->getMessage(),
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $raw = $this->httpRaw(
            'POST',
            $url,
            [
                'Content-Type: application/json',
                'Accept: application/json, text/plain;q=0.9',
                'User-Agent: TheMediX/1.0',
            ],
            json_encode([
                'model' => $model,
                'messages' => $messages,
                'private' => true,
            ], JSON_THROW_ON_ERROR)
        );

        $trimmed = trim($raw);
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            $content = $decoded['choices'][0]['message']['content']
                ?? $decoded['content']
                ?? $decoded['text']
                ?? '';
            $trimmed = is_string($content) ? trim($content) : '';
        }

        if ($trimmed === '') {
            throw new RuntimeException('Empty response from Pollinations AI.');
        }
        return $trimmed;
    }

    private function callGeminiApi(string $prompt, array $history, string $userRole, array $cfg): string
    {
        $model = preg_replace('/[^a-zA-Z0-9._-]/', '', $cfg['gemini_model']) ?: 'gemini-2.5-flash';
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model)
            . ':generateContent?key=' . rawurlencode($cfg['gemini_api_key']);

        $contents = [];
        foreach (array_slice($history, -8) as $item) {
            $contents[] = [
                'role' => $item->getSender() === 'user' ? 'user' : 'model',
                'parts' => [['text' => $item->getMessage()]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $prompt]],
        ];

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $this->systemPrompt($userRole)]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 700,
            ],
        ];

        $res = $this->httpJson('POST', $url, ['Content-Type: application/json'], $payload);
        $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!is_string($text) || trim($text) === '') {
            throw new RuntimeException('Empty Gemini response.');
        }
        return trim($text);
    }

    private function callHuggingFaceHealthApi(string $prompt, array $history, string $userRole, array $cfg): array
    {
        $modelsToTry = array_values(array_unique(array_filter([
            $cfg['hf_model'] ?: 'google/medgemma-4b-it',
            'google/medgemma-4b-it',
            'Qwen/Qwen2.5-7B-Instruct',
        ])));

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($userRole)]];
        foreach (array_slice($history, -8) as $item) {
            $messages[] = [
                'role' => $item->getSender() === 'user' ? 'user' : 'assistant',
                'content' => $item->getMessage(),
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $lastError = 'Hugging Face request failed.';
        foreach ($modelsToTry as $model) {
            try {
                $res = $this->httpJson(
                    'POST',
                    'https://router.huggingface.co/v1/chat/completions',
                    [
                        'Authorization: Bearer ' . $cfg['hf_token'],
                        'Content-Type: application/json',
                    ],
                    [
                        'model' => $model,
                        'messages' => $messages,
                        'temperature' => 0.4,
                        'max_tokens' => 650,
                    ]
                );
                $text = $res['choices'][0]['message']['content'] ?? '';
                if (is_string($text) && trim($text) !== '') {
                    return ['text' => trim($text), 'model' => $model];
                }
            } catch (RuntimeException $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new RuntimeException($lastError);
    }

    private function callOpenAiCompatibleApi(string $prompt, array $history, string $userRole, array $cfg): string
    {
        $messages = [['role' => 'system', 'content' => $this->systemPrompt($userRole)]];
        foreach (array_slice($history, -8) as $item) {
            $messages[] = [
                'role' => $item->getSender() === 'user' ? 'user' : 'assistant',
                'content' => $item->getMessage(),
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $res = $this->httpJson(
            'POST',
            $cfg['openai_url'],
            [
                'Authorization: Bearer ' . $cfg['openai_key'],
                'Content-Type: application/json',
            ],
            [
                'model' => $cfg['openai_model'],
                'messages' => $messages,
                'temperature' => 0.4,
                'max_tokens' => 650,
            ]
        );
        $text = $res['choices'][0]['message']['content'] ?? '';
        if (!is_string($text) || trim($text) === '') {
            throw new RuntimeException('Empty AI API response.');
        }
        return trim($text);
    }

    private function fetchMedlinePlusSummary(string $query, string $endpoint): ?array
    {
        $term = trim((string) preg_replace('/[^\p{L}\p{N}\s\-]/u', ' ', $query));
        if ($term === '' || !function_exists('curl_init')) {
            return null;
        }
        $url = $endpoint . '?db=healthTopics&term=' . rawurlencode($term) . '&retmax=1';

        try {
            $raw = $this->httpRaw('GET', $url, ['Accept: application/xml']);
            if ($raw === '' || !function_exists('simplexml_load_string')) {
                return null;
            }
            $prev = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($raw);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            if ($xml === false || empty($xml->list->document[0])) {
                return null;
            }
            $doc = $xml->list->document[0];
            $title = '';
            $summary = '';
            foreach ($doc->content as $content) {
                $name = (string) ($content['name'] ?? '');
                $val = trim(html_entity_decode(strip_tags((string) $content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($name === 'title' && $title === '') {
                    $title = $val;
                } elseif ($name === 'FullSummary' && $summary === '') {
                    $summary = $val;
                }
            }
            if ($summary === '') {
                return null;
            }
            $summary = preg_replace('/\s+/u', ' ', $summary) ?? $summary;
            if (mb_strlen($summary) > 650) {
                $summary = mb_substr($summary, 0, 647) . '…';
            }
            return [
                'title' => $title !== '' ? $title : $term,
                'summary' => $summary,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function httpJson(string $method, string $url, array $headers = [], ?array $body = null): array
    {
        $raw = $this->httpRaw($method, $url, $headers, $body !== null ? json_encode($body, JSON_THROW_ON_ERROR) : null);
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from AI API.');
        }
        return $decoded;
    }

    private function httpRaw(string $method, string $url, array $headers = [], ?string $body = null): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is required.');
        }
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Could not initialize cURL.');
        }
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $body ?? '';
        }
        $caBundle = 'C:/xampp/apache/bin/curl-ca-bundle.crt';
        if ((string) ini_get('curl.cainfo') === '' && is_file($caBundle)) {
            $opts[CURLOPT_CAINFO] = $caBundle;
        }
        curl_setopt_array($curl, $opts);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $err = curl_error($curl);
        curl_close($curl);

        if (!is_string($response) || $status < 200 || $status >= 300) {
            throw new RuntimeException('HTTP ' . $status . ': ' . ($err ?: (string) $response));
        }
        return $response;
    }

    private function baseConfig(): array
    {
        $file = ROOT . '/app/config/HealthAi.php';
        return is_file($file) ? (require $file) : [];
    }

    private function effectiveConfig(): array
    {
        $cfg = $this->baseConfig();
        $session = $_SESSION['health_ai_cfg'] ?? [];
        if (!is_array($session)) {
            return $cfg;
        }

        if (!empty($session['provider'])) {
            $cfg['provider'] = (string) $session['provider'];
        }
        $provider = $cfg['provider'];
        $key = trim((string) ($session['api_key'] ?? ''));
        $model = trim((string) ($session['model'] ?? ''));
        $url = trim((string) ($session['api_url'] ?? ''));

        if ($provider === 'pollinations') {
            if ($model !== '') $cfg['pollinations_model'] = $model;
            if ($url !== '') $cfg['pollinations_url'] = $url;
        } elseif ($provider === 'gemini') {
            if ($key !== '') $cfg['gemini_api_key'] = $key;
            if ($model !== '') $cfg['gemini_model'] = $model;
        } elseif ($provider === 'huggingface') {
            if ($key !== '') $cfg['hf_token'] = $key;
            if ($model !== '') $cfg['hf_model'] = $model;
        } elseif ($provider === 'openai') {
            if ($key !== '') $cfg['openai_key'] = $key;
            if ($model !== '') $cfg['openai_model'] = $model;
            if ($url !== '') $cfg['openai_url'] = $url;
        }

        return $cfg;
    }

    private function activeProvider(array $cfg): string
    {
        $p = (string) ($cfg['provider'] ?? 'pollinations');
        if ($p === 'auto') {
            if (!empty($cfg['gemini_api_key'])) return 'gemini';
            if (!empty($cfg['hf_token'])) return 'huggingface';
            if (!empty($cfg['openai_key'])) return 'openai';
            return 'pollinations';
        }
        return $p;
    }

    private function hasKeyFor(string $provider, array $cfg): bool
    {
        return match ($provider) {
            'gemini' => !empty($cfg['gemini_api_key']),
            'huggingface' => !empty($cfg['hf_token']),
            'openai' => !empty($cfg['openai_key']),
            default => true,
        };
    }

    private function activeModelLabel(array $cfg): string
    {
        return match ($this->activeProvider($cfg)) {
            'gemini' => 'Gemini · ' . ($cfg['gemini_model'] ?: 'gemini-2.5-flash'),
            'huggingface' => 'MedGemma · ' . ($cfg['hf_model'] ?: 'google/medgemma-4b-it'),
            'openai' => 'Health IA · ' . ($cfg['openai_model'] ?: 'gpt-4o-mini'),
            default => 'Pollinations Health IA (' . ($cfg['pollinations_model'] ?: 'openai-fast') . ')',
        };
    }

    /** @return HealthAiMessageModel[] */
    private function getHistoryModels(): array
    {
        $raw = $_SESSION['health_ai_history'] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $list = [];
        foreach ($raw as $item) {
            if (!is_array($item)) continue;
            $list[] = new HealthAiMessageModel(
                null,
                (string) ($item['sender'] ?? 'assistant'),
                (string) ($item['message'] ?? ''),
                (string) ($item['model'] ?? ''),
                (string) ($item['source'] ?? ''),
                (string) ($item['user_role'] ?? 'patient'),
                (string) ($item['time'] ?? '')
            );
        }
        return $list;
    }

    /** @param HealthAiMessageModel[] $models */
    private function saveHistoryModels(array $models): void
    {
        $trimmed = array_slice($models, -self::MAX_HISTORY);
        $_SESSION['health_ai_history'] = array_map([$this, 'modelToArray'], $trimmed);
    }

    private function serializedHistory(): array
    {
        return array_map([$this, 'modelToArray'], $this->getHistoryModels());
    }

    private function modelToArray(HealthAiMessageModel $m): array
    {
        return [
            'sender' => $m->getSender(),
            'message' => $m->getMessage(),
            'model' => $m->getModelName(),
            'source' => $m->getSource(),
            'user_role' => $m->getUserRole(),
            'time' => $m->getCreatedAt(),
        ];
    }

    private function requireApiAuth(): void
    {
        if (!MergedAuth::isAuthenticated()) {
            $this->json(['ok' => false, 'error' => 'Authentification requise.'], 401);
        }
        if (time() - (int) ($_SESSION['merged_last_activity'] ?? 0) > 3600) {
            $this->json(['ok' => false, 'error' => 'Session expirée. Reconnectez-vous.'], 401);
        }
        $_SESSION['merged_last_activity'] = time();
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
