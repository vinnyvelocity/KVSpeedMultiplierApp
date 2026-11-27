<?php
declare(strict_types=1);

namespace App\Services;

use App\Crypto;

/**
 * OpenRouter client: model catalogue, chat completions and cost estimates.
 * Uses cURL only so it works on ordinary shared hosting.
 */
class OpenRouter
{
    public static ?string $error = null;
    private static array $cache = [];

    public static function models(bool $refresh = false): array
    {
        if (self::$cache !== [] && !$refresh) {
            return self::$cache;
        }

        $cacheFile = STORAGE_PATH . '/models-cache.json';
        $ttl = (int) config('ai.models_ttl', 21600);
        $cached = null;

        if (is_file($cacheFile)) {
            $json = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($json) && isset($json['models']) && is_array($json['models'])) {
                $cached = $json;
                if (!$refresh && (time() - (int) ($json['fetched_at'] ?? 0)) < $ttl) {
                    return self::$cache = $json['models'];
                }
            }
        }

        $response = self::http('GET', 'https://openrouter.ai/api/v1/models', [], null, 30);

        if ($response['code'] === 200) {
            $payload = json_decode($response['body'], true);
            $models = [];
            foreach (($payload['data'] ?? []) as $model) {
                if (is_array($model) && isset($model['id'])) {
                    $models[] = self::normalize($model);
                }
            }
            if ($models !== []) {
                self::$error = null;
                self::$cache = $models;
                if (is_dir(STORAGE_PATH) && is_writable(STORAGE_PATH)) {
                    @file_put_contents($cacheFile, json_encode([
                        'fetched_at' => time(),
                        'models'     => $models,
                    ], JSON_UNESCAPED_SLASHES));
                }
                return $models;
            }
            self::$error = 'OpenRouter returned an empty model list.';
        } else {
            self::$error = $response['error'] ?: ('OpenRouter returned HTTP ' . $response['code'] . '.');
        }

        if ($cached !== null) {
            self::$error = (self::$error ? self::$error . ' ' : '') . 'Showing cached models.';
            return self::$cache = $cached['models'];
        }

