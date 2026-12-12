<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/community_service.php';
require_once __DIR__ . '/../includes/safety_service.php';
require_once __DIR__ . '/../includes/jar_service.php';
requireOnboarding();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/challenge/app/settings/safety.php');
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || !validCommunityCsrf($token)) {
    setFlash('error', 'This safety form expired. Try again.');
    redirect('/challenge/app/settings/safety.php');
}
$userId = (int) getCurrentUserId();
$target = (int) ($_POST['target'] ?? 0);
$action = $_POST['action'] ?? '';
$circleId = (int) ($_POST['circle'] ?? 0);
$return = '/challenge/app/settings/safety.php';
try {
    ensureSafetyTables();
    switch ($action) {
        case 'block':
            if ($target === $userId || !findSharedJarCircle($userId, $target)) {
                throw new DomainException('You can block another member of a Circle you share.');
            }
            dbQuery('INSERT IGNORE INTO kinto_safety_controls VALUES (?, ?, ?)', [$userId, 'block', $target]);
            setFlash('success', 'Member blocked. Their messages and future Jar notes are hidden.');
            break;
        case 'unblock':
        case 'unmute':
        case 'allow_circle_updates':
        case 'disable_quiet_hours':
            $kind = match ($action) {
                'unblock' => 'block',
                'unmute' => 'mute_circle',
                'allow_circle_updates' => 'mentions_only',
                'disable_quiet_hours' => 'circle_quiet_hours',
            };
            if ($kind === 'circle_quiet_hours') $target = 0;
            dbQuery('DELETE FROM kinto_safety_controls WHERE user_id = ? AND kind = ? AND target_id = ?', [$userId, $kind, $target]);
            setFlash('success', 'Safety preference updated.');
            break;
        case 'enable_quiet_hours':
            dbQuery('INSERT IGNORE INTO kinto_safety_controls VALUES (?, ?, 0)', [$userId, 'circle_quiet_hours']);
            setFlash('success', 'Circle quiet hours are on.');
            break;
        case 'mentions_only':
        case 'mute':
            if (!dbFetchOne('SELECT 1 FROM inner_circle_members WHERE user_id = ? AND circle_id = ?', [$userId, $target])) {
                throw new DomainException('This Circle is unavailable.');
            }
            $kind = $action === 'mute' ? 'mute_circle' : 'mentions_only';
            dbQuery('INSERT IGNORE INTO kinto_safety_controls VALUES (?, ?, ?)', [$userId, $kind, $target]);
            $return = '/challenge/app/feed.php?circle=' . $target;
            setFlash('success', $action === 'mute' ? 'Circle muted. You can unmute it in Safety & Privacy.' : 'Only mentions will notify you for this Circle.');
            break;
        case 'report_message':
        case 'report_jar':
            $isJar = $action === 'report_jar';
            $row = $isJar ? getJarEntry($target, $userId) : dbFetchOne(
                'SELECT cm.message, cm.user_id AS author_user_id, cm.circle_id AS source_circle_id
                 FROM circle_messages cm JOIN inner_circle_members m ON m.circle_id = cm.circle_id
                 WHERE cm.id = ? AND cm.circle_id = ? AND m.user_id = ? AND cm.message_type = ?',
                [$target, $circleId, $userId, 'message']
            );
            $author = (int) ($row['author_user_id'] ?? 0);
            if (!$row || !$author || $author === $userId) throw new DomainException('This item is unavailable to report.');
            dbQuery('INSERT IGNORE INTO kinto_safety_reports (reporter_id, kind, content_id, author_id, circle_id, excerpt)
                     VALUES (?, ?, ?, ?, ?, ?)',
                [$userId, $isJar ? 'jar' : 'message', $target, $author, $row['source_circle_id'], $row['message']]);
            $return = $isJar ? '/challenge/app/jar_history.php' : '/challenge/app/feed.php?circle=' . $circleId;
            setFlash('success', 'Report sent to the Kinto team.');
            break;
        default:
            throw new DomainException('Choose a safety action.');
    }
} catch (DomainException $error) {
    setFlash('error', $error->getMessage());
} catch (Throwable $error) {
    error_log('Kinto safety action failed: ' . $error->getMessage());
    setFlash('error', 'Could not save this action. Please try again.');
}
redirect($return);
