<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/layout.php';
requireLogin();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$user = getCurrentUser();
$userId = getCurrentUserId();
if ($user['onboarding_completed']) redirect('/challenge/app/dashboard.php');
if (empty($user['primary_goal'])) redirect('/challenge/onboarding/step1.php');

$csrf = $_SESSION['tour_csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$items = getTodayChecklist($userId);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $error = 'Your session expired. Please try again.';
    } elseif (updateUserProfile($userId, ['onboarding_completed' => 1])) {
        unset($_SESSION['tour_csrf'], $_SESSION['setup_circle_id']);
        redirect('/challenge/app/dashboard.php');
    } else {
        $error = 'We couldn’t save your progress. Please try again.';
    }
}
$circle = empty($_SESSION['setup_circle_id']) ? null : dbFetchOne(
    'SELECT name, invite_code FROM inner_circles WHERE id = ? AND created_by = ? AND invite_expires_at > UTC_TIMESTAMP()',
    [$_SESSION['setup_circle_id'], $userId]
);
$guides = [
    'water' => ['droplets', 'Log a glass or a bottle as you go. The water bar fills with each entry.',
        'In a study of young women, even mild dehydration affected mood and concentration.', 'Armstrong et al. · 2012', 'https://pubmed.ncbi.nlm.nih.gov/22190027/'],
    'book' => ['book-open', 'Read a chapter. Pick one line to carry into your day, then check it off.',
        'The psalmist compares God’s word to a lamp that lights the next step.', 'Psalm 119:105'],
    'fitness' => ['dumbbell', 'Choose movement that works for you. After 30 minutes, record your activity.',
        'A review of clinical trials found that walking, yoga and strength training can ease symptoms of depression.', 'Noetel et al. · BMJ, 2024', 'https://www.bmj.com/content/384/bmj-2023-075847'],
    'journal' => ['pen-line', 'Choose your mood. Add a private note if you like, or save just the check-in.',
        'Naming emotions changed how the brain responded to upsetting images in a lab study.', 'Lieberman et al. · 2007', 'https://pubmed.ncbi.nlm.nih.gov/17576282/'],
    'heart' => ['heart', 'Send a quick “Thinking of you” or ask a friend how they’re doing. Mark it done when you reach out.',
        'Paul invites us to encourage each other and build one another up.', '1 Thessalonians 5:11'],
    'no-food' => ['utensils', 'Plan a simple meal for a busy moment. Check this off after a day without fast food.',
        'People who planned meals reported eating a wider variety of foods in a large French study.', 'Ducrot et al. · 2017', 'https://pubmed.ncbi.nlm.nih.gov/28153017/'],
    'no-drink' => ['cup-soda', 'Try sparkling water with a squeeze of citrus. Mark this done after a soda-free day.',
        'In the CHOICE trial, adults cut calories from drinks by switching to water or other calorie-free options.', 'Tate et al. · 2012', 'https://pubmed.ncbi.nlm.nih.gov/22301929/'],
];
openSetup('Meet your Daily checklist', 1, max(1, count($items)), true);
?>
<form method="post" id="tourForm">
    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
    <?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($circle): ?>
        <aside class="invite">
            <div><strong><?= h($circle['name']) ?> is ready</strong><small>Invite link · 7 days</small></div>
            <input hidden type="text" aria-label="Invitation link" readonly value="<?= h(rtrim(SITE_URL, '/') . '/challenge/app/join.php?code=' . rawurlencode($circle['invite_code'])) ?>">
            <button type="button" id="copyLink"><i data-lucide="copy"></i><span aria-live="polite">Copy link</span></button>
        </aside>
    <?php endif; ?>
    <?php foreach ($items as $i => $item):
        $guide = $guides[$item['icon']] ?? ['check', $item['description'], 'A little at a time, keep doing good.', 'Galatians 6:9'];
        ?>
        <section>
            <div class="emblem"><i data-lucide="<?= h($guide[0]) ?>"></i></div>
            <small class="eyebrow"><?= !$i ? 'Meet your Daily checklist' : ($i === count($items) - 1 ? 'One last habit' : 'Your Daily checklist') ?></small>
            <h1><?= h($item['name']) ?></h1>
            <p><?= h($guide[1]) ?></p>
            <div class="why">
                <strong><i data-lucide="<?= isset($guide[4]) ? 'telescope' : 'book-open-text' ?>"></i>Why it matters</strong>
                <p><?= h($guide[2]) ?></p>
                <?php if (isset($guide[4])): ?>
                    <a target="_blank" rel="noreferrer noopener" href="<?= h($guide[4]) ?>"><?= h($guide[3]) ?> <i data-lucide="arrow-up-right"></i></a>
                <?php else: ?>
                    <cite><?= h($guide[3]) ?></cite>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <?php if (!$items): ?><section><h1>Welcome to Daily</h1><p>Your space for daily check-ins is ready.</p></section><?php endif; ?>
    <?php setupActions('Go to Daily', true); ?>
</form>
</main>
</body>
</html>
