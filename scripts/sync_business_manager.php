<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/bm_sync.php';

try {
    $stats = bm_sync_run();
    echo json_encode(['ok' => true, 'stats' => $stats], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Business Manager sync failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
