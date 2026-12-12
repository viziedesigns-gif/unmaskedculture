<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/safety_service.php';
requireSuperAdmin();
ensureSafetyTables();

$token = adminCsrfToken();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($postedToken) || !validAdminCsrf($postedToken)) {
        setFlash('error', 'This moderation form expired. Try again.');
    } else {
        $id = (int) ($_POST['report_id'] ?? 0);
        $result = dbQuery('UPDATE kinto_safety_reports SET reviewed_at = UTC_TIMESTAMP() WHERE id = ? AND reviewed_at IS NULL', [$id]);
        if ($result->rowCount() === 1) {
            auditAdminAction((int) getCurrentUserId(), 'safety.report_reviewed', null, ['report_id' => $id]);
            setFlash('success', 'Report marked reviewed.');
        }
    }
    redirect('/challenge/app/admin/safety.php');
}
$reports = dbFetchAll('SELECT id, kind, content_id, author_id, circle_id, excerpt, created_at
    FROM kinto_safety_reports WHERE reviewed_at IS NULL ORDER BY created_at ASC LIMIT 100');
$pageTitle = 'Safety reports';
include __DIR__ . '/../../includes/header.php';
?>
<div class="admin-shell">
    <div class="page-header"><div><h1>Safety reports</h1><p>Reports from Circles and Jar notes.</p></div><a class="btn btn-secondary" href="/challenge/app/admin/">Back to admin</a></div>
    <?php if (!$reports): ?><p>No reports are awaiting review.</p><?php endif; ?>
    <?php foreach ($reports as $report): ?>
        <article class="settings-card settings-detail-card">
            <h2><?= $report['kind'] === 'jar' ? 'Jar note' : 'Circle message' ?></h2>
            <p><?= nl2br(h($report['excerpt'])) ?></p>
            <small>Author #<?= (int) $report['author_id'] ?> · <?= h($report['created_at']) ?> UTC</small>
            <form action="/challenge/app/admin/safety.php" method="post">
                <input name="csrf_token" value="<?= h($token) ?>" type="hidden">
                <input name="report_id" value="<?= (int) $report['id'] ?>" type="hidden">
                <button class="btn btn-secondary" type="submit">Mark reviewed</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
