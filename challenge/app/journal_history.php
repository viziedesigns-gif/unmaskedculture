<?php
/**
 * Journal History Page
 * Kinto App
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/streak_service.php';

requireOnboarding();

$user = getCurrentUser();
$userId = getCurrentUserId();

// Check if user journals in-app
if (!($user['journal_in_app'] ?? 1)) {
    setFlash('info', 'Journal history is only available when journaling inside the app.');
    redirect('/challenge/app/dashboard.php');
}

// Month folders use the journal date, which follows the member's timezone.
$months = dbFetchAll(
    "SELECT DATE_FORMAT(user_date, '%Y-%m') AS month, COUNT(DISTINCT user_date) AS count
     FROM mood_entries WHERE user_id = ? AND notes IS NOT NULL AND notes != ''
     GROUP BY DATE_FORMAT(user_date, '%Y-%m') ORDER BY month DESC",
    [$userId]
);
$totalEntries = array_sum(array_column($months, 'count'));
$selectedMonth = (string) ($_GET['month'] ?? '');
$monthDate = DateTimeImmutable::createFromFormat('!Y-m', $selectedMonth);
if (!$monthDate || $monthDate->format('Y-m') !== $selectedMonth) {
    $selectedMonth = '';
    $monthDate = null;
}
$monthStart = $monthDate ? $monthDate->format('Y-m-d') : null;
$monthEnd = $monthDate ? $monthDate->modify('+1 month')->format('Y-m-d') : null;
// Keep personal search text out of URLs, browser navigation history, and access logs.
$rawSearch = $_POST['journal_search'] ?? '';
$search = is_string($rawSearch) ? trim(substr($rawSearch, 0, 160)) : '';
$searchPattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
$searching = $search !== '';
$monthCount = 0;
foreach ($months as $month) {
    if ($month['month'] === $selectedMonth) $monthCount = (int) $month['count'];
}

// Get journal entries with notes
ensureWorkoutLogTable();
$entryFilter = $searching
    ? "AND me.notes LIKE ? ESCAPE '!'"
    : 'AND me.user_date >= ? AND me.user_date < ?';
$entryParams = $searching ? [$searchPattern] : [$monthStart, $monthEnd];
$entries = ($selectedMonth || $searching) ? dbFetchAll(
    "SELECT
        me.user_date,
        me.mood_level,
        me.notes,
        me.created_at_utc,
        wl.water_total_oz,
        workout.workout_type,
        workout.workout_custom,
        workout.duration_minutes
     FROM mood_entries me
     LEFT JOIN (
        SELECT user_id, user_date, COALESCE(SUM(oz_amount), 0) AS water_total_oz
        FROM water_log
        WHERE user_id = ?
        GROUP BY user_id, user_date
     ) wl ON wl.user_id = me.user_id AND wl.user_date = me.user_date
     LEFT JOIN workout_log workout ON workout.user_id = me.user_id AND workout.user_date = me.user_date
     WHERE me.user_id = ? AND me.notes IS NOT NULL AND me.notes != ''
       $entryFilter
     ORDER BY me.user_date DESC LIMIT 100",
    [$userId, $userId, ...$entryParams]
) : [];

$requiredChecklistItems = dbFetchAll(
    "SELECT id, name, icon FROM daily_checklist_items
     WHERE active = 1 AND is_required = 1
     ORDER BY sort_order
     LIMIT 7"
);
$completedItemsByDate = [];
$entryDates = array_values(array_unique(array_column($entries, 'user_date')));
if ($entryDates) {
    $datePlaceholders = implode(',', array_fill(0, count($entryDates), '?'));
    $completedRows = dbFetchAll(
        "SELECT user_date, item_id FROM daily_checklist_entries
         WHERE user_id = ? AND value = 1 AND user_date IN ($datePlaceholders)",
        array_merge([$userId], $entryDates)
    );
    foreach ($completedRows as $completedRow) {
        $completedItemsByDate[$completedRow['user_date']][(int) $completedRow['item_id']] = true;
    }
}

$taskIcons = [
    'water' => 'droplets', 'book' => 'book-open', 'fitness' => 'dumbbell',
    'journal' => 'notebook-pen', 'heart' => 'heart',
    'no-food' => 'utensils-crossed', 'no-drink' => 'cup-soda',
];

// Mood color helper
function getMoodColor(int $level): string {
    $colors = [
        1 => '#ef4444', 2 => '#f97316', 3 => '#fb923c', 4 => '#fbbf24', 5 => '#facc15',
        6 => '#a3e635', 7 => '#84cc16', 8 => '#22c55e', 9 => '#16a34a', 10 => '#15803d',
    ];
    return $colors[$level] ?? '#facc15';
}

// Mood label helper
function getMoodLabel(int $level): string {
    $labels = [
        1 => 'Very Low', 2 => 'Low', 3 => 'Below Average', 4 => 'Slightly Low', 5 => 'Neutral',
        6 => 'Slightly Good', 7 => 'Good', 8 => 'Great', 9 => 'Excellent', 10 => 'Amazing',
    ];
    return $labels[$level] ?? 'Unknown';
}

$pageTitle = 'Journal History';
include __DIR__ . '/../includes/header.php';
?>

<div class="journal-history-page">
    <div class="page-header">
        <div class="header-content">
            <h1>Journal History</h1>
            <p>Review your past entries</p>
        </div>

    </div>

    <?php if ($totalEntries > 0): ?>
        <form method="post" action="/challenge/app/journal_history.php" class="journal-search" role="search">
            <label for="journalSearch">Search your entries</label>
            <div><input id="journalSearch" type="search" name="journal_search" maxlength="160" value="<?= h($search) ?>"><button class="btn btn-secondary">Search</button></div>
        </form>
    <?php endif; ?>
    <?php if ($totalEntries === 0): ?>
        <div class="empty-state">
            <div class="empty-icon"><i data-lucide="book-open"></i></div>
            <h3>No journal entries yet</h3>
            <p>Start writing journal entries when you log your mood each day.</p>
            <a href="/challenge/app/journal.php" class="btn btn-primary">
                <i data-lucide="plus"></i> Write Entry
            </a>
        </div>
    <?php elseif (!$selectedMonth && !$searching): ?>
        <div class="journal-months">
            <?php foreach ($months as $month): ?>
                <?php $folderDate = new DateTimeImmutable($month['month'] . '-01'); ?>
                <a class="journal-month-folder" href="?month=<?= h($month['month']) ?>">
                    <i data-lucide="folder" aria-hidden="true"></i>
                    <span><strong><?= h($folderDate->format('F Y')) ?></strong><small><?= (int) $month['count'] ?> journals / <?= $folderDate->format('t') ?> days</small></span>
                    <i data-lucide="chevron-right" aria-hidden="true"></i>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <a class="btn btn-secondary" href="/challenge/app/journal_history.php"><i data-lucide="arrow-left"></i> All months</a>
        <h2 class="journal-month-heading"><?= $searching ? 'Search results' : h($monthDate->format('F Y')) ?></h2>
        <?php if ($searching && !$entries): ?><p>No journal entries matched. Try another word.</p><?php endif; ?>
        <div class="journal-entries accordion">
            <?php foreach ($entries as $index => $entry): ?>
                <?php
                $completedForDate = $completedItemsByDate[$entry['user_date']] ?? [];
                $completedTaskCount = 0;
                foreach ($requiredChecklistItems as $requiredItem) {
                    if (!empty($completedForDate[(int) $requiredItem['id']])) $completedTaskCount++;
                }
                ?>
                <article class="journal-entry accordion-item" data-entry-id="<?= $index ?>">
                    <button type="button" class="entry-header accordion-header" onclick="toggleEntry(<?= $index ?>)"
                            aria-expanded="false" aria-controls="journalEntryContent<?= $index ?>">
                        <span class="entry-date">
                            <span class="date-day"><?= (new DateTime($entry['user_date']))->format('j') ?></span>
                            <span class="date-month"><?= (new DateTime($entry['user_date']))->format('M Y') ?></span>
                        </span>
                        <span class="entry-mood">
                            <span class="mood-badge" style="background-color: <?= getMoodColor($entry['mood_level']) ?>">
                                <?= $entry['mood_level'] ?>/10
                            </span>
                            <span class="mood-label"><?= getMoodLabel($entry['mood_level']) ?></span>
                        </span>
                        <span class="entry-task-summary"><?= $completedTaskCount ?>/7 tasks</span>
                        <span class="entry-toggle">
                            <i data-lucide="chevron-down" class="toggle-icon"></i>
                        </span>
                    </button>
                    <div id="journalEntryContent<?= $index ?>" class="entry-content accordion-content" hidden>
                        <section class="entry-task-section" aria-label="Daily task results">
                            <h4>Daily checklist</h4>
                            <div class="entry-task-grid">
                                <?php foreach ($requiredChecklistItems as $task): ?>
                                    <?php
                                    $taskId = (int) $task['id'];
                                    $taskDone = !empty($completedForDate[$taskId]);
                                    $taskDetail = '';
                                    if ($taskId === 1) {
                                        $taskDetail = (int) ($entry['water_total_oz'] ?? 0) . ' oz logged';
                                    } elseif ($taskId === 3 && !empty($entry['workout_type'])) {
                                        $taskDetail = getWorkoutTypeLabel($entry['workout_type'], $entry['workout_custom'] ?? '')
                                            . (!empty($entry['duration_minutes']) ? ' · ' . (int) $entry['duration_minutes'] . ' min' : '');
                                    } elseif ($taskId === 4) {
                                        $taskDetail = 'Mood ' . (int) $entry['mood_level'] . '/10';
                                    }
                                    ?>
                                    <div class="entry-task <?= $taskDone ? 'is-complete' : 'is-missed' ?>">
                                        <span class="entry-task-status"><i data-lucide="<?= $taskDone ? 'check' : 'x' ?>"></i></span>
                                        <i data-lucide="<?= h($taskIcons[$task['icon']] ?? 'circle') ?>" class="entry-task-icon"></i>
                                        <span class="entry-task-copy">
                                            <strong><?= h($task['name']) ?></strong>
                                            <?php if ($taskDetail !== ''): ?><small><?= h($taskDetail) ?></small><?php endif; ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <section class="entry-note">
                            <h4>Journal entry</h4>
                            <p><?= h($entry['notes']) ?></p>
                        </section>
                        <footer class="entry-footer">
                            <span class="entry-time">
                                <i data-lucide="clock"></i>
                                <?= (new DateTime($entry['created_at_utc']))->format('g:i A') ?>
                            </span>
                        </footer>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        
        <script>
        function toggleEntry(entryId) {
            const allEntries = document.querySelectorAll('.accordion-item');
            const clickedEntry = document.querySelector(`.accordion-item[data-entry-id="${entryId}"]`);
            const isOpen = clickedEntry.classList.contains('open');
            
            // Close all entries
            allEntries.forEach(entry => {
                entry.classList.remove('open');
                entry.querySelector('.accordion-header')?.setAttribute('aria-expanded', 'false');
                const content = entry.querySelector('.accordion-content');
                if (content) content.hidden = true;
            });
            
            // If the clicked entry wasn't open, open it
            if (!isOpen) {
                clickedEntry.classList.add('open');
                clickedEntry.querySelector('.accordion-header')?.setAttribute('aria-expanded', 'true');
                const content = clickedEntry.querySelector('.accordion-content');
                if (content) content.hidden = false;
            }
            
            // Re-initialize lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        </script>
    <?php endif; ?>
    <footer class="journal-history-footer">
        <span class="entries-count"><?= $searching ? (count($entries) === 100 ? 'First 100 matches' : count($entries) . ' matches') : ($selectedMonth ? $monthCount . ' journals / ' . $monthDate->format('t') . ' days' : $totalEntries . ' journal entries') ?></span>
        <a href="/challenge/app/export_journal.php" class="btn btn-secondary"><i data-lucide="download"></i> Export</a>
    </footer>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