        return self::$cache = [];
    }

    public static function sortModels(array $models, string $sort): array
    {
        usort($models, static function (array $a, array $b) use ($sort): int {
            if ($sort === 'newest') {
                return ($b['created'] <=> $a['created']) ?: strcasecmp($a['name'], $b['name']);
            }
            if ($sort === 'free') {
                return ((int) $b['free'] <=> (int) $a['free']) ?: strcasecmp($a['name'], $b['name']);
            }
            return strcasecmp($a['name'], $b['name']);
        });
        return $models;
    }

    /**
     * Cached catalogue only — never blocks a page on a network call.
     */
    public static function cachedModels(): array
    {
        if (self::$cache !== []) {
            return self::$cache;
        }
        $cacheFile = STORAGE_PATH . '/models-cache.json';
        if (!is_file($cacheFile)) {
            return [];
        }
        $json = json_decode((string) @file_get_contents($cacheFile), true);
        if (!is_array($json) || !isset($json['models']) || !is_array($json['models'])) {
            return [];
        }
        return self::$cache = $json['models'];
    }

    public static function findModel(string $id): ?array
    {
        foreach (self::cachedModels() as $model) {
            if ($model['id'] === $id) {
                return $model;
            }
        }
        return null;
    }

    /**
     * Render a preset template with the profile fields. Unknown placeholders
     * are left intact; if the template uses no context placeholder, the full
     * profile brief is appended automatically.
     */
    public static function buildPrompt(string $template, array $profile): string
    {
        $context = self::profileContext($profile);
        $categories = \profile_categories();
        $statuses = \profile_statuses();

        $map = [
            '{profile}'  => $context,
            '{title}'    => (string) ($profile['title'] ?? ''),
            '{goal}'     => (string) (($profile['goal'] ?? '') !== '' ? $profile['goal'] : 'Not specified'),
            '{current}'  => (string) (($profile['current_state'] ?? '') !== '' ? $profile['current_state'] : 'Not specified'),
            '{category}' => $categories[$profile['category'] ?? ''] ?? (string) ($profile['category'] ?? ''),
            '{status}'   => $statuses[$profile['status'] ?? ''] ?? (string) ($profile['status'] ?? ''),
            '{tags}'     => (string) (($profile['tags'] ?? '') !== '' ? $profile['tags'] : 'None'),
            '{deadline}' => !empty($profile['deadline']) ? \fmt_date((string) $profile['deadline']) : 'No fixed deadline',
            '{date}'     => date('F j, Y'),
        ];

        $rendered = strtr($template, $map);
        $rendered = str_replace(['{CurrentSpeedProfile}', '(CurrentSpeedProfile}'], $context, $rendered);

        if (!preg_match('/\{(profile|title|goal|current|category|status|tags|deadline|date)\}|CurrentSpeedProfile/i', $template)) {
            $rendered = rtrim($rendered) . "\n\n" . $context;
        }

        return trim($rendered);
    }

    public static function profileContext(array $profile): string
    {
        $categories = \profile_categories();
        $statuses = \profile_statuses();

        $lines = [
            'SPEED PROFILE',
            'Title: ' . (string) ($profile['title'] ?? ''),
            'Category: ' . ($categories[$profile['category'] ?? ''] ?? (string) ($profile['category'] ?? '')),
            'Status: ' . ($statuses[$profile['status'] ?? ''] ?? (string) ($profile['status'] ?? '')),
            'Goal: ' . (string) (($profile['goal'] ?? '') !== '' ? $profile['goal'] : 'Not specified'),
            'Current state: ' . (string) (($profile['current_state'] ?? '') !== '' ? $profile['current_state'] : 'Not specified'),
            'Tags: ' . (string) (($profile['tags'] ?? '') !== '' ? $profile['tags'] : 'None'),
            'Target date: ' . (!empty($profile['deadline']) ? \fmt_date((string) $profile['deadline']) : 'No fixed deadline'),
        ];

        return implode("\n", $lines);
    }

    /**
     * @return array{key: string, source: string}
     */
    public static function resolveKey(?array $user): array
    {
        if ($user && !empty($user['api_key_enc'])) {
            $key = Crypto::decrypt($user['api_key_enc']);
            if ($key !== null && trim($key) !== '') {
                return ['key' => $key, 'source' => 'user'];
            }
        }

        $siteKey = trim((string) config('openrouter.api_key', ''));
        if ($siteKey !== '') {
            return ['key' => $siteKey, 'source' => 'site'];
        }

        return ['key' => '', 'source' => 'none'];
    }

    /**
     * @return array{ok: bool, content: string, model: string, usage: array, error: ?string}
     */
    public static function chat(string $apiKey, string $model, string $prompt, array $options = []): array
    {
        $model = trim($model) !== '' ? trim($model) : (string) config('openrouter.default_model', 'openrouter/auto');
        $system = $options['system'] ?? self::systemPrompt();

        $body = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => (float) ($options['temperature'] ?? config('ai.temperature', 0.4)),
            'max_tokens' => (int) ($options['max_tokens'] ?? config('ai.max_tokens', 1800)),
        ], JSON_UNESCAPED_SLASHES);

        $headers = [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
            'HTTP-Referer: ' . self::referer(),
            'X-Title: ' . (string) config('openrouter.site_title', config('app_name', 'KVSpeed Multiplier')),
        ];

        $response = self::http(
            'POST',
            'https://openrouter.ai/api/v1/chat/completions',
            $headers,
            $body,
            (int) config('ai.timeout', 90)
        );

        $payload = json_decode($response['body'], true);

        if ($response['code'] >= 200 && $response['code'] < 300 && is_array($payload)) {
            $content = $payload['choices'][0]['message']['content'] ?? '';
            if (is_array($content)) {
                $parts = [];
                foreach ($content as $part) {
                    if (is_array($part) && isset($part['text'])) {
                        $parts[] = (string) $part['text'];
                    }
                }
                $content = implode("\n", $parts);
            }
            $content = trim((string) $content);
            $usage = $payload['usage'] ?? [];

            if ($content !== '') {
                return [
                    'ok'      => true,
                    'content' => $content,
                    'model'   => (string) ($payload['model'] ?? $model),
                    'usage'   => [
                        'prompt_tokens'     => (int) ($usage['prompt_tokens'] ?? 0),
                        'completion_tokens' => (int) ($usage['completion_tokens'] ?? 0),
                        'total_tokens'      => (int) ($usage['total_tokens'] ?? 0),
                    ],
                    'error'   => null,
                ];
            }

            $error = 'The model returned an empty response. Try another model.';
        } else {
            $error = is_array($payload) ? (string) ($payload['error']['message'] ?? '') : '';
            if ($error === '') {
                $error = $response['error'] ?: ('OpenRouter returned HTTP ' . $response['code'] . '.');
            }
            if ($response['code'] === 401) {
                $error = 'OpenRouter rejected the API key. Check the key in Settings.';
            } elseif ($response['code'] === 402) {
                $error = 'OpenRouter says this account is out of credits. Add credits or pick a free model.';
            } elseif ($response['code'] === 429) {
                $error = 'OpenRouter is rate-limiting this key. Wait a moment and try again.';
            }
        }

        return [
            'ok'      => false,
            'content' => '',
            'model'   => $model,
            'usage'   => ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0],
            'error'   => $error,
        ];
    }

    public static function estimateCost(array $usage, ?array $model): float
    {
        if ($model === null) {
            return 0.0;
        }
        $promptTokens = (int) ($usage['prompt_tokens'] ?? 0);
        $completionTokens = (int) ($usage['completion_tokens'] ?? 0);
        $cost = ($promptTokens * (float) ($model['prompt'] ?? 0))
            + ($completionTokens * (float) ($model['completion'] ?? 0));
        return round(max(0.0, $cost), 8);
    }

    public static function testKey(string $apiKey, string $model): array
    {
        return self::chat(
            $apiKey,
            $model,
            'Reply with exactly: connected',
            ['system' => 'You are a connectivity test. Reply with the single word requested.', 'max_tokens' => 12]
        );
    }

    public static function systemPrompt(): string
    {
        return 'You are KVSpeed, a pragmatic speed-and-leverage strategist. Your job is to help the user get dramatically more output from the same or less input.

Rules:
- Be specific to the supplied speed profile. Never answer with generic advice.
- Lead with the highest-leverage move.
- Use short headed sections, numbered actions, and concrete first steps.
- Where useful, include expected impact, rough effort (S, M or L), and how to measure progress.
- Prefer systems, automation, delegation, templates and elimination over "work harder".
- Be honest about tradeoffs and constraints. Keep it under 700 words unless detail is essential.
- Finish with a "Start here" line naming the single action to take next.';
    }

    private static function normalize(array $model): array
    {
        // Unknown pricing (-1) is not free; only an explicit 0 / 0 is free.
        $prompt = isset($model['pricing']['prompt']) ? (float) $model['pricing']['prompt'] : -1.0;
        $completion = isset($model['pricing']['completion']) ? (float) $model['pricing']['completion'] : -1.0;
        $id = (string) $model['id'];
        $provider = str_contains($id, '/') ? explode('/', $id)[0] : $id;

        return [
            'id'          => $id,
            'name'        => (string) ($model['name'] ?? $id),
            'provider'    => $provider,
            'description' => trim((string) ($model['description'] ?? '')),
            'created'     => (int) ($model['created'] ?? 0),
            'context'     => (int) ($model['context_length'] ?? 0),
            'prompt'      => $prompt,
            'completion'  => $completion,
            'variable'    => $prompt < 0 || $completion < 0,
            'free'        => $prompt == 0.0 && $completion == 0.0,
        ];
    }

    private static function referer(): string
    {
        $referer = trim((string) config('openrouter.http_referer', ''));
        if ($referer === '') {
            $referer = trim((string) config('app_url', ''));
        }
        if ($referer === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $referer = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        return $referer;
    }

    /**
     * @return array{code: int, body: string, error: ?string}
     */
    private static function http(string $method, string $url, array $headers, ?string $body, int $timeout): array
    {
        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => max(5, $timeout),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => 'KVSpeedMultiplier/1.0',
            CURLOPT_ENCODING       => '',
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $body ?? '';
        }
        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            return ['code' => 0, 'body' => '', 'error' => $error ?: 'Network request failed.'];
        }

        return ['code' => $code, 'body' => (string) $responseBody, 'error' => $error ?: null];
    }
}
