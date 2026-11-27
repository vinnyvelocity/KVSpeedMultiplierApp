<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Services\OpenRouter;

class ProfileController
{
    public static function index(): void
    {
        $user = require_member();
        $uid = (int) $user['id'];

        $filter = (string) ($_GET['status'] ?? 'all');
        if (!array_key_exists($filter, profile_statuses())) {
            $filter = 'all';
        }

        $sql = "SELECT p.*,
                    (SELECT COUNT(*) FROM plan_runs r WHERE r.profile_id = p.id) AS run_count,
                    (SELECT MAX(r.created_at) FROM plan_runs r WHERE r.profile_id = p.id) AS last_run
                FROM profiles p
                WHERE p.user_id = ?";
        $params = [$uid];
        if ($filter !== 'all') {
            $sql .= ' AND p.status = ?';
            $params[] = $filter;
        }
        $sql .= " ORDER BY CASE p.status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 ELSE 2 END, p.updated_at DESC";

        $profiles = db()->all($sql, $params);

        $counts = ['all' => 0, 'active' => 0, 'paused' => 0, 'done' => 0];
        foreach (db()->all('SELECT status, COUNT(*) AS total FROM profiles WHERE user_id = ? GROUP BY status', [$uid]) as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
            $counts['all'] += (int) $row['total'];
        }

        view('profiles/index', [
            'title'    => 'Speed profiles',
            'active'   => 'profiles',
            'profiles' => $profiles,
            'counts'   => $counts,
            'filter'   => $filter,
        ]);
    }

    public static function create(): void
    {
        require_member();

        $templates = self::templates();
        $key = (string) ($_GET['template'] ?? '');
        $draft = $templates[$key]['draft'] ?? self::blankProfile();
        unset($draft['id']);

        view('profiles/form', [
            'title'     => 'New speed profile',
            'active'    => 'profiles',
            'profile'   => $draft,
            'isEdit'    => false,
            'errors'    => [],
            'templates' => $templates,
            'selectedTemplate' => $key,
        ]);
    }

