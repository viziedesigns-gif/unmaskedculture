<?php
if (!defined('SESSION_NAME')) { http_response_code(404); exit; }

function openSetup(string $title, int $start, int $total = 8, bool $tour = false): void {
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f7f4ec">
    <title><?= h($title) ?> | Kinto</title>
    <?php include __DIR__ . '/../includes/favicon.php'; ?>
    <link rel="preload" href="/challenge/assets/fonts/manrope-variable.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= h(assetUrl('/challenge/assets/css/onboarding.css')) ?>">
    <script defer src="<?= h(assetUrl('/challenge/assets/vendor/lucide/lucide-1.88.0.min.js')) ?>"></script>
    <script defer src="<?= h(assetUrl('/challenge/assets/js/profile-photo.js')) ?>"></script>
    <script defer src="<?= h(assetUrl('/challenge/assets/js/onboarding.js')) ?>"></script>
</head>
<body>
<main class="setup <?= $tour ? 'tour' : '' ?>" data-start="<?= $start ?>" data-total="<?= $total ?>">
    <header>
        <div class="mast">
            <span class="brand"><img src="/challenge/assets/kinto-favicon/kinto-app-icon-192.png" width="34" height="34" alt="">Kinto</span>
            <span class="counter" aria-live="polite"><?= $tour ? 'Daily tour' : 'Account setup' ?> &nbsp; <b id="stepNumber"><?= $start ?></b> / <?= $total ?></span>
        </div>
        <div class="track" role="progressbar" aria-label="<?= h($title) ?>" aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $start ?>">
            <div style="width:<?= 100 * $start / $total ?>%"><span><i data-lucide="sprout"></i></span></div>
        </div>
    </header>
<?php
}

function setupActions(string $last, bool $tour = false): void {
    ?>
    <div class="actions">
        <button type="button" id="back" hidden aria-label="Back"><i data-lucide="arrow-left"></i></button>
        <button type="submit" id="next" data-last="<?= h($last) ?>"><span><?= h($last) ?></span><i data-lucide="arrow-right"></i></button>
    </div>
    <?php if ($tour): ?>
        <button class="quiet" type="submit" name="skip" value="1">Skip tour</button>
    <?php endif;
}
