<?php
/**
 * Dashboard - Daily Checklist
 * Kinto App
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/streak_service.php';
require_once __DIR__ . '/../includes/retention_service.php';
require_once __DIR__ . '/../includes/xp_service.php';

requireOnboarding();

ensureXpTablesAndColumns();

$user = getCurrentUser();
$userId = getCurrentUserId();
$timezone = $user['timezone'] ?? DEFAULT_TIMEZONE;
$allowGrace = checklistAllowsGracePeriod(normalizeChallengeMode($user['challenge_mode'] ?? null));

try {
    $checklistDateContext = resolveChecklistDate($timezone, $_GET['date'] ?? null, null, $allowGrace);
} catch (InvalidArgumentException $e) {
    $checklistDateContext = resolveChecklistDate($timezone, null, null, $allowGrace);
}
$selectedChecklistDate = $checklistDateContext['selected_date'];
$viewingYesterday = $checklistDateContext['is_yesterday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'dismiss_milestone') {
    require_once __DIR__ . '/../includes/settings_handlers.php';
    processSettingsRequest($userId, $user);
}

// Check streak continuity only once per day (cached in session for performance)
$userLocalDate = computeUserDate($timezone);
$cacheKey = 'streak_checked_' . $userLocalDate;
$streakWasCheckedThisRequest = false;
if (!isset($_SESSION[$cacheKey])) {
    checkStreakContinuity($userId);
    $_SESSION[$cacheKey] = true;
    $streakWasCheckedThisRequest = true;
}

// Get streak status and checklist
$streakStatus = getStreakStatus($userId, false, $selectedChecklistDate);
$checklist = getTodayChecklist($userId, $selectedChecklistDate);
usort($checklist, fn($a, $b) => (int) $a['completed'] <=> (int) $b['completed']);

// Get water progress
$waterGoal = $user['daily_water_oz'] ?? 64;
$waterLogged = dbFetchOne(
    "SELECT COALESCE(SUM(oz_amount), 0) as total 
     FROM water_log 
     WHERE user_id = ? AND user_date = ?",
    [$userId, $streakStatus['user_date']]
);
$waterProgress = (int) ($waterLogged['total'] ?? 0);
$waterPercent = min(100, round(($waterProgress / $waterGoal) * 100));

// Get mood entry for today
$moodEntry = dbFetchOne(
    "SELECT * FROM mood_entries WHERE user_id = ? AND user_date = ?",
    [$userId, $streakStatus['user_date']]
);

// Get workout entry for today
$workoutOptions = getWorkoutTypeOptions();
$workoutEntry = getWorkoutForDate($userId, $streakStatus['user_date']);
$workoutLabel = $workoutEntry
    ? getWorkoutTypeLabel($workoutEntry['workout_type'], $workoutEntry['workout_custom'] ?? '')
    : '';

// Check journal preference
$journalInApp = $user['journal_in_app'] ?? 1;

$milestoneCelebration = getMilestoneCelebration(
    $userId,
    (int) ($streakStatus['current_streak'] ?? 0),
    $streakStatus['user_date']
);

$challengeMode = normalizeChallengeMode($streakStatus['challenge_mode'] ?? ($user['challenge_mode'] ?? 'intermediate'));
$itemsDone = (int) ($streakStatus['items_completed'] ?? 0);
$itemsRequired = (int) ($streakStatus['items_required'] ?? 7);

// Helper function to get mood color (red to green gradient)
function getMoodColor(int $level): string {
    $colors = [
        1 => '#B45454',
        2 => '#C4784A',
        3 => '#C4924A',
        4 => '#C4A35A',
        5 => '#B8A46A',
        6 => '#9A9A6A',
        7 => '#7A9470',
        8 => '#6B8F71',
        9 => '#5A7F68',
        10 => '#4A6F5C',
    ];
    return $colors[$level] ?? '#C4A35A';
}

// Helper function to get mood label
function getMoodLabel(int $level): string {
    $labels = [
        1 => 'Very Low',
        2 => 'Low',
        3 => 'Below Average',
        4 => 'Slightly Low',
        5 => 'Neutral',
        6 => 'Slightly Good',
        7 => 'Good',
        8 => 'Great',
        9 => 'Excellent',
        10 => 'Amazing',
    ];
    return $labels[$level] ?? 'Neutral';
}

// Icons mapping (Lucide icon names)
$itemIcons = [
    'water' => 'droplets',
    'book' => 'book-open',
    'fitness' => 'dumbbell',
    'journal' => 'pen-line',
    'heart' => 'heart',
    'no-food' => 'utensils-crossed',
    'no-drink' => 'cup-soda',
    'scale' => 'scale'
];

$pageTitle = 'Daily Challenge';
$bodyClass = 'dashboard-page mode-' . $challengeMode;
include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <header class="daily-welcome">
        <div>
            <p class="eyebrow"><?= h(primaryGoals()[$user['primary_goal'] ?? ''] ?? 'A little space for you') ?></p>
            <h1><?= !empty($user['first_name']) ? 'Hello, ' . h($user['first_name']) . '.' : 'Make today yours.' ?></h1>
        </div>
        <span class="daily-date"><?= h(formatDate($streakStatus['user_date'], 'D')) ?><br><?= h(formatDate($streakStatus['user_date'], 'M j')) ?></span>
    </header>
    <div class="daily-check-in">
        <div><h2><?= $moodEntry ? 'Your mood is logged' : 'How are you feeling?' ?></h2>
            <a href="/challenge/app/journal_history.php" <?= $journalInApp ? '' : 'hidden' ?>>Journal history</a>
        </div>
        <button class="btn btn-primary" type="button" onclick="showMoodModal()" id="dailyMoodAction"><?= $moodEntry ? 'Edit check-in' : 'Check in' ?></button>
    </div>
    <aside class="daily-reminder-offer" id="dailyReminderOffer" data-mood-logged="<?= $moodEntry && !$viewingYesterday ? 'true' : 'false' ?>" hidden>
        <a href="/challenge/app/settings/notifications.php#reminderSchedule">Set a daily reminder</a>
        <button class="btn btn-sm btn-secondary" type="button">Maybe later</button>
    </aside>
    <?php if (!empty($_SESSION['pending_invite_code'])): ?>
        <a class="btn btn-secondary daily-invite" href="/challenge/app/join.php?code=<?= h(rawurlencode($_SESSION['pending_invite_code'])) ?>">
            Review invitation to <?= h($_SESSION['pending_circle_name'] ?? 'your Circle') ?>
        </a>
    <?php endif; ?>
    <?php include __DIR__ . '/../includes/daily_focus.php'; ?>

    <?php if ($streakStatus['streak_paused']): ?>
        <p class="alert">Your streak is paused. <a href="/challenge/app/streaks.php">Manage your break</a></p>
    <?php endif; ?>
    <?php if ($streakStatus['streak_at_risk'] && !$streakStatus['is_today_completed']): ?>
        <div class="alert alert-warning streak-warning">
            <i data-lucide="alert-triangle" class="warning-icon"></i>
            <span><?= $challengeMode === 'easy'
                ? 'Your streak is at risk! Check in with at least one item before 1:00 AM.'
                : 'Your streak is at risk! Complete all items before midnight to keep it going.' ?></span>
            <span class="time-remaining">
                <?= sprintf('%02d:%02d:%02d', 
                    $streakStatus['time_remaining']['hours'],
                    $streakStatus['time_remaining']['minutes'],
                    $streakStatus['time_remaining']['seconds']
                ) ?> remaining
            </span>
        </div>
    <?php endif; ?>

    <?php
    // Persistent broken/lost/never-started banner. Always visible above the
    // checklist until the user either uses a repair or restarts the challenge.
    $showBrokenBanner = (
        $streakStatus['streak_broken']
        || $streakStatus['streak_lost']
        || !empty($streakStatus['never_started'])
    ) && !$streakStatus['is_today_completed'] && empty($streakStatus['never_started']);
    ?>
    <?php if ($showBrokenBanner): ?>
        <div class="streak-broken-banner" role="alert">
            <div class="streak-broken-banner__glyph">
                <i data-lucide="alert-octagon"></i>
            </div>
            <div class="streak-broken-banner__body">
                <?php if ($streakStatus['can_repair']): ?>
                    <h3 class="streak-broken-banner__title">Your streak is about to break</h3>
                    <p class="streak-broken-banner__message">
                        You missed <strong><?= formatDate($streakStatus['missed_date'], 'l, F j') ?></strong>.
                        Use a streak repair now to save your <?= $streakStatus['current_streak'] ?>-day streak,
                        or restart the challenge from Day 0.
                    </p>
                <?php elseif (!empty($streakStatus['never_started'])): ?>
                    <h3 class="streak-broken-banner__title">Your challenge hasn't started yet</h3>
                    <p class="streak-broken-banner__message">
                        It's been <strong><?= $streakStatus['days_missed'] ?> day<?= $streakStatus['days_missed'] === 1 ? '' : 's' ?></strong>
                        since you signed up and you haven't completed a day.
                        Restart to set today as Day 1, or <?= $challengeMode === 'easy' ? 'check at least one item' : 'complete all ' . $streakStatus['items_required'] . ' items' ?> below.
                    </p>
                <?php else: ?>
                    <h3 class="streak-broken-banner__title">Welcome back</h3>
                    <p class="streak-broken-banner__message">
                        You missed <?= $streakStatus['days_missed'] ?> day<?= $streakStatus['days_missed'] > 1 ? 's' : '' ?>
                        and your streak has reset.
                        <?php if ($streakStatus['streak_repairs'] > 0): ?>
                            Your <?= $streakStatus['streak_repairs'] ?> streak repair<?= $streakStatus['streak_repairs'] === 1 ? '' : 's' ?> can't cover this gap &mdash; restart to begin again.
                        <?php else: ?>
                            You have no streak repairs remaining &mdash; restart to begin again.
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <div class="streak-broken-banner__actions">
                    <?php if ($streakStatus['can_repair']): ?>
                        <form action="/challenge/api/streak_action.php" method="POST" class="streak-broken-banner__form">
                            <input type="hidden" name="action" value="repair">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i data-lucide="shield"></i> Use Streak Repair (<?= $streakStatus['streak_repairs'] ?> left)
                            </button>
                        </form>
                        <button type="button" class="btn btn-outline btn-lg" onclick="openRestartModeModal()">
                            <i data-lucide="refresh-cw"></i> Restart Instead
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary btn-lg" onclick="openRestartModeModal()">
                            <i data-lucide="refresh-cw"></i>
                            <?= !empty($streakStatus['never_started']) ? 'Start Fresh (Day 1)' : 'Restart My Challenge' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($milestoneCelebration): ?>
        <div class="milestone-banner" role="status">
            <div class="milestone-banner-icon"><i data-lucide="trophy"></i></div>
            <div class="milestone-banner-copy">
                <h3><?= h($milestoneCelebration['title']) ?></h3>
                <p><?= h($milestoneCelebration['message']) ?></p>
                <?php if (!empty($milestoneCelebration['prompt_intermediate'])): ?>
                    <button type="button" class="btn btn-primary btn-sm" onclick="openRestartModeModal('intermediate')">
                        Start Intermediate
                    </button>
                <?php endif; ?>
            </div>
            <form method="POST" class="milestone-banner-dismiss">
                <input type="hidden" name="action" value="dismiss_milestone">
                <input type="hidden" name="milestone_day" value="<?= (int) $milestoneCelebration['day'] ?>">
                <button type="submit" class="btn btn-sm btn-secondary">Dismiss</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Daily Checklist -->
    <div class="checklist-section" id="dailyRhythm">
        <h2 class="section-title"><?= $viewingYesterday ? "Yesterday's rhythm" : 'Your daily rhythm' ?></h2>
        <p class="section-date"><?= formatDate($streakStatus['user_date'], 'l, F j, Y') ?></p>

        <?php if ($checklistDateContext['can_log_yesterday']): ?>
            <nav class="checklist-date-picker" aria-label="Choose checklist date">
                <a class="btn btn-sm <?= $viewingYesterday ? 'btn-primary' : 'btn-outline' ?>"
                   href="/challenge/app/dashboard.php?date=<?= h($checklistDateContext['yesterday']) ?>">Yesterday</a>
                <a class="btn btn-sm <?= !$viewingYesterday ? 'btn-primary' : 'btn-outline' ?>"
                   href="/challenge/app/dashboard.php?date=<?= h($checklistDateContext['today']) ?>">Today</a>
            </nav>
            <p class="checklist-grace-note">
                <?= $viewingYesterday ? 'You can finish yesterday\'s checklist until 1:00 AM.' : 'Yesterday is still available until 1:00 AM.' ?>
            </p>
        <?php endif; ?>
        
        <!-- Countdown to the selected checklist deadline -->
        <div class="midnight-countdown" id="midnightCountdown" <?= $streakStatus['streak_paused'] ? 'hidden' : '' ?>>
            <i data-lucide="clock"></i>
            <span id="countdownText">
                <?= sprintf('%02d:%02d:%02d', 
                    $streakStatus['time_remaining']['hours'],
                    $streakStatus['time_remaining']['minutes'],
                    $streakStatus['time_remaining']['seconds']
                ) ?> until the <?= h($streakStatus['deadline_label'] ?? ($challengeMode === 'easy' ? '1:00 AM' : 'midnight')) ?> deadline
            </span>
        </div>

        <div class="checklist">
            <?php foreach ($checklist as $item): ?>
                <?php if ($item['item_type'] === 'water_tracker'): ?>
                    <!-- Water Tracker Item -->
                    <div class="checklist-item water-item <?= $item['completed'] ? 'completed' : '' ?>" data-item-id="<?= $item['id'] ?>">
                        <div class="item-icon"><i data-lucide="<?= $itemIcons[$item['icon']] ?? 'check' ?>"></i></div>
                        <div class="item-content">
                            <div class="item-header">
                                <span class="item-name"><?= h($item['name']) ?></span>
                                <span class="item-goal"><?= $waterProgress ?> / <?= $waterGoal ?> oz</span>
                            </div>
                            <div class="water-visual" data-water-percent="<?= (int) $waterPercent ?>">
                                <canvas id="waterSceneCanvas" class="water-scene-canvas" width="320" height="96" aria-hidden="true"></canvas>
                                <div class="water-progress-bar water-progress-bar--fallback">
                                    <div class="water-fill" style="width: <?= $waterPercent ?>%"></div>
                                </div>
                            </div>
                            <?php
                            $bottleOz = (int) ($user['water_bottle_oz'] ?? 24);
                            $bottlePresets = [16, 24, 32];
                            $isBottleCustom = !in_array($bottleOz, $bottlePresets, true);
                            ?>
                            <div class="water-controls">
                                <?php if ($isBottleCustom): ?>
                                    <button type="button" class="btn btn-sm btn-water" onclick="logWater(<?= $bottleOz ?>)">+<?= $bottleOz ?>oz (Bottle)</button>
                                <?php else: ?>
                                    <?php foreach ($bottlePresets as $preset): ?>
                                        <button type="button" class="btn btn-sm btn-water" onclick="logWater(<?= $preset ?>)">+<?= $preset ?>oz</button>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-water-custom" onclick="showWaterModal()">Custom</button>
                            </div>
                        </div>
                        <div class="item-check <?= $item['completed'] ? 'checked' : '' ?>">
                            <?php if ($item['completed']): ?><i data-lucide="check"></i><?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($item['item_type'] === 'mood_tracker'): ?>
                    <!-- Mood / Journal Item with Slider -->
                    <div class="checklist-item mood-item <?= $item['completed'] ? 'completed' : '' ?>" data-item-id="<?= $item['id'] ?>">
                        <div class="item-icon"><i data-lucide="<?= $itemIcons[$item['icon']] ?? 'check' ?>"></i></div>
                        <div class="item-content">
                            <div class="item-header">
                                <span class="item-name"><?= h($item['name']) ?></span>
                            </div>
                            <?php if ($moodEntry): ?>
                                <div class="mood-display-slider">
                                    <div class="mood-value-badge" style="--mood-color: <?= getMoodColor($moodEntry['mood_level']) ?>">
                                        <?= $moodEntry['mood_level'] ?>/10
                                    </div>
                                    <span class="mood-label"><?= getMoodLabel($moodEntry['mood_level']) ?></span>
                                </div>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-mood" onclick="showMoodModal()">
                                    <?= $journalInApp ? 'Log Mood & Journal' : 'Log Mood' ?>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="item-check <?= $item['completed'] ? 'checked' : '' ?>">
                            <?php if ($item['completed']): ?><i data-lucide="check"></i><?php endif; ?>
                        </div>
                    </div>
                <?php elseif ((int) $item['id'] === 3): ?>
                    <!-- Workout Item with Activity Selection -->
                    <div class="checklist-item workout-item <?= $item['completed'] ? 'completed' : '' ?>" data-item-id="<?= $item['id'] ?>">
                        <div class="item-icon"><i data-lucide="<?= $itemIcons[$item['icon']] ?? 'dumbbell' ?>"></i></div>
                        <div class="item-content">
                            <div class="item-header">
                                <span class="item-name"><?= h($item['name']) ?></span>
                                <span class="item-goal">30 min</span>
                            </div>
                            <?php if ($workoutEntry): ?>
                                <div class="workout-summary">
                                    <span><?= h($workoutLabel) ?></span>
                                    <button type="button" class="btn btn-sm btn-outline" onclick="showWorkoutModal()">Change</button>
                                </div>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-workout" onclick="showWorkoutModal()">
                                    Log Workout
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="item-check <?= $item['completed'] ? 'checked' : '' ?>">
                            <?php if ($item['completed']): ?><i data-lucide="check"></i><?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <label class="checklist-item checklist-checkbox <?= $item['completed'] ? 'completed' : '' ?>" data-item-id="<?= (int) $item['id'] ?>">
                        <input type="checkbox" class="checklist-checkbox__input" <?= $item['completed'] ? 'checked' : '' ?>
                               onchange="toggleItem(<?= (int) $item['id'] ?>, this)">
                        <span class="item-icon" aria-hidden="true"><i data-lucide="<?= $itemIcons[$item['icon']] ?? 'check' ?>"></i></span>
                        <span class="item-content"><span class="item-name"><?= h($item['name']) ?></span></span>
                        <span class="item-check <?= $item['completed'] ? 'checked' : '' ?>" aria-hidden="true">
                            <?php if ($item['completed']): ?><i data-lucide="check"></i><?php endif; ?>
                        </span>
                    </label>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Workout Modal -->
<div id="workoutModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Log Your 30-Minute Workout</h3>
            <button type="button" class="modal-close" onclick="closeModal('workoutModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="workoutType">What did you do?</label>
                <select id="workoutType" class="form-select" onchange="toggleCustomWorkout()">
                    <option value="">Select activity</option>
                    <?php foreach ($workoutOptions as $value => $label): ?>
                        <option value="<?= h($value) ?>" <?= $workoutEntry && $workoutEntry['workout_type'] === $value ? 'selected' : '' ?>>
                            <?= h($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" id="customWorkoutGroup" <?= $workoutEntry && $workoutEntry['workout_type'] === 'custom' ? '' : 'hidden' ?>>
                <label for="customWorkout">Custom activity</label>
                <input
                    type="text"
                    id="customWorkout"
                    class="form-input"
                    maxlength="100"
                    value="<?= h($workoutEntry['workout_custom'] ?? '') ?>"
                    placeholder="Example: pickleball, hiking, rowing"
                >
            </div>
            <input type="hidden" id="workoutDuration" value="<?= h((string) ($workoutEntry['duration_minutes'] ?? 30)) ?>">
            <p class="form-hint">This completes your 30-minute workout checklist item and adds the activity to today's journal stats.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('workoutModal')">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="submitWorkout()">Save Workout</button>
        </div>
    </div>
</div>

<!-- Water Modal -->
<div id="waterModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Log Water Intake</h3>
            <button type="button" class="modal-close" onclick="closeModal('waterModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="waterAmount">Amount (oz)</label>
                <input type="number" id="waterAmount" min="1" max="128" value="8" class="form-input">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('waterModal')">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="submitWater()">Add Water</button>
        </div>
    </div>
</div>

<!-- Mood Modal -->
<dialog id="moodModal" class="modal mood-dialog" aria-labelledby="moodModalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="moodModalTitle">How are you feeling today?</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('moodModal').close()" aria-label="Close mood check-in">&times;</button>
        </div>
        <div class="modal-body">
            <div class="mood-slider-container">
                <div class="mood-value-display" id="moodValueDisplay">5</div>
                <div class="mood-label-display" id="moodLabelDisplay">Neutral</div>
                <div class="mood-slider-wrapper">
                    <input type="range" 
                           id="moodSlider" 
                           name="mood" 
                           min="1" 
                           max="10" 
                           value="<?= (int) ($moodEntry['mood_level'] ?? 5) ?>"
                           aria-label="Mood from 1 to 10" autofocus
                           class="mood-slider"
                           oninput="updateMoodDisplay(this.value)">
                    <div class="mood-slider-labels">
                        <span>1</span>
                        <span>2</span>
                        <span>3</span>
                        <span>4</span>
                        <span>5</span>
                        <span>6</span>
                        <span>7</span>
                        <span>8</span>
                        <span>9</span>
                        <span>10</span>
                    </div>
                </div>
                <div class="mood-endpoints">
                    <span class="endpoint low">Low</span>
                    <span class="endpoint high">High</span>
                </div>
            </div>
            <div class="form-group" id="moodNotesGroup" hidden>
                <label for="moodNotes">Journal Entry</label>
                <button type="button" class="btn btn-secondary btn-block" id="openJournalFullscreenBtn" onclick="openJournalFullscreen()">
                    <i data-lucide="maximize-2"></i> Write full-screen
                </button>
                <textarea id="moodNotes" rows="3" class="form-textarea" placeholder="Tap Write full-screen to draft your entry..." readonly onclick="openJournalFullscreen()"><?= h($moodEntry['notes'] ?? '') ?></textarea>
            </div>
            <?php if (!$journalInApp): ?>
                <div class="external-journal-note">
                    <i data-lucide="book-open"></i>
                    <span>Log your mood here, then complete your written journal outside the app.</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('moodModal').close()">Cancel</button>
            <?php if ($journalInApp): ?><button type="button" class="btn btn-secondary" onclick="openJournalFullscreen()">Add a note</button><?php endif; ?>
            <button type="button" class="btn btn-primary" id="saveDailyMood" onclick="submitMood()">Save mood</button>
        </div>
    </div>
</dialog>

<!-- Full-screen journal composer (dashboard mood modal) -->
<dialog id="journalFullscreen" class="journal-fullscreen" aria-labelledby="journalFullscreenTitle">
    <div class="journal-fullscreen__bar">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closeJournalFullscreen()">Back</button>
        <span id="journalFullscreenTitle">Journal entry</span>
        <button type="button" class="btn btn-primary btn-sm" onclick="saveJournalFullscreen()">Save Entry</button>
    </div>
    <textarea id="journalFullscreenInput" class="journal-fullscreen__textarea" aria-label="Journal entry" placeholder="Write about your day, thoughts, gratitude, or anything you'd like to reflect on..."></textarea>
</dialog>

<!-- Day Complete Celebration -->
<dialog id="celebrationOverlay" class="celebration-overlay" aria-labelledby="celebrationTitle">
    <div class="celebration-content">
        <div class="celebration-icon"><i data-lucide="party-popper"></i></div>
        <h2 id="celebrationTitle">Day complete!</h2>
        <p id="celebrationCopy"><?= $challengeMode === 'easy'
            ? 'Today counts — you showed up. Keep building your path.'
            : 'You\'ve completed all ' . (int) $streakStatus['items_required'] . ' required items today!' ?></p>
        <div class="streak-update">
            <i data-lucide="flame" class="fire"></i>
            <span class="streak-number" id="newStreakNumber"></span>
            <span class="streak-text">Day Streak</span>
        </div>
        <form method="dialog"><button class="btn btn-primary" autofocus>Continue</button></form>
    </div>
</dialog>

<!-- Restart with mode selection -->
<div id="restartModeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Restart the 77-Day Challenge?</h3>
            <button type="button" class="modal-close" onclick="closeRestartModeModal()">&times;</button>
        </div>
        <form method="POST" action="/challenge/api/streak_action.php" id="restartModeForm">
            <input type="hidden" name="action" value="restart">
            <div class="modal-body">
                <p>This resets your streak to Day 0. Lifetime Calm Points and journal history stay.</p>
                <fieldset class="mode-select-fieldset">
                    <legend>Choose mode for this run</legend>
                    <label class="mode-radio">
                        <input type="radio" name="challenge_mode" value="easy" id="restartModeEasy">
                        <span><strong>Easy</strong> — 1+ items advances the day</span>
                    </label>
                    <label class="mode-radio">
                        <input type="radio" name="challenge_mode" value="intermediate" id="restartModeIntermediate" checked>
                        <span><strong>Intermediate</strong> — all items required</span>
                    </label>
                </fieldset>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeRestartModeModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">
                    <i data-lucide="refresh-cw"></i> Restart
                </button>
            </div>
        </form>
    </div>
</div>


<script>
const WATER_ITEM_ID = 1;
const WORKOUT_ITEM_ID = 3;
const MOOD_ITEM_ID = 4;
const CHECKLIST_DATE = <?= json_encode($selectedChecklistDate) ?>;
const JOURNAL_IN_APP = <?= $journalInApp ? 'true' : 'false' ?>;
const NEXT_MIDNIGHT_UTC = <?= json_encode($streakStatus['next_midnight_utc']) ?>;
const CHALLENGE_MODE = <?= json_encode($challengeMode) ?>;
const DEADLINE_LABEL = <?= json_encode($streakStatus['deadline_label'] ?? ($challengeMode === 'easy' ? '1:00 AM' : 'midnight')) ?>;
const ITEMS_REQUIRED = <?= (int) $itemsRequired ?>;

function openRestartModeModal(preselect) {
    const modal = document.getElementById('restartModeModal');
    if (!modal) return;
    const easy = document.getElementById('restartModeEasy');
    const mid = document.getElementById('restartModeIntermediate');
    if (preselect === 'easy' && easy) easy.checked = true;
    else if (preselect === 'intermediate' && mid) mid.checked = true;
    modal.classList.add('active');
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function closeRestartModeModal() {
    const modal = document.getElementById('restartModeModal');
    if (modal) modal.classList.remove('active');
}

function updatePartialDayStrip(streak) {
    const countEl = document.getElementById('partialDayCount');
    const hintEl = document.getElementById('partialDayHint');
    const strip = document.getElementById('partialDayStrip');
    const fill = strip ? strip.querySelector('.partial-day-strip__fill') : null;
    if (!streak || !countEl) return;
    const done = streak.items_completed || 0;
    const req = streak.items_required || ITEMS_REQUIRED;
    countEl.textContent = `${done} / ${req} done`;
    if (fill) fill.style.width = `${req ? Math.min(100, Math.round((done / req) * 100)) : 0}%`;
    const counts = !!streak.is_today_completed;
    if (strip) strip.classList.toggle('is-counting', counts);
    if (hintEl) {
        if (counts) {
            hintEl.textContent = CHALLENGE_MODE === 'easy'
                ? 'This day counts toward your 77.'
                : 'Full protocol complete for today.';
        } else if (CHALLENGE_MODE === 'easy') {
            hintEl.textContent = 'Check at least one item and this day will count.';
        } else {
            hintEl.textContent = 'Finish all required items for today to count.';
        }
    }
}

function updateChallengePath(streakDays) {
    const nodes = document.querySelectorAll('#challengePathTrack .path-node');
    const day = Math.min(77, streakDays || 0);
    nodes.forEach((node) => {
        const d = parseInt(node.dataset.day, 10);
        node.classList.toggle('filled', d <= day);
        node.classList.toggle('current', d === day);
    });
    const track = document.getElementById('challengePathTrack');
    const current = track ? track.querySelector('.path-node.current') : null;
    if (current && track) {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        current.scrollIntoView({ inline: 'center', block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
    }
}

// Mood labels for 1-10 scale
const moodLabels = {
    1: 'Very Low',
    2: 'Low',
    3: 'Below Average',
    4: 'Slightly Low',
    5: 'Neutral',
    6: 'Slightly Good',
    7: 'Good',
    8: 'Great',
    9: 'Excellent',
    10: 'Amazing'
};

const moodColors = {
    1: '#B45454',
    2: '#C4784A',
    3: '#C4924A',
    4: '#C4A35A',
    5: '#B8A46A',
    6: '#9A9A6A',
    7: '#7A9470',
    8: '#6B8F71',
    9: '#5A7F68',
    10: '#4A6F5C'
};

// Update mood display when slider changes
function updateMoodDisplay(value) {
    const valueDisplay = document.getElementById('moodValueDisplay');
    const labelDisplay = document.getElementById('moodLabelDisplay');
    const slider = document.getElementById('moodSlider');
    const color = moodColors[value] || '#C4A35A';
    
    valueDisplay.textContent = value;
    labelDisplay.textContent = moodLabels[value] || 'Neutral';
    valueDisplay.style.setProperty('--mood-color', color);
    valueDisplay.style.background = color;
    if (slider) {
        slider.style.setProperty('--mood-color', color);
    }
}

function showWorkoutModal() {
    document.getElementById('workoutModal').classList.add('active');
    toggleCustomWorkout();
}

function toggleCustomWorkout() {
    const workoutType = document.getElementById('workoutType');
    const customGroup = document.getElementById('customWorkoutGroup');
    if (!workoutType || !customGroup) return;

    customGroup.hidden = workoutType.value !== 'custom';
}

async function submitWorkout() {
    const workoutType = document.getElementById('workoutType').value;
    const customWorkout = document.getElementById('customWorkout').value.trim();
    const durationMinutes = parseInt(document.getElementById('workoutDuration').value, 10) || 30;

    if (!workoutType) {
        showFlash('error', 'Choose a workout type');
        return;
    }

    if (workoutType === 'custom' && !customWorkout) {
        showFlash('error', 'Enter your custom workout');
        return;
    }

    try {
        const response = await fetch('/challenge/api/workout_log.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                workout_type: workoutType,
                workout_custom: customWorkout,
                duration_minutes: durationMinutes,
                user_date: CHECKLIST_DATE
            })
        });

        const data = await response.json();

        if (data.success) {
            updateWorkoutUI(data);
            updateUI(data);
            closeModal('workoutModal');
        } else {
            showFlash('error', data.error || 'Failed to save workout');
        }
    } catch (error) {
        console.error('Error:', error);
        showFlash('error', 'Failed to save workout');
    }
}

// Toggle regular checklist item
async function toggleItem(itemId, input) {
    const checked = input.checked;
    const item = input.closest('.checklist-item');
    if (item.getAttribute('aria-busy') === 'true') {
        input.checked = !checked;
        return;
    }
    item.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch('/challenge/api/toggle_item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ item_id: itemId, checked: checked, user_date: CHECKLIST_DATE })
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateUI(data);
            if (checked && !document.getElementById('celebrationOverlay').open) showChecklistUndo(itemId, input);
        } else {
            input.checked = item.classList.contains('completed');
            showFlash('error', data.error || 'Failed to update item');
        }
    } catch (error) {
        console.error('Error:', error);
        input.checked = item.classList.contains('completed');
        showFlash('error', 'Failed to update item');
    } finally {
        item.removeAttribute('aria-busy');
    }
}

function showChecklistUndo(itemId, input) {
    document.querySelector('.kinto-toast')?.remove();
    const toast = document.createElement('div');
    toast.className = 'kinto-toast checklist-undo';
    const status = document.createElement('span');
    status.setAttribute('role', 'status');
    status.textContent = 'Task checked';
    const undo = document.createElement('button');
    undo.type = 'button';
    undo.textContent = 'Undo';
    undo.addEventListener('click', () => {
        input.checked = false;
        input.focus({preventScroll: true});
        toast.remove();
        toggleItem(itemId, input);
    });
    toast.append(status, undo);
    document.body.appendChild(toast);
    setTimeout(() => {
        if (toast.contains(document.activeElement)) {
            toast.addEventListener('focusout', () => toast.remove(), {once: true});
        } else {
            toast.remove();
        }
    }, 12000);
}

// Log water intake
async function logWater(amount) {
    try {
        const response = await fetch('/challenge/api/water_log.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ amount: amount, user_date: CHECKLIST_DATE })
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateWaterUI(data);
            updateUI(data);
        } else {
            showFlash('error', data.error || 'Failed to log water');
        }
    } catch (error) {
        console.error('Error:', error);
        showFlash('error', 'Failed to log water');
    }
}

// Show water modal
function showWaterModal() {
    document.getElementById('waterModal').classList.add('active');
}

// Submit custom water amount
function submitWater() {
    const amount = parseInt(document.getElementById('waterAmount').value);
    if (amount > 0 && amount <= 128) {
        logWater(amount);
        closeModal('waterModal');
    }
}

// Show mood modal
function showMoodModal() {
    const dialog = document.getElementById('moodModal');
    if (!dialog.open) {
        const trigger = document.activeElement;
        dialog.addEventListener('close', () => {
            const fallback = document.getElementById('dailyMoodAction');
            (trigger instanceof HTMLElement && trigger !== document.body ? trigger : fallback)?.focus({preventScroll: true});
        }, {once: true});
        dialog.showModal();
    }
    const slider = document.getElementById('moodSlider');
    if (slider) {
        updateMoodDisplay(slider.value);
        requestAnimationFrame(() => {
            if (dialog.open) slider.focus({preventScroll: true});
        });
    }
}

let journalFullscreenReturnFocus = null;

function openJournalFullscreen() {
    const source = document.getElementById('moodNotes');
    const overlay = document.getElementById('journalFullscreen');
    const input = document.getElementById('journalFullscreenInput');
    if (!source || !overlay || !input) return;
    journalFullscreenReturnFocus = document.activeElement;
    input.value = source.value || '';
    if (!overlay.open) overlay.showModal();
    document.body.classList.add('journal-fullscreen-open');
    setTimeout(() => input.focus(), 50);
}

function closeJournalFullscreen() {
    const source = document.getElementById('moodNotes');
    const overlay = document.getElementById('journalFullscreen');
    const input = document.getElementById('journalFullscreenInput');
    if (source && input) source.value = input.value;
    if (overlay?.open) overlay.close();
    document.body.classList.remove('journal-fullscreen-open');
    if (journalFullscreenReturnFocus instanceof HTMLElement) {
        journalFullscreenReturnFocus.focus();
    }
}

function saveJournalFullscreen() {
    const source = document.getElementById('moodNotes');
    const input = document.getElementById('journalFullscreenInput');
    if (source && input) source.value = input.value;
    closeJournalFullscreen();
    submitMood();
}

document.addEventListener('keydown', function(event) {
    const overlay = document.getElementById('journalFullscreen');
    if (!overlay?.open) return;
    if (event.key === 'Escape') {
        event.preventDefault();
        closeJournalFullscreen();
        return;
    }
    if (event.key !== 'Tab') return;
    const focusable = Array.from(overlay.querySelectorAll('button:not([disabled]), textarea:not([disabled])'));
    if (focusable.length === 0) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

// Submit mood entry
async function submitMood() {
    const moodSlider = document.getElementById('moodSlider');
    const notesField = document.getElementById('moodNotes');
    const fullscreenInput = document.getElementById('journalFullscreenInput');
    if (notesField && fullscreenInput && document.getElementById('journalFullscreen')?.open) {
        notesField.value = fullscreenInput.value;
        closeJournalFullscreen();
    }
    const notes = notesField ? notesField.value.trim() : '';
    
    const moodLevel = parseInt(moodSlider.value);

    if (submitMood.pending) return;
    submitMood.pending = true;
    const button = document.getElementById('saveDailyMood');
    button.disabled = true;
    button.textContent = 'Saving…';
    try {
        const response = await fetch('/challenge/api/mood_entry.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ 
                mood_level: moodLevel,
                notes: notes,
                external_journal: !JOURNAL_IN_APP,
                user_date: CHECKLIST_DATE
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('moodModal').close();
            const action = document.getElementById('dailyMoodAction');
            action.textContent = 'Edit check-in';
            action.closest('.daily-check-in').querySelector('h2').textContent = 'Your mood is logged';
            action.focus({preventScroll: true});
            document.dispatchEvent(new Event('kinto:mood-saved'));
            const item = document.querySelector('.mood-item');
            if (item) {
                item.classList.add('completed');
                const check = item.querySelector('.item-check');
                check.classList.add('checked');
                check.innerHTML = '<i data-lucide="check"></i>';
                const content = item.querySelector('.item-content');
                content.querySelector('.btn-mood')?.remove();
                let summary = content.querySelector('.mood-display-slider');
                if (!summary) {
                    summary = document.createElement('div');
                    summary.className = 'mood-display-slider';
                    content.appendChild(summary);
                }
                summary.textContent = moodLevel + '/10 · ' + moodLabels[moodLevel];
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            updateUI(data);
        } else {
            showFlash('error', data.error || 'Failed to save mood');
        }
    } catch (error) {
        console.error('Error:', error);
        showFlash('error', 'Could not save your mood. Try again when connected.');
    } finally {
        submitMood.pending = false;
        button.disabled = false;
        button.textContent = 'Save mood';
    }
}

// Close modal
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal instanceof HTMLDialogElement && modal.open) modal.close();
    else modal.classList.remove('active');
}

// Update water UI
function updateWaterUI(data) {
    const waterItem = document.querySelector('.water-item');
    if (!waterItem) return;
    const goalSpan = waterItem.querySelector('.item-goal');
    const fillBar = waterItem.querySelector('.water-fill');
    const visual = waterItem.querySelector('.water-visual');
    
    if (goalSpan) goalSpan.textContent = `${data.water_progress} / ${data.water_goal} oz`;
    if (fillBar) fillBar.style.width = `${data.water_percent}%`;
    if (visual) visual.dataset.waterPercent = String(data.water_percent);
    if (window.WaterScene && typeof window.WaterScene.setLevel === 'function') {
        window.WaterScene.setLevel(data.water_percent, true);
    }
    
    if (data.water_complete) {
        waterItem.classList.add('completed');
        const check = waterItem.querySelector('.item-check');
        if (check) {
            check.classList.add('checked');
            check.innerHTML = '<i data-lucide="check"></i>';
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
    }
}

function updateWorkoutUI(data) {
    const workoutItem = document.querySelector('.workout-item');
    if (!workoutItem || !data.workout) return;

    workoutItem.classList.add('completed');
    const check = workoutItem.querySelector('.item-check');
    if (check) {
        check.classList.add('checked');
        check.innerHTML = '<i data-lucide="check"></i>';
    }

    const content = workoutItem.querySelector('.item-content');
    const header = content ? content.querySelector('.item-header') : null;
    if (content && header) {
        const existingSummary = content.querySelector('.workout-summary');
        const existingButton = content.querySelector('.btn-workout');
        if (existingSummary) existingSummary.remove();
        if (existingButton) existingButton.remove();

        header.insertAdjacentHTML('afterend', `
            <div class="workout-summary">
                <span>${escapeHtml(data.workout.label)}</span>
                <button type="button" class="btn btn-sm btn-outline" onclick="showWorkoutModal()">Change</button>
            </div>
        `);
    }

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Update UI after changes
function updateUI(data) {
    if (!data || !data.streak) return;

    const streakCount = document.querySelector('.streak-count');
    if (streakCount) streakCount.textContent = data.streak.current_streak;
    const repairsEl = document.getElementById('streakRepairsTotal');
    if (repairsEl) repairsEl.textContent = data.streak.streak_repairs;

    const pathDay = Math.min(77, data.streak.current_streak || 0);
    const percent = Math.round(pathDay / 77 * 100);
    document.getElementById('dailyPathDay').textContent = pathDay;
    document.getElementById('dailyPathFill').style.width = percent + '%';
    document.getElementById('dailyPathFill').parentElement.parentElement.setAttribute('aria-label', percent + ' percent complete');
    document.getElementById('dailyPathPercent').textContent = percent + '% complete';
    document.getElementById('dailyProgressText').textContent = data.streak.items_completed + '/' + data.streak.items_required + ' complete today';

    updatePartialDayStrip(data.streak);
    updateChallengePath(data.streak.current_streak);
    
    // Update progress
    const progressRing = document.querySelector('.progress-ring');
    if (progressRing) {
        const progress = Math.round((data.streak.items_completed / data.streak.items_required) * 100);
        progressRing.dataset.progress = progress;
        const pt = progressRing.querySelector('.progress-text');
        if (pt) {
            pt.textContent = `${data.streak.items_completed}/${data.streak.items_required}`;
        }
    }
    
    // Update item UI
    if (data.item_id) {
        const item = document.querySelector(`[data-item-id="${data.item_id}"]`);
        if (item && !item.classList.contains('water-item') && !item.classList.contains('mood-item') && !item.classList.contains('workout-item')) {
            if (data.checked) {
                item.classList.add('completed');
                item.querySelector('.item-check').classList.add('checked');
                item.querySelector('.item-check').innerHTML = '<i data-lucide="check"></i>';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
                item.querySelector('input[type=checkbox]').checked = true;
            } else {
                item.classList.remove('completed');
                item.querySelector('.item-check').classList.remove('checked');
                item.querySelector('.item-check').innerHTML = '';
                item.querySelector('input[type=checkbox]').checked = false;
            }
        }
    }
    
    // Show celebration if day just completed
    if (data.day_just_completed) {
        if ([7, 30, 77].includes(Number(data.streak.current_streak))) {
            showCelebration(data.streak.current_streak);
        } else {
            showFlash('success', 'Today counts. You made time for yourself.');
        }
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

// Show celebration overlay
function showCelebration(streak) {
    document.getElementById('newStreakNumber').textContent = streak;
    const overlay = document.getElementById('celebrationOverlay');
    if (!overlay.open) overlay.showModal();
}

// Close modal on outside click
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.remove('active');
        }
    });
});

// Live countdown to the selected checklist deadline
function startMidnightCountdown() {
    const countdownEl = document.getElementById('countdownText');
    if (!countdownEl) return;
    const midnight = new Date(NEXT_MIDNIGHT_UTC);
    
    function updateCountdown() {
        const now = new Date();
        const diff = midnight - now;
        
        if (diff <= 0) {
            // Midnight reached, refresh the page
            location.reload();
            return;
        }
        
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);
        
        const timeStr = String(hours).padStart(2, '0') + ':' + 
                       String(minutes).padStart(2, '0') + ':' + 
                       String(seconds).padStart(2, '0');
        
        countdownEl.textContent = timeStr + ' until the ' + DEADLINE_LABEL + ' deadline';
    }
    
    updateCountdown();
    setInterval(updateCountdown, 1000);
}

startMidnightCountdown();

// Initialize mood display
if (document.getElementById('moodSlider')) {
    updateMoodDisplay(document.getElementById('moodSlider').value);
}

// Initialize Lucide icons for modal
if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
</script>
<script type="importmap">
{
  "imports": {
    "three": "https://unpkg.com/three@0.160.0/build/three.module.js"
  }
}
</script>
<script type="module" src="<?= h(assetUrl('/challenge/assets/js/water-scene.js')) ?>"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
