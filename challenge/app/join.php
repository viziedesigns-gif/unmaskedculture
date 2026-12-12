<?php
/**
 * Review and accept a Circle invitation
 * Kinto App
 * 
 * Route: /challenge/app/join.php?code=ABC123
 * Preserve the invitation through authentication and require confirmation.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/streak_service.php';
require_once __DIR__ . '/../includes/push_service.php';
require_once __DIR__ . '/../includes/community_service.php';
header('Referrer-Policy: no-referrer');

$rawCode = $_POST['code'] ?? $_GET['code'] ?? '';
$inviteCode = normalizeCircleInviteCode(is_string($rawCode) ? $rawCode : '');

// Validate invite code
if (empty($inviteCode) || strlen($inviteCode) > 20) {
    setFlash('error', 'Invalid invite link');
    redirect('/challenge/app/');
}

// Look up and retain the circle through authentication and onboarding.
$circle = rememberCircleInvite($inviteCode);

if (!$circle) {
    if (($_SESSION['pending_invite_code'] ?? null) === $inviteCode) {
        unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
    }
    setFlash('error', 'This invitation is unavailable. Ask the Circle owner for a new link.');
    redirect(isLoggedIn() ? '/challenge/app/feed.php' : '/challenge/app/?notice=invite');
}

// Check if user is logged in
if (!isLoggedIn()) {
    setFlash('info', 'Sign in or create an account to join "' . $circle['name'] . '"');
    redirect('/challenge/app/?invite=' . rawurlencode($inviteCode));
}

$user = getCurrentUser();
if (!$user['onboarding_completed']) {
    setFlash('info', 'Continue onboarding to join "' . $circle['name'] . '"');
    redirect('/challenge/onboarding/step1.php?invite=' . rawurlencode($inviteCode));
}

// User is logged in and onboarded - proceed with joining
$userId = getCurrentUserId();

// Check if already a member
$existing = dbFetchOne(
    "SELECT id FROM inner_circle_members WHERE circle_id = ? AND user_id = ?",
    [$circle['id'], $userId]
);

if ($existing) {
    unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
    setFlash('info', 'You are already a member of "' . $circle['name'] . '"');
    redirect('/challenge/app/feed.php?circle=' . (int) $circle['id']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $inviter = dbFetchOne('SELECT first_name FROM users WHERE id = ?', [$circle['created_by']]);
    $pageTitle = 'Circle invitation';
    $hideNav = true;
    include __DIR__ . '/../includes/header.php';
    ?>
    <section class="circle-invitation">
        <span class="circle-invitation__icon" aria-hidden="true"><i data-lucide="users"></i></span>
        <h1>Join <?= h($circle['name']) ?>?</h1>
        <p><?= h(($inviter['first_name'] ?? '') ?: 'The Circle owner') ?> invited you to this Circle.</p>
        <p>Members can see your Circle profile and messages you post. You choose whether to share checklist scores and streak progress in Profile Information. Your journal stays private.</p>
        <form method="post" action="/challenge/app/join.php">
            <input type="hidden" name="code" value="<?= h($inviteCode) ?>">
            <input type="hidden" name="csrf_token" value="<?= h(communityCsrfToken()) ?>">
            <?php if (!empty($circle['invite_requires_approval'])): ?><p>The Circle owner reviews requests before granting access.</p><?php endif; ?>
            <button class="btn btn-primary" type="submit"><?= !empty($circle['invite_requires_approval']) ? 'Request to join' : 'Join Circle' ?></button>
            <a class="btn btn-secondary" href="/challenge/app/dashboard.php">Maybe later</a>
        </form>
    </section>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$csrf = $_POST['csrf_token'] ?? null;
if (!is_string($csrf) || !validCommunityCsrf($csrf)) {
    setFlash('error', 'Your invitation session expired. Please try again.');
    redirect('/challenge/app/join.php?code=' . rawurlencode($inviteCode));
}

// Prepare the request table before locking the invitation. DDL commits open transactions.
$requestsReady = ensureCommunityTables();
$pdo = getDbConnection();
$pdo->beginTransaction();

try {
    // Lock and recheck the invite because an owner may replace it while the preview is open.
    $activeInvite = dbFetchOne(
        "SELECT id, invite_requires_approval FROM inner_circles WHERE id = ? AND invite_code = ?
         AND (invite_expires_at IS NULL OR invite_expires_at > UTC_TIMESTAMP()) FOR UPDATE",
        [$circle['id'], $inviteCode]
    );
    if (!$activeInvite) {
        $pdo->rollBack();
        unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
        setFlash('error', 'This invitation is no longer active. Ask the Circle owner for a new link.');
        redirect('/challenge/app/feed.php');
    }
    $alreadyJoined = dbFetchOne(
        'SELECT id FROM inner_circle_members WHERE circle_id = ? AND user_id = ?',
        [$circle['id'], $userId]
    );
    if ($alreadyJoined) {
        $pdo->commit();
        unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
        redirect('/challenge/app/feed.php?circle=' . (int) $circle['id']);
    }

    if (!empty($activeInvite['invite_requires_approval'])) {
        if (!$requestsReady) throw new RuntimeException('Circle requests unavailable');
        dbQuery(
            "INSERT INTO circle_join_requests (circle_id, requester_id, status, pending_key, requested_at)
             VALUES (?, ?, 'pending', ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE pending_key = VALUES(pending_key)",
            [$circle['id'], $userId, pendingJoinKey((int) $circle['id'], $userId)]
        );
        $pdo->commit();
        unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
        setFlash('success', 'Request sent. The Circle owner will review it.');
        redirect('/challenge/app/feed.php');
    }

    // Add user to circle
    dbQuery(
        "INSERT INTO inner_circle_members (circle_id, user_id, invited_by, role, joined_at) 
         VALUES (?, ?, ?, 'member', NOW())",
        [$circle['id'], $userId, $circle['created_by']]
    );
    
    // Track the invite
    $inviteRewardInsert = dbQuery(
        "INSERT IGNORE INTO invite_tracking
            (inviter_id, invitee_id, circle_id, invite_code_used, reward_granted, created_at)
         VALUES (?, ?, ?, ?, 1, NOW())",
        [$circle['created_by'], $userId, $circle['id'], $inviteCode]
    );
    
    // Award streak repair to circle owner
    if ($inviteRewardInsert->rowCount() > 0) {
        awardStreakRepair($circle['created_by'], 1);
    }
    
    $pdo->commit();
    unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
    
    // Post welcome message to the circle (non-critical)
    $joiningUser = getCurrentUser();
    $joiningName = trim((string) (($joiningUser['first_name'] ?? '') ?: 'Someone'));
    try {
        postSystemMessage(
            $circle['id'],
            $userId,
            $joiningName . ' has joined ' . $circle['name'] . '!',
            'system_join'
        );
    } catch (Exception $e) {
        error_log("Welcome message failed: " . $e->getMessage());
    }

    try {
        notifyCircleMembersOfJoin((int) $circle['id'], $userId, $joiningName, $circle['name']);
    } catch (Exception $e) {
        error_log("Circle join push failed: " . $e->getMessage());
    }
    
    setFlash('success', 'Welcome to "' . $circle['name'] . '"!');
    redirect('/challenge/app/feed.php?circle=' . (int) $circle['id']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Join circle error: " . $e->getMessage());
    setFlash('error', 'Failed to join circle. Please try again.');
    redirect('/challenge/app/feed.php');
}
