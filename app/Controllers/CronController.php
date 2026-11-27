<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Feeds;

class CronController
{
    public static function run(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $expected = trim((string) config('cron.token', ''));
        $provided = $_GET['token'] ?? '';

        if ($expected === '' || !is_string($provided) || !hash_equals($expected, $provided)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid or missing cron token.']);
            exit;
        }

        $force = isset($_GET['force']) && $_GET['force'] === '1';
        $result = Feeds::fetchAll($force);

        echo json_encode([
            'ok'      => true,
            'checked' => $result['checked'],
            'sources' => $result['sources'],
            'added'   => $result['added'],
            'errors'  => $result['errors'],
            'skipped' => $result['skipped'],
        ]);
        exit;
    }
}
