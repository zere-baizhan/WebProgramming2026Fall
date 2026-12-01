<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) redirect('index.php');

$errors = [];
$alert = '';
$ok = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = input('email');
    if ($m = v_email($email)) {
        $errors['email'] = $m;
    } else {
        // demo: no email is really sent; the answer is the same whether the account exists or not
        $ok = true;
        $alert = 'If an account exists for ' . $email . ', password reset instructions have been sent (demo — no email is actually sent).';
        log_action('password_reset_request', 'Reset requested for ' . $email, null);
    }
}

page_header('Forgot password — Online Library', '', ['nav' => null]);
?>
<main id="main">
  <div class="auth-wrap">
    <section class="panel auth-card" aria-labelledby="t">
      <h1 id="t">Forgot password</h1>
      <p>Enter the email you registered with and we will send reset instructions.</p>
      <form id="forgot-form" method="post" action="forgot.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-alert <?= $alert ? ($ok ? 'ok-box' : 'error-box') : '' ?>" role="alert"><?= e($alert) ?></div>
        <div class="<?= field_class($errors, 'email') ?>"><label for="email">Email <span class="req" aria-hidden="true">*</span></label><input type="email" id="email" name="email" value="<?= e($email) ?>" aria-required="true" autocomplete="email"><?= field_error($errors, 'email') ?></div>
        <button class="btn btn-primary btn-block" type="submit">SEND</button>
      </form>
      <p class="auth-note"><a href="login.php">Back to login</a></p>
    </section>
  </div>
</main>
<?php page_footer('', ['auth-forms.js']);
