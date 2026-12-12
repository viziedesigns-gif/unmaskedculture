<?php
/**
 * Logout Handler
 * Kinto App
 */

require_once __DIR__ . '/../includes/auth.php';

$userId = (int) getCurrentUserId();
$device = $_COOKIE['kinto_push_device'] ?? '';
if ($userId && is_string($device) && preg_match('/^[a-f0-9]{64}$/D', $device)) {
    require_once __DIR__ . '/../includes/push_service.php';
    try {
        if (pushTablesReady()) {
            dbQuery('DELETE FROM push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$userId, $device]);
        }
    } catch (PDOException $e) {
        error_log('Could not revoke this browser push subscription during sign-out.');
    }
}
setcookie('kinto_push_device', '', [
    'expires' => time() - 3600,
    'path' => '/challenge',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);

logoutUser();
redirect('/challenge/app/?status=logged-out');
