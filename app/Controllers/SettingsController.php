<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Crypto;
use App\Services\Feeds;
use App\Services\OpenRouter;

class SettingsController
{
    public static function index(): void
    {
        $user = require_member();
        $tab = (string) ($_GET['tab'] ?? 'ai');
        if (!in_array($tab, ['ai', 'presets', 'news', 'account'], true)) {
            $tab = 'ai';
        }
        if ($tab === 'news' && !is_admin()) {
            flash('info', 'News source management is limited to the workspace administrator.');
            redirect('settings', ['tab' => 'ai']);
        }

        $data = [
            'title'  => 'Settings',
            'active' => 'settings',
            'tab'    => $tab,
            'user'   => $user,
        ];

        if ($tab === 'ai') {
            $models = OpenRouter::sortModels(OpenRouter::models(), 'az');
            $modelsError = OpenRouter::$error;
            $keySource = ai_key_source($user);

            $maskedKey = '';
            if ($keySource === 'user' && !empty($user['api_key_enc'])) {
                $plain = Crypto::decrypt($user['api_key_enc']);
                if ($plain !== null) {
                    $maskedKey = mb_substr($plain, 0, 10) . '…' . mb_substr($plain, -4);
                }
            }

            $data += [
                'models'      => $models,
                'modelsError' => $modelsError,
                'keySource'   => $keySource,
                'maskedKey'   => $maskedKey,
                'defaultModel' => $user['default_model'] ?: (string) config('openrouter.default_model', 'openrouter/auto'),
                'quota'       => ai_quota($user),
                'todaySpend'  => (float) db()->value(
                    'SELECT COALESCE(SUM(cost_usd), 0) FROM plan_runs WHERE user_id = ? AND created_at >= ?',
                    [(int) $user['id'], date('Y-m-d 00:00:00')]
                ),
            ];
        }

        if ($tab === 'presets') {
            $data += [
                'systemPresets' => db()->all('SELECT * FROM prompt_presets WHERE user_id IS NULL ORDER BY sort_order ASC, id ASC'),
                'userPresets'   => db()->all('SELECT * FROM prompt_presets WHERE user_id = ? ORDER BY label ASC', [(int) $user['id']]),
            ];
        }

        if ($tab === 'news') {
            $token = trim((string) config('cron.token', ''));
            $data += [
                'sources'      => db()->all(
                    'SELECT fs.*, (SELECT COUNT(*) FROM feed_items fi WHERE fi.source_id = fs.id) AS item_count
                     FROM feed_sources fs
                     ORDER BY fs.category ASC, fs.name ASC'
                ),
                'totalItems'   => (int) db()->value('SELECT COUNT(*) FROM feed_items'),
                'lastFetched'  => db()->value('SELECT MAX(last_fetched_at) FROM feed_sources'),
                'cronConfigured' => $token !== '',
                'cronUrl'      => $token !== '' ? absolute_url('cron', ['token' => $token]) : '',
                'cliPath'      => ROOT_PATH . '/cron/fetch_feeds.php',
                'interval'     => (int) config('feeds.interval_minutes', 60),
            ];
        }

        view('settings/index', $data);
    }

    public static function saveAi(): void
    {
        $user = require_member();
        $fields = [];

        if (isset($_POST['clear_key'])) {
            $fields['api_key_enc'] = null;
        } else {
            $key = trim((string) ($_POST['api_key'] ?? ''));
            if ($key !== '') {
                if (mb_strlen($key) < 20) {
                    flash('error', 'That API key looks too short. Paste the full key from OpenRouter.');
                    redirect('settings', ['tab' => 'ai']);
                }
                try {
                    $fields['api_key_enc'] = Crypto::encrypt($key);
                } catch (\Throwable $error) {
                    flash('error', $error->getMessage());
                    redirect('settings', ['tab' => 'ai']);
                }
            }
        }

        $model = trim((string) ($_POST['default_model'] ?? ''));
        if ($model !== '') {
            $fields['default_model'] = mb_substr($model, 0, 190);
        }

        if ($fields === []) {
            flash('info', 'Nothing changed.');
            redirect('settings', ['tab' => 'ai']);
        }

        Auth::update($fields);
        flash('success', 'AI settings saved.');
        redirect('settings', ['tab' => 'ai']);
    }

