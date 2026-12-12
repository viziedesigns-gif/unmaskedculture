<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mail_service.php';
require_once __DIR__ . '/../onboarding/layout.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$csrf = $_SESSION['register_csrf'] ??= bin2hex(random_bytes(32));
$invite = $_GET['invite'] ?? $_GET['code'] ?? $_SESSION['pending_invite_code'] ?? '';
$code = normalizeCircleInviteCode(is_string($invite) ? $invite : '');
$circle = $code !== '' ? rememberCircleInvite($code) : null;
if ($code !== '' && !$circle) unset($_SESSION['pending_invite_code'], $_SESSION['pending_circle_name']);

$return = $_GET['return'] ?? '';
if (is_string($return) && str_starts_with($return, '/challenge/app/member_profile.php?')) {
    $_SESSION['post_auth_return'] = $return;
}
if (isLoggedIn()) {
    redirect($circle ? '/challenge/app/join.php?code=' . rawurlencode($code) : '/challenge/app/dashboard.php');
}

$name = is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '';
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$error = '';
$step = 1;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $error = 'Your session expired. Please try again.';
    } elseif ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a name of up to 100 characters.';
    } elseif (!isValidEmail($email) || strlen($email) > 255) {
        $step = 2;
        $error = 'Enter a valid email address.';
    } elseif (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $step = 3;
        $error = 'Use at least 8 characters and no more than 72 bytes.';
    } else {
        [$success, $result] = registerUser($email, $password, $name);
        if ($success) {
            unset($_SESSION['register_csrf']);
            $_SESSION['user_id'] = (int) $result;
            $_SESSION['auth_version'] = 1;
            $_SESSION['login_time'] = time();
            session_regenerate_id(true);
            if (isset($_POST['remember_device'])) rememberDeviceLogin((int) $result, 1);
            clearFlash();
            $delivery = sendWelcomeEmail((int) $result);
            if (empty($delivery['success'])) error_log('Welcome email was not delivered for user ID ' . (int) $result);
            redirect('/challenge/onboarding/step1.php');
        }
        $step = str_contains($result, 'email') ? 2 : 3;
        $error = $result;
    }
}
openSetup('Create account', 1);
?>
<form method="post" id="registerForm" data-step="<?= $step ?>">
    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
    <?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif; ?>
    <section>
        <div class="emblem"><i data-lucide="leaf"></i></div>
        <h1><label for="first_name">What should we call you?</label></h1>
        <p><?= $circle ? 'Your invitation to ' . h($circle['name']) . ' is saved for later.' : ($code ? 'That invitation has expired or is invalid. You can enter a new code later.' : 'A first name or nickname is perfect.') ?></p>
        <input id="first_name" name="first_name" value="<?= h($name) ?>" placeholder="Your name" maxlength="100" autocomplete="given-name" required>
    </section>
    <section>
        <div class="emblem"><i data-lucide="mail"></i></div>
        <h1><label for="email">What’s your email?</label></h1>
        <p>Use an address you can access if you ever need to reset your password.</p>
        <input type="email" id="email" name="email" value="<?= h($email) ?>" placeholder="you@example.com" maxlength="255" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" required>
    </section>
    <section>
        <div class="emblem"><i data-lucide="lock-keyhole"></i></div>
        <h1><label for="password">Choose a password</label></h1>
        <p>Use something unique to Kinto.</p>
        <div class="secret">
            <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="rules" required>
            <button type="button" id="reveal" aria-label="Show password"><i data-lucide="eye"></i><i data-lucide="eye-off" hidden></i></button>
        </div>
        <ul id="rules" aria-live="polite">
            <?php foreach (['8+ characters', 'Uppercase letter', 'Lowercase letter', 'Number'] as $rule): ?>
                <li><i data-lucide="check"></i><?= h($rule) ?></li>
            <?php endforeach; ?>
        </ul>
        <label class="remember"><input type="checkbox" name="remember_device" value="1" <?= isset($_POST['remember_device']) ? 'checked' : '' ?>>Remember this device</label>
    </section>
    <?php setupActions('Create account'); ?>
    <p class="foot">Already have an account? <a href="/challenge/app/<?= $circle ? '?invite=' . h($code) : '' ?>">Sign in</a></p>
</form>
</main>
</body>
</html>
