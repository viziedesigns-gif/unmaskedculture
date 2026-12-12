<?php
/**
 * Header Template
 * Kinto App
 */

require_once __DIR__ . '/auth.php';

$currentUser = isLoggedIn() ? getCurrentUser() : null;
$pageTitle = $pageTitle ?? 'Kinto';
$bodyClass = $bodyClass ?? '';
$hideNav = $hideNav ?? false;
$showBottomNav = !$hideNav && isLoggedIn() && $currentUser && ($currentUser['onboarding_completed'] ?? false);
if (!headers_sent()) {
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="application-name" content="Kinto">
    <meta name="description" content="Kinto — Heal. Grow. Become. Daily check-ins, journaling, insights, and community support.">
    <meta name="theme-color" content="#F5F0E8">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Kinto">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title><?= h($pageTitle) ?> | Kinto</title>
    <?php include __DIR__ . '/favicon.php'; ?>
    <link rel="preload" href="/challenge/assets/fonts/manrope-variable.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= h(assetUrl('/challenge/assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= h(assetUrl('/challenge/assets/css/app-ui.css')) ?>">
    <?php if (in_array(basename($_SERVER['PHP_SELF']), ['jar.php', 'jar_history.php'], true)): ?>
        <link rel="stylesheet" href="<?= h(assetUrl('/challenge/assets/css/jar.css')) ?>">
    <?php endif; ?>
    <script>
        try {
            if (!sessionStorage.getItem('kintoSplashSeen')) {
                document.documentElement.classList.add('splash-pending');
            }
        } catch (error) {
            document.documentElement.classList.add('splash-pending');
        }
        window.setTimeout(function () {
            document.documentElement.classList.remove('splash-pending');
            document.getElementById('app-splash')?.remove();
        }, 4500);
    </script>
    <script src="<?= h(assetUrl('/challenge/assets/vendor/lucide/lucide-1.88.0.min.js')) ?>"></script>
    <script src="<?= h(assetUrl('/challenge/assets/js/app.js')) ?>" defer></script>
    <script src="<?= h(assetUrl('/challenge/assets/js/app-ui.js')) ?>" defer></script>
    <script src="<?= h(assetUrl('/challenge/assets/js/checklist-widget.js')) ?>" defer></script>
    <script src="<?= h(assetUrl('/challenge/assets/js/reminders.js')) ?>" defer></script>
    <script src="<?= h(assetUrl('/challenge/assets/js/podcast-player.js')) ?>" defer></script>
</head>
<body class="kinto-app <?= h($bodyClass) ?> <?= $showBottomNav ? 'has-bottom-nav' : '' ?>" data-kinto-signed-in="<?= $currentUser ? '1' : '0' ?>">
    <?php include __DIR__ . '/reminder_context.php'; ?>
    <div class="app-splash" id="app-splash" role="status" aria-label="Loading Kinto">
        <canvas class="app-splash__water" id="app-splash-water" aria-hidden="true"></canvas>
        <div class="app-splash__brand">
            <img class="app-splash__logo" src="<?= h(faviconUrl('kinto-app-icon-512.png')) ?>" alt="" aria-hidden="true">
            <span class="app-splash__wordmark">Kinto</span>
            <span class="app-splash__tagline">Heal. Grow. Become.</span>
        </div>
    </div>
    <?php if ($showBottomNav): ?>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <a href="/challenge/app/dashboard.php" class="mobile-brand" aria-label="Kinto home">
            <img class="mobile-brand__icon" src="<?= h(faviconUrl('kinto-app-icon-192.png')) ?>" alt="" aria-hidden="true">
            <span class="mobile-brand__text">
                <span class="mobile-brand__name">Kinto</span>
                <span class="mobile-brand__tagline">Your daily space</span>
            </span>
        </a>
        <?php if (isset($streakStatus) && basename($_SERVER['PHP_SELF']) === 'dashboard.php'): ?>
        <a href="/challenge/app/streaks.php" class="mobile-header__streak" aria-label="Open streak calendar">
            <i data-lucide="flame" aria-hidden="true"></i>
            <strong class="streak-count"><?= (int) $streakStatus['current_streak'] ?></strong>
            <span>day streak</span>
        </a>
        <?php elseif (basename($_SERVER['PHP_SELF']) === 'jar.php'): ?>
        <a class="jar-history-open" href="/challenge/app/jar_history.php"><i data-lucide="history" aria-hidden="true"></i>History</a>
        <?php elseif (basename($_SERVER['PHP_SELF']) === 'jar_history.php'): ?>
        <a class="jar-history-open" href="/challenge/app/jar.php"><i data-lucide="chevron-left" aria-hidden="true"></i>Your Jar</a>
        <?php else: ?>
        <a href="/challenge/app/settings/notifications.php" class="mobile-header__settings" aria-label="Reminder settings">
            <i data-lucide="bell"></i>
        </a>
        <?php endif; ?>
    </header>
    <?php endif; ?>

    <?php
    // Display flash messages
    $flash = getFlash();
    if ($flash):
    ?>
    <div class="flash-message flash-<?= h($flash['type']) ?>">
        <span class="flash-text"><?= h($flash['message']) ?></span>
        <button class="flash-close" onclick="this.parentElement.remove()">&times;</button>
    </div>
    <?php endif; ?>

    <main class="main-content">
