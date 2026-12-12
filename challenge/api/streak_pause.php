<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/streak_service.php';
requireOnboarding();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/challenge/app/streaks.php');
$token = $_POST['csrf_token'] ?? null;
$expected = $_SESSION['streak_pause_csrf'] ?? '';
if (!is_string($token) || $expected === '' || !hash_equals($expected, $token)) {
    setFlash('error', 'This streak form expired. Try again.');
    redirect('/challenge/app/streaks.php');
}
if (!ensureStreakPauseTable()) {
    setFlash('error', 'Pause is temporarily unavailable.');
    redirect('/challenge/app/streaks.php');
}

$userId = (int) getCurrentUserId();
$today = computeUserDate(getUserTimezone($userId));
$action = $_POST['action'] ?? '';
if ($action === 'resume') {
    dbQuery('DELETE FROM user_streak_pause_days WHERE user_id = ? AND user_date >= ?', [$userId, $today]);
    if (evaluateAndCompleteDay($userId, $today)) updateStreakIfNeeded($userId, $today);
    clearStreakSessionCache();
    setFlash('success', 'Your streak has resumed.');
    redirect('/challenge/app/streaks.php');
}
$days = filter_var($_POST['days'] ?? null, FILTER_VALIDATE_INT);
if ($action !== 'pause' || !in_array($days, [1, 3, 7], true)) {
    setFlash('error', 'Choose a pause of 1, 3, or 7 days.');
    redirect('/challenge/app/streaks.php');
}

$status = getStreakStatus($userId);
if ($status['streak_broken'] && $status['current_streak'] > 0) {
    setFlash('info', 'Your pause covers upcoming days. Repair the missed day before pausing to keep your streak.');
    redirect('/challenge/app/dashboard.php');
}
$start = new DateTimeImmutable($today);
$values = [];
$parameters = [];
for ($i = 0; $i < $days; $i++) {
    $values[] = '(?, ?)';
    $parameters[] = $userId;
    $parameters[] = $start->modify("+$i days")->format('Y-m-d');
}
dbQuery('INSERT IGNORE INTO user_streak_pause_days (user_id, user_date) VALUES ' . implode(', ', $values), $parameters);
clearStreakSessionCache();
setFlash('success', 'Your streak is paused. You can still check in whenever you want.');
redirect('/challenge/app/streaks.php');