    public static function testAi(): void
    {
        $user = require_member();
        $key = OpenRouter::resolveKey($user);

        if ($key['source'] === 'none') {
            flash('error', 'Add an OpenRouter API key first.');
            redirect('settings', ['tab' => 'ai']);
        }

        $model = (string) ($user['default_model'] ?: config('openrouter.default_model', 'openrouter/auto'));
        $result = OpenRouter::testKey($key['key'], $model);

        if ($result['ok']) {
            flash('success', 'Connection works. ' . $result['model'] . ' replied: “' . \str_limit($result['content'], 80) . '”');
        } else {
            flash('error', 'Connection failed: ' . $result['error']);
        }

        redirect('settings', ['tab' => 'ai']);
    }

    public static function refreshModels(): void
    {
        require_member();
        $models = OpenRouter::models(true);

        if ($models === []) {
            flash('error', 'Could not load models from OpenRouter. ' . (OpenRouter::$error ?: 'Check the server’s internet access.'));
        } else {
            flash('success', 'Model catalogue refreshed: ' . count($models) . ' models.');
        }

        redirect('settings', ['tab' => 'ai']);
    }

    public static function setDefaultModel(): void
    {
        require_member();
        $model = trim((string) ($_POST['model'] ?? ''));

        if ($model === '') {
            flash('error', 'Choose a model first.');
            redirect('settings', ['tab' => 'ai']);
        }

        Auth::update(['default_model' => mb_substr($model, 0, 190)]);
        flash('success', 'Default model set to ' . $model . '.');
        redirect('settings', ['tab' => 'ai']);
    }

