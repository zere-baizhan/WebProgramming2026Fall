<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) redirect('index.php');

$errors = [];
$alert = '';
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = input('email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $old['email'] = $email;

    // brute-force protection: 5 wrong attempts for one email (20 from one IP) in 5 minutes lock the login (stored in the DB)
    if ($email !== '' && login_locked($email, client_ip())) {
        $alert = 'Too many failed attempts. Please wait a few minutes and try again.';
    } else {
        if ($email === '' && $password === '') $alert = 'Please fill in the form before logging in.';
        if ($m = v_email($email)) $errors['email'] = $m;
        if ($password === '') $errors['password'] = 'Password is required.';

        if (!$errors) {
            $user = find_user_by_email($email);
            if (!$user) {
                $errors['email'] = 'No account with this email was found. Please register first.';
            } elseif (!password_verify($password, $user['password_hash'])) {
                $errors['password'] = 'Incorrect password. Please try again.';
            } else {
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                login_user((int)$user['id']);
                log_action('login', 'User logged in', (int)$user['id']);
                redirect('index.php');
            }
            log_action('login_failed', 'Failed login for ' . strtolower($email), null);
        }
    }
}

page_header('Sign in — Online Library', '', ['nav' => null, 'description' => 'Sign in to the Online Library.']);
?>
<main id="main">
  <div class="auth-wrap">
    <section class="panel auth-card" aria-labelledby="t">
      <h1 id="t">Welcome back</h1>
      <form id="login-form" method="post" action="login.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-alert <?= $alert ? 'error-box' : '' ?>" role="alert"><?= e($alert) ?></div>
        <div class="<?= field_class($errors, 'email') ?>"><label for="email">Email <span class="req" aria-hidden="true">*</span></label><input type="email" id="email" name="email" value="<?= e($old['email']) ?>" aria-required="true" autocomplete="email" placeholder="student@email.com"><?= field_error($errors, 'email') ?></div>
        <div class="<?= field_class($errors, 'password') ?>"><label for="password">Password <span class="req" aria-hidden="true">*</span></label><input type="password" id="password" name="password" aria-required="true" autocomplete="current-password"><?= field_error($errors, 'password') ?></div>
        <button class="btn btn-primary btn-block" type="submit">LOGIN</button>
      </form>
      <div class="auth-links">
        <a class="btn btn-block" href="register.php">REGISTRATION</a>
        <a class="btn btn-block" href="forgot.php">FORGOT PASSWORD</a>
      </div>
    </section>
  </div>
</main>
<?php page_footer('', ['auth-forms.js']);
