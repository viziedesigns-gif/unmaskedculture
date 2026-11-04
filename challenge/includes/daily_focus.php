<?php
$pathDay = min(77, (int) $streakStatus['current_streak']);
$progressPercent = round(($pathDay / 77) * 100);
?>
    <section class="path-overview-card daily-path-summary">
        <div>
            <p class="profile-kicker"><?= $challengeMode === 'easy' ? 'Easy Challenge' : 'Intermediate Challenge' ?></p>
            <h2>Day <span id="dailyPathDay"><?= $pathDay ?></span> of 77</h2>
        </div>
        <div class="path-overview-progress" aria-label="<?= $progressPercent ?> percent complete">
            <div class="progress-track">
                <div id="dailyPathFill" class="progress-fill-large" style="width: <?= $progressPercent ?>%"></div>
            </div>
            <span id="dailyPathPercent"><?= $progressPercent ?>% complete</span>
        </div>
    </section>

<div class="daily-summary">
    <span id="dailyProgressText" role="status" aria-live="polite"><?= (int) $itemsDone ?>/<?= (int) $itemsRequired ?> complete today</span>
    <a href="/challenge/app/streaks.php"><i data-lucide="shield-check" aria-hidden="true"></i><span id="streakRepairsTotal"><?= (int) $streakStatus['streak_repairs'] ?></span> streak repairs</a>
</div>