    public static function store(): void
    {
        $user = require_member();
        [$data, $errors] = self::validated($_POST);

        if ($errors !== []) {
            view('profiles/form', [
                'title'     => 'New speed profile',
                'active'    => 'profiles',
                'profile'   => $data,
                'isEdit'    => false,
                'errors'    => $errors,
                'templates' => self::templates(),
                'selectedTemplate' => '',
            ]);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $data['user_id'] = (int) $user['id'];
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $id = db()->insert('profiles', $data);

        flash('success', 'Speed profile created. Run your first plan below.');
        redirect('profiles/show', ['id' => $id]);
    }

    public static function show(): void
    {
        $user = require_member();
        $profile = self::find((int) ($_GET['id'] ?? 0), (int) $user['id']);

        $presets = db()->all(
            'SELECT * FROM prompt_presets
             WHERE user_id IS NULL OR user_id = ?
             ORDER BY is_system DESC, sort_order ASC, label ASC',
            [(int) $user['id']]
        );

        foreach ($presets as $index => $preset) {
            $presets[$index]['rendered'] = OpenRouter::buildPrompt((string) $preset['template'], $profile);
        }

        $models = OpenRouter::sortModels(OpenRouter::cachedModels(), 'az');
        $modelError = OpenRouter::$error;

        $runs = db()->all(
            'SELECT * FROM plan_runs WHERE profile_id = ? AND user_id = ? ORDER BY created_at DESC LIMIT 25',
            [(int) $profile['id'], (int) $user['id']]
        );

        $stats = db()->one(
            'SELECT COUNT(*) AS runs,
                    COALESCE(SUM(prompt_tokens + completion_tokens), 0) AS tokens,
                    COALESCE(SUM(cost_usd), 0) AS spend,
                    MAX(created_at) AS last_run
             FROM plan_runs WHERE profile_id = ? AND user_id = ?',
            [(int) $profile['id'], (int) $user['id']]
        ) ?? ['runs' => 0, 'tokens' => 0, 'spend' => 0, 'last_run' => null];

        $signals = \App\Services\Feeds::relatedToProfile($profile, 5);
        $keywords = \App\Services\Feeds::keywords($profile);
        $keySource = ai_key_source($user);
        $defaultModel = $user['default_model'] ?: (string) config('openrouter.default_model', 'openrouter/auto');

        view('profiles/show', [
            'title'        => $profile['title'],
            'active'       => 'profiles',
            'user'         => $user,
            'profile'      => $profile,
            'presets'      => $presets,
            'models'       => $models,
            'modelError'   => $modelError,
            'runs'         => $runs,
            'runStats'     => $stats,
            'signals'      => $signals,
            'keywords'     => $keywords,
            'keySource'    => $keySource,
            'defaultModel' => $defaultModel,
            'quota'        => ai_quota($user),
            'highlightRun' => (int) ($_GET['run'] ?? 0),
        ]);
    }

    public static function edit(): void
    {
        $user = require_member();
        $profile = self::find((int) ($_GET['id'] ?? 0), (int) $user['id']);

        view('profiles/form', [
            'title'     => 'Edit profile',
            'active'    => 'profiles',
            'profile'   => $profile,
            'isEdit'    => true,
            'errors'    => [],
            'templates' => [],
            'selectedTemplate' => '',
        ]);
    }

    public static function update(): void
    {
        $user = require_member();
        $profile = self::find((int) ($_POST['id'] ?? 0), (int) $user['id']);
        [$data, $errors] = self::validated($_POST);

        if ($errors !== []) {
            $data['id'] = $profile['id'];
            view('profiles/form', [
                'title'     => 'Edit profile',
                'active'    => 'profiles',
                'profile'   => $data,
                'isEdit'    => true,
                'errors'    => $errors,
                'templates' => [],
                'selectedTemplate' => '',
            ]);
            return;
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        db()->update('profiles', $data, 'id = ? AND user_id = ?', [(int) $profile['id'], (int) $user['id']]);

        flash('success', 'Profile updated.');
        redirect('profiles/show', ['id' => $profile['id']]);
    }

    public static function destroy(): void
    {
        $user = require_member();
        $profile = self::find((int) ($_POST['id'] ?? 0), (int) $user['id']);

        db()->delete('plan_runs', 'profile_id = ? AND user_id = ?', [(int) $profile['id'], (int) $user['id']]);
        db()->delete('profiles', 'id = ? AND user_id = ?', [(int) $profile['id'], (int) $user['id']]);

        flash('success', '“' . $profile['title'] . '” and its plan history were deleted.');
        redirect('profiles');
    }

    public static function run(): void
    {
        $user = require_member();
        $profile = self::find((int) ($_GET['id'] ?? 0), (int) $user['id']);

        $quota = ai_quota($user);
        if ($quota['remaining'] <= 0) {
            flash('error', 'You have reached today’s AI request limit. It resets tomorrow.');
            redirect('profiles/show', ['id' => $profile['id']]);
        }

        $prompt = trim((string) ($_POST['prompt'] ?? ''));
        if ($prompt === '') {
            flash('error', 'Choose a preset or write a prompt before generating a plan.');
            redirect('profiles/show', ['id' => $profile['id']]);
        }
        if (mb_strlen($prompt) > 20000) {
            flash('error', 'That prompt is very long. Trim it below 20,000 characters.');
            redirect('profiles/show', ['id' => $profile['id']]);
        }

        $model = trim((string) ($_POST['model'] ?? ''));
        if ($model === '') {
            $model = (string) ($user['default_model'] ?: config('openrouter.default_model', 'openrouter/auto'));
        }
        $model = mb_substr($model, 0, 190);

        $presetId = (int) ($_POST['preset_id'] ?? 0);
        $presetLabel = trim((string) ($_POST['preset_label'] ?? ''));
        if ($presetLabel === '') {
            $presetLabel = $presetId > 0 ? 'Preset plan' : 'Custom plan';
        }
        $presetLabel = mb_substr($presetLabel, 0, 120);

        $key = OpenRouter::resolveKey($user);
        if ($key['source'] === 'none') {
            flash('error', 'Add an OpenRouter API key in Settings before generating a plan.');
            redirect('settings', ['tab' => 'ai']);
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit((int) config('ai.timeout', 90) + 30);
        }

        $result = OpenRouter::chat($key['key'], $model, $prompt);
        $modelInfo = OpenRouter::findModel($result['model']) ?? OpenRouter::findModel($model);
        $cost = OpenRouter::estimateCost($result['usage'], $modelInfo);

        $now = date('Y-m-d H:i:s');
        $runId = db()->insert('plan_runs', [
            'user_id'           => (int) $user['id'],
            'profile_id'        => (int) $profile['id'],
            'preset_id'         => $presetId > 0 ? $presetId : null,
            'preset_label'      => $presetLabel,
            'model'             => mb_substr($result['model'], 0, 190),
            'prompt'            => $prompt,
            'response'          => $result['ok'] ? $result['content'] : null,
            'prompt_tokens'     => $result['usage']['prompt_tokens'],
            'completion_tokens' => $result['usage']['completion_tokens'],
            'cost_usd'          => $cost,
            'status'            => $result['ok'] ? 'completed' : 'failed',
            'error'             => $result['ok'] ? null : mb_substr((string) $result['error'], 0, 1000),
            'created_at'        => $now,
        ]);

        $today = date('Y-m-d');
        $used = ($user['ai_calls_date'] === $today) ? (int) $user['ai_calls_count'] : 0;
        db()->update('users', [
            'ai_calls_date'  => $today,
            'ai_calls_count' => $used + 1,
            'updated_at'     => $now,
        ], 'id = ?', [(int) $user['id']]);
        Auth::refresh();

        if ($result['ok']) {
            flash('success', 'Speed plan ready. Scroll down to read it.');
        } else {
            flash('error', 'The AI request failed: ' . $result['error']);
        }

        redirect('profiles/show', ['id' => $profile['id'], 'run' => $runId]);
    }

    public static function downloadRun(): void
    {
        $user = require_login();
        $run = db()->one(
            'SELECT r.*, p.title AS profile_title
             FROM plan_runs r
             JOIN profiles p ON p.id = r.profile_id
             WHERE r.id = ? AND r.user_id = ?',
            [(int) ($_GET['id'] ?? 0), (int) $user['id']]
        );

        if (!$run) {
            abort(404, 'That plan could not be found.');
        }

        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) ($run['preset_label'] ?: 'speed-plan'))) ?? 'speed-plan';
        $slug = trim($slug, '-') ?: 'speed-plan';
        $filename = $slug . '-' . date('Y-m-d', strtotime((string) $run['created_at'])) . '.md';

        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo '# ' . ($run['preset_label'] ?: 'Speed plan') . ' — ' . $run['profile_title'] . "\n\n";
        echo '_Model: ' . $run['model'] . ' · Generated ' . $run['created_at'] . "_\n\n";
        echo $run['status'] === 'completed' ? (string) $run['response'] : 'The request failed: ' . (string) $run['error'];
        exit;
    }

    public static function deleteRun(): void
    {
        $user = require_login();
        $run = db()->one('SELECT * FROM plan_runs WHERE id = ? AND user_id = ?', [
            (int) ($_POST['id'] ?? 0),
            (int) $user['id'],
        ]);

        if (!$run) {
            abort(404, 'That plan could not be found.');
        }

        db()->delete('plan_runs', 'id = ? AND user_id = ?', [(int) $run['id'], (int) $user['id']]);
        flash('success', 'Plan deleted.');
        redirect('profiles/show', ['id' => $run['profile_id']]);
    }

    private static function find(int $id, int $userId): array
    {
        $profile = db()->one('SELECT * FROM profiles WHERE id = ? AND user_id = ?', [$id, $userId]);
        if (!$profile) {
            abort(404, 'That speed profile could not be found.');
        }
        return $profile;
    }

    private static function blankProfile(): array
    {
        return [
            'id'            => null,
            'title'         => '',
            'category'      => 'project',
            'status'        => 'active',
            'goal'          => '',
            'current_state' => '',
            'tags'          => '',
            'deadline'      => '',
        ];
    }

    private static function templates(): array
    {
        return [
            'consulting' => [
                'label' => 'Productized consulting',
                'draft' => [
                    'title'         => 'Productized consulting offer',
                    'category'      => 'business',
                    'status'        => 'active',
                    'goal'          => 'Double delivery capacity without adding working hours.',
                    'current_state' => 'Solo consultant. Every project is custom scoped. About 20 hours a week goes to delivery, plus admin.',
                    'tags'          => 'consulting, productized service, delivery, proposals',
                    'deadline'      => '',
                ],
            ],
            'skill' => [
                'label' => 'Learn a skill faster',
                'draft' => [
                    'title'         => 'AI-assisted building fluency',
                    'category'      => 'skill',
                    'status'        => 'active',
                    'goal'          => 'Ship small projects three times faster with fewer dead ends.',
                    'current_state' => 'Comfortable with the basics. Slow at debugging, environment setup and deciding what to build.',
                    'tags'          => 'coding, ai tools, debugging, workflow',
                    'deadline'      => '',
                ],
            ],
            'content' => [
                'label' => 'Content engine',
                'draft' => [
                    'title'         => 'Content engine',
                    'category'      => 'content',
                    'status'        => 'active',
                    'goal'          => 'Publish four times more without writing four times more.',
                    'current_state' => 'Posting ad hoc. No repurposing system, no batching, no repeatable formats.',
                    'tags'          => 'content, repurposing, distribution, video',
                    'deadline'      => '',
                ],
            ],
        ];
    }

    /**
     * @return array{0: array, 1: string[]}
     */
    private static function validated(array $input): array
    {
        $data = [
            'title'         => trim((string) ($input['title'] ?? '')),
            'category'      => (string) ($input['category'] ?? 'project'),
            'status'        => (string) ($input['status'] ?? 'active'),
            'goal'          => trim((string) ($input['goal'] ?? '')),
            'current_state' => trim((string) ($input['current_state'] ?? '')),
            'tags'          => trim((string) ($input['tags'] ?? '')),
            'deadline'      => trim((string) ($input['deadline'] ?? '')),
        ];

        $errors = [];

        if ($data['title'] === '') {
            $errors[] = 'Give your speed profile a name.';
        } elseif (mb_strlen($data['title']) > 190) {
            $errors[] = 'Keep the profile name under 190 characters.';
        }

        if (!array_key_exists($data['category'], profile_categories())) {
            $data['category'] = 'project';
        }
        if (!array_key_exists($data['status'], profile_statuses())) {
            $data['status'] = 'active';
        }

        foreach (['goal' => 4000, 'current_state' => 4000] as $field => $max) {
            if (mb_strlen($data[$field]) > $max) {
                $errors[] = 'The ' . str_replace('_', ' ', $field) . ' field is too long (max ' . $max . ' characters).';
            }
        }

        if ($data['deadline'] !== '') {
            $date = \DateTime::createFromFormat('Y-m-d', $data['deadline']);
            if (!$date || $date->format('Y-m-d') !== $data['deadline']) {
                $errors[] = 'Use a valid target date (YYYY-MM-DD) or leave it blank.';
            }
        }

        if ($data['tags'] !== '') {
            $tags = [];
            foreach (explode(',', $data['tags']) as $tag) {
                $tag = trim(preg_replace('/\s+/', ' ', $tag) ?? '');
                if ($tag !== '' && !in_array($tag, $tags, true)) {
                    $tags[] = mb_substr($tag, 0, 30);
                }
            }
            $data['tags'] = implode(', ', array_slice($tags, 0, 8));
        }

        // MySQL DATE columns do not accept an empty string in strict mode.
        if ($data['deadline'] === '') {
            $data['deadline'] = null;
        }

        return [$data, $errors];
    }
}
