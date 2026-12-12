<?php
/** Kinto Jar — private notes and encouragement from your Circle. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jar_service.php';
requireOnboarding();

$user = getCurrentUser();
$userId = (int) getCurrentUserId();
$entryCount = getJarEntryCount($userId);
$visualTypes = getJarVisualTypes($userId, 18);
$unreadCount = getUnreadJarCount($userId);
$types = jarEntryTypes();
$csrf = jarCsrfToken();
markJarSeen($userId);

$pageTitle = 'Jar';
$bodyClass = 'jar-page-body jar-home';
include __DIR__ . '/../includes/header.php';
?>
<div id="jarPage" data-entry-count="<?= $entryCount ?>" data-entry-types="<?= h((string) json_encode($visualTypes)) ?>"
     data-csrf="<?= h($csrf) ?>" data-day="<?= h(computeUserDate($user['timezone'] ?? DEFAULT_TIMEZONE)) ?>">
    <div class="keepsake">
        <header class="keepsake-title">
            <h1>Your Jar</h1>
            <p id="jarCountLine" aria-live="polite">
                <span id="jarEntryCount"><?= $entryCount ? $entryCount . ($entryCount === 1 ? ' note saved' : ' notes saved') : 'A home for small joys' ?></span>
            </p>
        </header>
        <button id="jarObject" class="vessel" type="button" aria-label="<?= $entryCount ? 'Pull a random note' : 'Write your first note' ?>">
            <?php include __DIR__ . '/../includes/jar_art.php'; ?>
        </button>
        <section class="keepsake-tools" aria-label="Your notes">
            <?php if ($unreadCount): ?>
                <a class="jar-unread" href="/challenge/app/jar_history.php"><i data-lucide="mail"></i><?= $unreadCount ?> new <?= $unreadCount === 1 ? 'note' : 'notes' ?> from your Circle <i data-lucide="chevron-right"></i></a>
            <?php endif; ?>
            <p id="jarWelcome" <?= $entryCount ? 'hidden' : '' ?>>Save a memory, a kind word, or a little win. Pull one out whenever you need it.</p>
            <div class="keepsake-actions">
                <button type="button" class="jar-action primary" id="jarWriteButton"><i data-lucide="feather"></i><span><?= $entryCount ? 'Write a note' : 'Write your first note' ?></span></button>
                <button type="button" class="jar-action" id="jarPullButton" <?= $entryCount ? '' : 'hidden' ?>><i data-lucide="shuffle"></i><span>Pull a note</span></button>
            </div>
            <p class="jar-cycle" id="jarCycle" <?= $entryCount < 2 ? 'hidden' : '' ?>>You’ll see every note before one repeats.</p>
            <p class="jar-feedback" id="jarFeedback" role="status" aria-live="polite"></p>
            <div class="jar-inspiration">
                <button type="button" id="jarPrompt" aria-haspopup="dialog">
                    <span class="jar-kicker"><i data-lucide="sparkles"></i> A little inspiration</span>
                    <span id="jarPromptText" aria-live="polite"></span>
                </button>
                <button type="button" id="jarNextPrompt" class="jar-icon" aria-label="Try another prompt"><i data-lucide="refresh-cw"></i></button>
            </div>
        </section>
    </div>

    <dialog id="jarCompose" class="jar-paper" aria-labelledby="jarComposeTitle">
        <form id="jarAddForm">
            <header>
                <h2 id="jarComposeTitle">Write a note</h2>
                <button type="button" class="jar-icon" data-close aria-label="Close and keep draft on this page"><i data-lucide="x"></i></button>
            </header>
            <p id="jarQuestion" hidden></p>
            <label class="visually-hidden" for="jarMessage">Your note</label>
            <textarea id="jarMessage" maxlength="600" rows="5" autofocus required placeholder="What would you like to remember?" aria-describedby="jarFormStatus"></textarea>
            <div class="paper-meta"><span><i data-lucide="lock-keyhole"></i> Only you can read this</span><span><span id="jarCharacterCount">0</span> / 600</span></div>
            <fieldset>
                <legend>Note type</legend>
                <div class="jar-types">
                    <?php foreach ($types as $value => $label): ?>
                        <label data-paper="<?= h($value) ?>"><input type="radio" name="entry_type" value="<?= h($value) ?>" <?= $value === 'general' ? 'checked' : '' ?>><span><?= h($label) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <p id="jarFormStatus" role="status"></p>
            <button type="submit" class="jar-action primary"><i data-lucide="arrow-down-to-line"></i><span>Save to Jar</span></button>
        </form>
    </dialog>

    <dialog id="jarRevealModal" class="jar-paper" aria-labelledby="jarRevealType" aria-describedby="jarRevealMessage">
        <article id="jarUnfoldedNote">
            <header>
                <h2 class="jar-kicker" id="jarRevealType"></h2>
                <button type="button" data-close class="jar-icon" aria-label="Close note"><i data-lucide="x"></i></button>
            </header>
            <blockquote id="jarRevealMessage"></blockquote>
            <div class="jar-signature"><span id="jarRevealAuthor"></span><time id="jarRevealDate"></time></div>
            <button type="button" data-close class="jar-action primary" id="jarReturnButton"><i data-lucide="undo-2"></i>Return to Jar</button>
        </article>
    </dialog>
</div>
<script type="module" src="<?= h(assetUrl('/challenge/assets/js/jar-scene.js')) ?>"></script>
<script type="module" src="<?= h(assetUrl('/challenge/assets/js/jar-page.js')) ?>"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
