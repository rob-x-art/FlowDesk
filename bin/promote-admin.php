<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/promote-admin.php registered@example.com\n");
    exit(1);
}
try {
    $user = one('SELECT id,name FROM users WHERE email=?', [$email]);
    if (!$user) {
        fwrite(STDERR, "Register this user through the website first.\n");
        exit(1);
    }
    query('UPDATE users SET is_system_admin=1 WHERE id=?', [$user['id']]);
    audit((int)$user['id'], 'admin.granted', 'user', (int)$user['id'], 'Granted via local CLI');
    fwrite(STDOUT, "System admin role enabled for {$user['name']} ({$email}).\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Database configuration or connection failed.\n");
    exit(1);
}
