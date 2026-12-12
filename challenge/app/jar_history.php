<?php
/** Private, paginated Jar history. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jar_service.php';
require_once __DIR__ . '/../includes/community_service.php';
requireOnboarding();

$user = getCurrentUser();
$userId = (int) getCurrentUserId();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$entryCount = getJarEntryCount($userId);
$totalPages = max(1, (int) ceil($entryCount / $perPage));
if ($page > $totalPages) $page = $totalPages;
$history = getJarHistory($userId, $perPage, ($page - 1) * $perPage);
$types = jarEntryTypes();
$timezone = (string) ($user['timezone'] ?? DEFAULT_TIMEZONE);
$csrf = jarCsrfToken();

$pageTitle = 'Jar History';
$bodyClass = 'jar-page-body';
include __DIR__ . '/../includes/header.php';
?>
<div class="jar-page jar-history-page" id="jarHistoryPage" data-entry-count="<?= $entryCount ?>" data-csrf="<?= h($csrf) ?>">
    <section class="jar-history" aria-labelledby="jarHistoryTitle">
        <div class="jar-history-title">
            <div>
                <span class="jar-kicker"><i data-lucide="lock-keyhole" aria-hidden="true"></i>Private to you</span>
                <h1 id="jarHistoryTitle">Jar history</h1>
            </div>
            <span><?= $entryCount ?> <?= $entryCount === 1 ? 'note' : 'notes' ?></span>
        </div>
        <div class="jar-history-list" id="jarHistoryList">
            <?php if (!$history): ?><div class="jar-empty-history"><i data-lucide="archive"></i><h3>No notes yet</h3><p>Return to your Jar to add the first one.</p><a href="/challenge/app/jar.php" class="btn btn-primary btn-sm">Open Jar</a></div><?php endif; ?>
            <?php foreach ($history as $entry): $type = normalizeJarEntryType($entry['entry_type'] ?? null); ?>
                <article class="jar-history-card" data-paper="<?= h($type) ?>" data-entry-id="<?= (int) $entry['id'] ?>">
                    <div class="jar-history-card__top"><span class="jar-kicker"><?= h($types[$type]) ?></span><button type="button" class="jar-delete-button jar-icon" data-delete-jar-entry="<?= (int) $entry['id'] ?>" aria-label="Delete this Jar entry"><i data-lucide="trash-2"></i></button></div>
                    <p><?= h((string) $entry['message']) ?></p>
                    <?php if (!empty($entry['author_user_id']) && (int) $entry['author_user_id'] !== $userId): ?>
                        <form method="post" action="/challenge/api/safety.php" class="jar-report-form" onsubmit="return confirm('Send this note to the Kinto team for review?')">
                            <input type="hidden" name="csrf_token" value="<?= h(communityCsrfToken()) ?>">
                            <input type="hidden" name="target" value="<?= (int) $entry['id'] ?>">
                            <button class="btn btn-secondary btn-sm" name="action" value="report_jar">Report note</button>
                        </form>
                    <?php endif; ?>
                    <footer><span><?= (int) $entry['author_user_id'] === $userId ? 'From you' : 'From ' . h(jarAuthorName($entry, $userId)) ?></span><time datetime="<?= h((string) $entry['created_at_utc']) ?>"><?= h(formatJarTimestamp($entry['created_at_utc'] ?? null, $timezone)) ?></time><?php if ($entry['pull_count']): ?><span><?= (int) $entry['pull_count'] ?> pull<?= (int) $entry['pull_count'] === 1 ? '' : 's' ?></span><?php endif; ?></footer>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($totalPages > 1): ?><nav class="jar-pagination" aria-label="Jar history pages"><?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="?page=<?= $page - 1 ?>"><i data-lucide="chevron-left"></i> Newer</a><?php endif; ?><span>Page <?= $page ?> of <?= $totalPages ?></span><?php if ($page < $totalPages): ?><a class="btn btn-secondary btn-sm" href="?page=<?= $page + 1 ?>">Older <i data-lucide="chevron-right"></i></a><?php endif; ?></nav><?php endif; ?>
    </section>
</div>
<script type="module" src="<?= h(assetUrl('/challenge/assets/js/jar-page.js')) ?>"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
