<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script is for cron. For the web cron endpoint use index.php?r=cron&token=...\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$result = \App\Services\Feeds::fetchAll(false);

if ($result['skipped']) {
    echo "No feeds were due yet ({$result['checked']} sources checked, interval "
        . (int) config('feeds.interval_minutes', 60) . " minutes).\n";
    exit(0);
}

echo "Checked {$result['sources']} of {$result['checked']} sources — {$result['added']} new items.\n";

if ($result['errors'] !== []) {
    foreach ($result['errors'] as $error) {
        echo "  ! {$error}\n";
    }
}

exit(0);
