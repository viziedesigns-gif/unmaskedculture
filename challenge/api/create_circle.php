<?php
/**
 * API: Create Inner Circle
 * Kinto App
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Not authenticated'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$name = trim($input['name'] ?? '');
$description = trim($input['description'] ?? '');

if (empty($name)) {
    jsonResponse(['success' => false, 'error' => 'Circle name is required']);
}

if (strlen($name) > 100) {
    jsonResponse(['success' => false, 'error' => 'Circle name must be 100 characters or less']);
}

$userId = getCurrentUserId();
if (!circleInviteExpiryReady()) {
    jsonResponse(['success' => false, 'error' => 'Circle creation is temporarily unavailable.'], 503);
}

$pdo = getDbConnection();
$pdo->beginTransaction();

try {
    [$circleId, $inviteCode] = insertOwnedCircle($userId, $name, $description);
    $pdo->commit();
    
    jsonResponse([
        'success' => true,
        'circle_id' => $circleId,
        'invite_code' => $inviteCode
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Circle creation error: " . $e->getMessage());
    jsonResponse(['success' => false, 'error' => 'Failed to create circle'], 500);
}