    public static function createPreset(): void
    {
        $user = require_member();
        $label = trim((string) ($_POST['label'] ?? ''));
        $template = trim((string) ($_POST['template'] ?? ''));

        if ($label === '' || $template === '') {
            flash('error', 'Give the preset a label and a prompt template.');
            redirect('settings', ['tab' => 'presets']);
        }

        db()->insert('prompt_presets', [
            'user_id'    => (int) $user['id'],
            'label'      => mb_substr($label, 0, 120),
            'template'   => mb_substr($template, 0, 6000),
            'is_system'  => 0,
            'sort_order' => 100,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        flash('success', 'Prompt preset saved. It now appears as a button on every speed profile.');
        redirect('settings', ['tab' => 'presets']);
    }

    public static function updatePreset(): void
    {
        $user = require_member();
        $id = (int) ($_POST['id'] ?? 0);
        $preset = db()->one('SELECT * FROM prompt_presets WHERE id = ? AND user_id = ?', [$id, (int) $user['id']]);

        if (!$preset) {
            abort(404, 'That preset could not be found.');
        }

        if (($_POST['action'] ?? 'save') === 'delete') {
            db()->delete('prompt_presets', 'id = ? AND user_id = ?', [$id, (int) $user['id']]);
            flash('success', 'Preset deleted.');
            redirect('settings', ['tab' => 'presets']);
        }

        $label = trim((string) ($_POST['label'] ?? ''));
        $template = trim((string) ($_POST['template'] ?? ''));

        if ($label === '' || $template === '') {
            flash('error', 'A preset needs both a label and a template.');
            redirect('settings', ['tab' => 'presets']);
        }

        db()->update('prompt_presets', [
            'label'    => mb_substr($label, 0, 120),
            'template' => mb_substr($template, 0, 6000),
        ], 'id = ? AND user_id = ?', [$id, (int) $user['id']]);

        flash('success', 'Preset updated.');
        redirect('settings', ['tab' => 'presets']);
    }

    public static function duplicatePreset(): void
    {
        $user = require_member();
        $preset = db()->one('SELECT * FROM prompt_presets WHERE id = ? AND user_id IS NULL', [(int) ($_POST['id'] ?? 0)]);

        if (!$preset) {
            abort(404, 'That system preset could not be found.');
        }

        db()->insert('prompt_presets', [
            'user_id'    => (int) $user['id'],
            'label'      => mb_substr($preset['label'] . ' (copy)', 0, 120),
            'template'   => $preset['template'],
            'is_system'  => 0,
            'sort_order' => 100,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        flash('success', 'Preset copied to your presets. Edit it to make it yours.');
        redirect('settings', ['tab' => 'presets']);
    }

    public static function createFeed(): void
    {
        require_admin();

        $name = trim((string) ($_POST['name'] ?? ''));
        $url = trim((string) ($_POST['url'] ?? ''));
        $category = (string) ($_POST['category'] ?? 'Automation');

        if ($name === '' || !filter_var($url, FILTER_VALIDATE_URL) || !in_array($category, feed_categories(), true)) {
            flash('error', 'Add a name, a valid http(s) feed URL, and a category.');
            redirect('settings', ['tab' => 'news']);
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || mb_strlen($url) > 400) {
            flash('error', 'Feed URLs must start with http:// or https:// and be under 400 characters.');
            redirect('settings', ['tab' => 'news']);
        }

        try {
            db()->insert('feed_sources', [
                'name'       => mb_substr($name, 0, 160),
                'url'        => $url,
                'category'   => $category,
                'enabled'    => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\PDOException) {
            flash('error', 'That feed URL is already in the list.');
            redirect('settings', ['tab' => 'news']);
        }

        flash('success', 'Feed source added. It will be read on the next refresh.');
        redirect('settings', ['tab' => 'news']);
    }

    public static function updateFeed(): void
    {
        require_admin();
        $id = (int) ($_POST['id'] ?? 0);
        $source = db()->one('SELECT * FROM feed_sources WHERE id = ?', [$id]);

        if (!$source) {
            abort(404, 'That feed source could not be found.');
        }

        if (($_POST['action'] ?? 'save') === 'delete') {
            db()->delete('feed_items', 'source_id = ?', [$id]);
            db()->delete('feed_sources', 'id = ?', [$id]);
            flash('success', 'Feed source and its stored items were deleted.');
            redirect('settings', ['tab' => 'news']);
        }

        $name = trim((string) ($_POST['name'] ?? $source['name']));
        $category = (string) ($_POST['category'] ?? $source['category']);
        if ($name === '' || !in_array($category, feed_categories(), true)) {
            flash('error', 'A feed needs a name and a valid category.');
            redirect('settings', ['tab' => 'news']);
        }

        db()->update('feed_sources', [
            'name'     => mb_substr($name, 0, 160),
            'category' => $category,
            'enabled'  => isset($_POST['enabled']) ? 1 : 0,
        ], 'id = ?', [$id]);

        flash('success', 'Feed source updated.');
        redirect('settings', ['tab' => 'news']);
    }

    public static function fetchFeeds(): void
    {
        require_admin();

        $result = Feeds::fetchAll(true);
        if ($result['skipped']) {
            flash('info', 'No enabled feeds to fetch.');
        } else {
            flash('success', 'Checked ' . $result['sources'] . ' sources — ' . $result['added'] . ' new items.');
            if ($result['errors'] !== []) {
                flash('info', $result['errors'][0] . (count($result['errors']) > 1 ? ' (+' . (count($result['errors']) - 1) . ' more)' : ''));
            }
        }

        redirect('settings', ['tab' => 'news']);
    }

    public static function updateAccount(): void
    {
        $user = require_member();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

        if (mb_strlen($name) < 2) {
            flash('error', 'Please enter your name.');
            redirect('settings', ['tab' => 'account']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'That email address does not look right.');
            redirect('settings', ['tab' => 'account']);
        }

        $existing = db()->one('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, (int) $user['id']]);
        if ($existing) {
            flash('error', 'That email is already used by another account.');
            redirect('settings', ['tab' => 'account']);
        }

        Auth::update(['name' => mb_substr($name, 0, 120), 'email' => $email]);
        flash('success', 'Account details updated.');
        redirect('settings', ['tab' => 'account']);
    }

    public static function updatePassword(): void
    {
        $user = require_member();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) $user['password_hash'])) {
            flash('error', 'Your current password is not correct.');
            redirect('settings', ['tab' => 'account']);
        }
        if (strlen($new) < 8) {
            flash('error', 'Use at least 8 characters for the new password.');
            redirect('settings', ['tab' => 'account']);
        }
        if ($new !== $confirm) {
            flash('error', 'The new passwords do not match.');
            redirect('settings', ['tab' => 'account']);
        }

        Auth::update(['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        flash('success', 'Password updated.');
        redirect('settings', ['tab' => 'account']);
    }
}
