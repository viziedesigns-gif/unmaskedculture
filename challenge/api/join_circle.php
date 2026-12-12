<?php
/** Existing clients can hand off to the same confirmation screen. */
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Sign in to review this invite.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}
$input = json_decode(file_get_contents('php://input'), true);
$code = $input['invite_code'] ?? null;
if (!is_string($code) || !rememberCircleInvite($code)) {
    jsonResponse(['success' => false, 'error' => 'This invitation is unavailable.'], 404);
}
jsonResponse([
    'success' => false,
    'error' => 'Review and confirm your invitation first.',
    'confirmation_url' => '/challenge/app/join.php?code=' . rawurlencode(normalizeCircleInviteCode($code)),
], 409);
