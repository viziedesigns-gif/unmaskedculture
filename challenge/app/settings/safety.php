<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/safety_service.php';
require_once __DIR__ . '/../../includes/community_service.php';
requireOnboarding();
ensureSafetyTables();
$userId = (int) getCurrentUserId();
$controls = dbFetchAll("SELECT sc.*, COALESCE(c.name, u.first_name, 'Unavailable') AS target_name
    FROM kinto_safety_controls sc
    LEFT JOIN inner_circles c ON sc.kind IN ('mute_circle', 'mentions_only') AND c.id = sc.target_id
    LEFT JOIN users u ON sc.kind = 'block' AND u.id = sc.target_id
    WHERE sc.user_id = ? AND sc.kind <> 'circle_quiet_hours' ORDER BY sc.kind, target_name", [$userId]);
$quiet = (bool) dbFetchOne("SELECT 1 FROM kinto_safety_controls WHERE user_id = ? AND kind = 'circle_quiet_hours' AND target_id = 0", [$userId]);
$csrf = communityCsrfToken();
$pageTitle = 'Safety & Privacy';
include __DIR__ . '/../../includes/header.php';
?>
<div class="profile-page settings-detail-page">
    <div class="page-header"><div><h1>Safety &amp; Privacy</h1><p>Manage blocked members and muted Circles.</p></div></div>
    <p><a href="/challenge/app/settings/profile.php">Manage profile and progress sharing</a></p>
    <?php if (!$controls): ?><p>You have no blocked members or muted Circles.</p><?php endif; ?>
    <form method="post" class="settings-card safety-control-row" action="/challenge/api/safety.php">
        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
        <span>Circle quiet hours · 10 PM to 8 AM in your profile timezone</span>
        <button class="btn btn-secondary" name="action" value="<?= $quiet ? 'disable_quiet_hours' : 'enable_quiet_hours' ?>"><?= $quiet ? 'Turn off' : 'Turn on' ?></button>
    </form>
    <?php foreach ($controls as $control):
        [$action, $label] = match ($control['kind']) {
            'block' => ['unblock', 'Unblock'],
            'mentions_only' => ['allow_circle_updates', 'Allow all updates'],
            default => ['unmute', 'Unmute'],
        };
    ?>
        <form method="post" class="settings-card safety-control-row" action="/challenge/api/safety.php">
            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="target" value="<?= (int) $control['target_id'] ?>">
            <span><?= h($control['target_name']) ?></span>
            <button class="btn btn-secondary" name="action" value="<?= h($action) ?>"><?= h($label) ?></button>
        </form>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
