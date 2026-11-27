<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Feeds;

class DashboardController
{
    public static function index(): void
    {
        $user = require_member();
        $uid = (int) $user['id'];

        $profiles = db()->all(
            "SELECT p.*,
                (SELECT COUNT(*) FROM plan_runs r WHERE r.profile_id = p.id) AS run_count,
                (SELECT MAX(r.created_at) FROM plan_runs r WHERE r.profile_id = p.id) AS last_run
             FROM profiles p
             WHERE p.user_id = ?
             ORDER BY CASE p.status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 ELSE 2 END, p.updated_at DESC",
            [$uid]
        );

        $activeProfiles = array_values(array_filter($profiles, static fn (array $p): bool => $p['status'] === 'active'));

        $signals = [];
        foreach (array_slice($activeProfiles, 0, 4) as $profile) {
            foreach (Feeds::relatedToProfile($profile, 3) as $item) {
                $id = (int) $item['id'];
                if (!isset($signals[$id])) {
                    $item['profile_title'] = $profile['title'];
                    $signals[$id] = $item;
                }
            }
        }

        if ($signals === []) {
            $signals = Feeds::latest(5);
        } else {
            usort($signals, static fn (array $a, array $b): int => strcmp((string) $b['published_at'], (string) $a['published_at']));
            $signals = array_slice($signals, 0, 5);
        }

        $recentRuns = db()->all(
            'SELECT r.*, p.title AS profile_title
             FROM plan_runs r
             JOIN profiles p ON p.id = r.profile_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC
             LIMIT 5',
            [$uid]
        );

        $hour = (int) date('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        $stats = [
            'profiles'   => count($profiles),
            'active'     => count($activeProfiles),
            'runs'       => (int) db()->value('SELECT COUNT(*) FROM plan_runs WHERE user_id = ?', [$uid]),
            'spend'      => (float) db()->value('SELECT COALESCE(SUM(cost_usd), 0) FROM plan_runs WHERE user_id = ?', [$uid]),
            'news_week'  => (int) db()->value('SELECT COUNT(*) FROM feed_items WHERE published_at >= ?', [date('Y-m-d H:i:s', strtotime('-7 days'))]),
            'quota'      => ai_quota($user),
        ];

        view('dashboard', [
            'title'       => 'Dashboard',
            'active'      => 'dashboard',
            'user'        => $user,
            'greeting'    => $greeting,
            'profiles'    => $profiles,
            'signals'     => $signals,
            'recentRuns'  => $recentRuns,
            'stats'       => $stats,
            'keySource'   => ai_key_source($user),
        ]);
    }
}
