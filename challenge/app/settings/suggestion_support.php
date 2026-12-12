<?php
$pageTitle = 'Help & Feedback';
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/settings_layout.php';
require_once __DIR__ . '/../../includes/feedback_options.php';

if (empty($_SESSION['feedback_csrf_token'])) {
    $_SESSION['feedback_csrf_token'] = bin2hex(random_bytes(32));
}

$feedbackCsrfToken = $_SESSION['feedback_csrf_token'];
$email = trim((string) ($user['email'] ?? ''));
$draft = $_SESSION['feedback_draft'] ?? [];
if (is_string($draft)) {
    $draft = ['message' => $draft];
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="profile-page settings-detail-page">
    <?php renderSettingsBackNav('Help & Feedback'); ?>
    <?php renderSettingsAlerts($error, $success); ?>

    <section class="settings-card settings-detail-card">
        <h3>Mental health support</h3>
        <div class="settings-hub-list">
            <?php renderSettingsHubRow('/challenge/app/settings/resources.php#crisis-support', 'life-buoy', 'Find support now', 'Open crisis and mental health resources'); ?>
        </div>
    </section>

    <section class="settings-card settings-detail-card">
        <div class="settings-card-header">
            <h3>Contact the Kinto team</h3>
        </div>

        <form method="POST" action="/challenge/api/submit-feedback.php" class="settings-detail-form">
            <input type="hidden" name="csrf_token" value="<?= h($feedbackCsrfToken) ?>">

            <div class="form-group">
                <label for="feedback_topic">Topic</label>
                <select id="feedback_topic" name="topic" required>
                    <option value="">Choose a topic</option>
                    <?php foreach (KINTO_FEEDBACK_TOPICS as $value => $topic): ?>
                        <option value="<?= h($value) ?>" <?= ($draft['topic'] ?? '') === $value ? 'selected' : '' ?>><?= h($topic['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="feedback_message">Message</label>
                <textarea id="feedback_message" name="feedback" rows="5" maxlength="3000" required aria-describedby="feedback_hint"><?= h($draft['message'] ?? '') ?></textarea>
                <p class="form-hint" id="feedback_hint">Formcan delivers this message to the Kinto team. Keep private journal entries and health details out of your message.</p>
            </div>

            <label class="feedback-reply">
                <input type="checkbox" name="allow_reply" value="1" <?= !empty($draft['reply']) ? 'checked' : '' ?>>
                <span>Share <?= h($email) ?> so the team can reply</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="send" aria-hidden="true"></i> Send message
                </button>
            </div>
        </form>
    </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
