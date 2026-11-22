<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/revoke-admin.php user@example.com\n");
    exit(1);
}
$user = one('SELECT id FROM users WHERE email=?', [$email]);
if (!$user) {
    fwrite(STDERR, "User not found.\n");
    exit(1);
}
query('UPDATE users SET is_system_admin=0 WHERE id=?', [$user['id']]);
audit((int)$user['id'], 'admin.revoked', 'user', (int)$user['id'], 'Revoked via local CLI');
fwrite(STDOUT, "Admin role revoked.\n");
