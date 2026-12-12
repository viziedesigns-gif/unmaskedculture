<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/layout.php';
requireLogin();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$user = getCurrentUser();
$userId = getCurrentUserId();
if ($user['onboarding_completed']) redirect('/challenge/app/dashboard.php');

$rawCode = $_GET['invite'] ?? $_GET['code'] ?? '';
$warning = '';
if (is_string($rawCode) && $rawCode !== '' && !rememberCircleInvite($rawCode)) {
    unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
    $warning = 'That invitation is no longer available. You can enter a new code below.';
}
// The goal is saved with the profile. Returning before the tour ends must
// never re-submit the photo or create another Circle.
if (!empty($user['primary_goal'])) redirect('/challenge/onboarding/tour.php');

$csrf = $_SESSION['quick_onboarding_csrf'] ??= bin2hex(random_bytes(32));
$zones = getTimezoneList();
$goals = primaryGoals();
$needsName = trim($user['first_name'] ?? '') === '';
$firstStep = $needsName ? 3 : 4;
$step = $firstStep;
$error = '';
$yearNow = (int) date('Y');
$photoFailed = false;
$values = [
    'first_name' => $user['first_name'] ?? '',
    'year' => $yearNow - 25, 'month' => 1, 'day' => 1,
    'timezone' => $user['timezone'] ?? DEFAULT_TIMEZONE,
    'profile_tone' => $user['profile_tone'] ?? 'grove',
    'primary_goal' => '',
    'invite_code' => $_SESSION['pending_invite_code'] ?? '',
    'circle_choice' => empty($_SESSION['pending_invite_code']) ? 'later' : 'invite',
    'circle_name' => '',
];
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
$async = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
if ($posted && (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token']))) {
    $error = empty($_POST) ? 'The upload was too large. Try a smaller photo.' : 'Your session expired. Please try again.';
} elseif ($posted) {
    foreach ($values as $key => $default) {
        if (is_string($_POST[$key] ?? null)) $values[$key] = trim($_POST[$key]);
    }
    $year = (int) $values['year'];
    $month = (int) $values['month'];
    $day = (int) $values['day'];
    $zone = $values['timezone'];
    $choice = $values['circle_choice'];
    $code = normalizeCircleInviteCode($values['invite_code']);
    $name = $needsName ? $values['first_name'] : $user['first_name'];
    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a name of up to 100 characters.';
    } elseif (!is_string($_POST['day'] ?? null) || !is_string($_POST['month'] ?? null)
        || !is_string($_POST['year'] ?? null) || !checkdate($month, $day, $year) || $year < $yearNow - 121 || $year > $yearNow) {
        $step = 4;
        $error = 'Choose a valid birthday.';
    } elseif (!isset($zones[$zone]) && !in_array($zone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
        $step = 5;
        $error = 'Choose a valid timezone.';
    } else {
        $dob = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $age = (new DateTimeImmutable($dob))->diff(new DateTimeImmutable(computeUserDate($zone)));
        if ($age->invert || $age->y < 13 || $age->y > 120) {
            $step = 4;
            $error = $age->y > 120 ? 'Check your birth year.' : 'You must be at least 13 to use Kinto.';
        } elseif (!in_array($values['profile_tone'], ['grove', 'dusk', 'terracotta'], true)) {
            $step = 6;
            $error = 'Choose a profile color.';
        } elseif (!isset($goals[$values['primary_goal']])) {
            $step = 7;
            $error = 'Choose a goal to get started.';
        } elseif (!in_array($choice, ['later', 'invite', 'create'], true)
            || ($choice === 'invite' && !rememberCircleInvite($code))) {
            $step = 8;
            $error = 'Check your invite code. You can also join later.';
        } elseif ($choice === 'create' && ($values['circle_name'] === '' || mb_strlen($values['circle_name']) > 100 || !circleInviteExpiryReady())) {
            $step = 8;
            $error = 'Check the Circle name or create one later in Settings.';
        }
    }
    if (!$error) {
        $profile = [
            'first_name' => $name, 'dob' => $dob, 'age' => $age->y,
            'timezone' => $zone, 'primary_goal' => $values['primary_goal'],
            'profile_tone' => $values['profile_tone'], 'profile_visible' => 0,
            'challenge_mode' => 'easy', 'streak_risk_enabled' => 0,
        ];
        if (($_FILES['profile_pic']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$ok, $path] = handleProfilePicUpload($_FILES['profile_pic'], $userId);
            if ($ok) $profile['profile_pic'] = $path;
            else {
                $step = 6;
                $photoFailed = true;
                $error = $path . ' Your other answers are saved on this screen.';
            }
        }
    }
    if (!$error) {
        $pdo = getDbConnection();
        try {
            // getCurrentUser prepared optional columns before starting the transaction.
            $pdo->beginTransaction();
            $locked = dbFetchOne('SELECT primary_goal, onboarding_completed FROM users WHERE id = ? FOR UPDATE', [$userId]);
            if (!$locked || $locked['primary_goal'] || $locked['onboarding_completed'] || !updateUserProfile($userId, $profile)) {
                throw new RuntimeException('Profile could not be saved.');
            }
            if ($choice === 'create') [$created] = insertOwnedCircle($userId, $values['circle_name']);
            $pdo->commit();
            if (isset($created)) $_SESSION['setup_circle_id'] = $created;
            if ($choice !== 'invite') unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);
            unset($_SESSION['onboarding_profile_draft'], $_SESSION['quick_onboarding_csrf']);
            if ($async) jsonResponse(['success' => true]);
            redirect('/challenge/onboarding/tour.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (isset($profile['profile_pic'])) {
                $upload = PROFILE_PIC_UPLOAD_PATH . basename($profile['profile_pic']);
                if (is_file($upload)) unlink($upload);
            }
            error_log('Setup failed for user ' . $userId . ' (' . $e->getCode() . ')');
            $step = 8;
            $error = 'We couldn’t save setup. Please try again.';
        }
    }
    if ($async && $error) jsonResponse(['error' => $error, 'step' => $step, 'photoFailed' => $photoFailed], 422);
    if ($error && $step !== 6 && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error .= ' Please select your photo again.';
        $step = min($step, 6);
    }
}
if ($posted && $async && $error) jsonResponse(['error' => $error, 'reload' => true], 403);
if (!isset($zones[$values['timezone']]) && in_array($values['timezone'], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
    $zones[$values['timezone']] = str_replace('_', ' ', $values['timezone']);
}
openSetup('Set up your profile', $firstStep);
?>
<form method="post" id="profileOnboardingForm" enctype="multipart/form-data" data-step="<?= $step ?>" data-detect="<?= (int) !$posted ?>">
    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
    <?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($needsName): ?>
        <section>
            <div class="emblem"><i data-lucide="leaf"></i></div>
            <h1><label for="first_name">What should we call you?</label></h1>
            <p>A first name or nickname is perfect.</p>
            <input id="first_name" name="first_name" value="<?= h($values['first_name']) ?>" maxlength="100" autocomplete="given-name" required>
        </section>
    <?php endif; ?>
    <section>
        <h1>When’s your birthday?</h1>
        <p>You need to be 13 or older. Your birthday stays off your profile.</p>
        <output data-entered="<?= (int) ($posted && $step !== 4) ?>" id="birthday" for="year month day"></output>
        <?php foreach (['year' => [$yearNow - 120, $yearNow], 'month' => [1,12], 'day' => [1,31]] as $part => [$min, $max]): ?>
            <div class="date-row">
                <label for="<?= $part ?>"><?= ucfirst($part) ?></label>
                <button type="button" data-adjust="-1" aria-label="Previous <?= $part ?>"><i data-lucide="minus"></i></button>
                <input id="<?= $part ?>" name="<?= $part ?>" type="range" min="<?= $min ?>" max="<?= $max ?>" value="<?= (int) $values[$part] ?>">
                <button type="button" data-adjust="1" aria-label="Next <?= $part ?>"><i data-lucide="plus"></i></button>
            </div>
        <?php endforeach; ?>
        <small class="date-hint" role="status">Slide to set the date, or tap − and + to adjust.</small>
    </section>
    <section>
        <div class="emblem"><i data-lucide="globe-2"></i></div>
        <h1><label for="timezone">Is this your timezone?</label></h1>
        <p>We’ll use your local time for Daily and reminders.</p>
        <select id="timezone" name="timezone">
            <?php foreach ($zones as $zone => $label): ?>
                <option value="<?= h($zone) ?>" <?= $values['timezone'] === $zone ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <small id="clock"></small>
    </section>
    <section>
        <h1>Make it yours</h1>
        <p>Add a photo or use your initial. Circle members can see this picture.</p>
        <div class="portrait" data-tone="<?= h($values['profile_tone']) ?>">
            <span id="previewInitial"><?= h(mb_strtoupper(mb_substr($values['first_name'],0,1))) ?></span>
            <img id="previewPhoto" alt="Your photo preview" hidden>
        </div>
        <div class="tones" role="group" aria-label="Profile color">
            <?php foreach (['grove', 'dusk', 'terracotta'] as $tone): ?>
                <label data-tone="<?= $tone ?>"><input type="radio" name="profile_tone" value="<?= $tone ?>" aria-label="<?= ucfirst($tone) ?>" <?= $tone === $values['profile_tone'] ? 'checked' : '' ?>><span></span></label>
            <?php endforeach; ?>
        </div>
        <label class="pick"><i data-lucide="camera"></i><span>Choose a photo</span>
            <input type="file" id="profile_pic" name="profile_pic" accept="image/jpeg,image/png,image/gif,image/webp" aria-describedby="profilePicHint" data-profile-photo>
        </label>
        <small id="profilePicHint" role="status">Optional · JPG, PNG, GIF or WebP up to 5 MB</small>
        <button type="button" class="quiet" id="removeProfilePhoto" hidden>Remove photo</button>
    </section>
    <section>
        <div class="emblem"><i data-lucide="compass"></i></div>
        <h1><label for="primary_goal">What brings you here?</label></h1>
        <p>Choose one focus for Daily. You can change it anytime in Settings.</p>
        <select id="primary_goal" name="primary_goal" required>
            <option value="">Choose a goal</option>
            <?php foreach ($goals as $key => $goal): ?>
                <option value="<?= $key ?>" <?= $values['primary_goal'] === $key ? 'selected' : '' ?>><?= h($goal) ?></option>
            <?php endforeach; ?>
        </select>
    </section>
    <section>
        <div class="emblem"><i data-lucide="users"></i></div>
        <h1>Who’s with you?</h1>
        <p>A Circle is a members-only group for encouragement. Your journal stays yours.</p>
        <?php if ($warning): ?><p class="alert"><?= h($warning) ?></p><?php endif; ?>
        <div class="choices">
            <?php foreach (['later' => 'Start on my own', 'invite' => 'I have an invite code', 'create' => 'Create a Circle'] as $key => $label): ?>
                <label><input type="radio" name="circle_choice" value="<?= $key ?>" <?= $values['circle_choice'] === $key ? 'checked' : '' ?>><?= $label ?></label>
                <?php if ($key === 'invite'): ?>
                    <div data-choice="invite">
                        <input name="invite_code" aria-label="Invite code" value="<?= h($values['invite_code']) ?>" maxlength="24" placeholder="Invite code" autocapitalize="characters" spellcheck="false">
                        <small>You’ll review <?= h($_SESSION['pending_circle_name'] ?? 'the invitation') ?> on Daily before joining.</small>
                    </div>
                <?php elseif ($key === 'create'): ?>
                    <div data-choice="create">
                        <input name="circle_name" aria-label="Circle name" value="<?= h($values['circle_name']) ?>" maxlength="100" placeholder="Circle name">
                        <small>We’ll make a link you can share. It expires in 7 days.</small>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php setupActions('Save and continue'); ?>
    <p class="foot">Your profile starts private. <a href="/privacy">Privacy policy</a></p>
</form>
</main>
</body>
</html>
