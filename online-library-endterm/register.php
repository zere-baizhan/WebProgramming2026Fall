<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) redirect('index.php');

$errors = [];
$alert = '';
$old = ['firstName' => '', 'lastName' => '', 'email' => '', 'phone' => '', 'dob' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $k => $_) $old[$k] = input($k);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    if ($old['firstName'] === '' && $old['lastName'] === '' && $old['email'] === '' && $password === '' && $confirm === '') {
        $alert = 'The form is empty. Please fill in the required fields.';
    }
    $checks = [
        'firstName' => v_name($old['firstName'], 'First name'),
        'lastName'  => v_name($old['lastName'], 'Last name'),
        'email'     => v_email($old['email']),
        'password'  => v_password($password),
        'confirm'   => v_confirm($confirm, $password),
        'phone'     => v_phone($old['phone']),
        'dob'       => v_dob($old['dob']),
    ];
    if ($checks['email'] === '' && email_taken($old['email'])) $checks['email'] = 'An account with this email already exists.';
    $errors = array_filter($checks);

    if (!$errors) {
        try {
            $id = create_user(['first' => $old['firstName'], 'last' => $old['lastName'], 'email' => $old['email'],
                               'password' => $password, 'phone' => $old['phone'], 'dob' => $old['dob']]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {   // duplicate email created at the same moment
                $errors['email'] = 'An account with this email already exists.';
            } else throw $ex;
        }
        if (!$errors) {
            login_user($id);
            log_action('register', 'New account created', $id);
            flash('Welcome! Your account has been created.');
            redirect('index.php');
        }
    }
}

page_header('Register — Online Library', '', ['nav' => null, 'description' => 'Create an Online Library account.']);
?>
<main id="main">
  <div class="auth-wrap">
    <section class="panel auth-card" aria-labelledby="t">
      <h1 id="t">Create account</h1>
      <form id="register-form" method="post" action="register.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-alert <?= $alert ? 'error-box' : '' ?>" role="alert"><?= e($alert) ?></div>
        <div class="field-row">
          <div class="<?= field_class($errors, 'firstName') ?>"><label for="firstName">First name <span class="req" aria-hidden="true">*</span></label><input type="text" id="firstName" name="firstName" value="<?= e($old['firstName']) ?>" aria-required="true" autocomplete="given-name" maxlength="50"><?= field_error($errors, 'firstName') ?></div>
          <div class="<?= field_class($errors, 'lastName') ?>"><label for="lastName">Last name <span class="req" aria-hidden="true">*</span></label><input type="text" id="lastName" name="lastName" value="<?= e($old['lastName']) ?>" aria-required="true" autocomplete="family-name" maxlength="50"><?= field_error($errors, 'lastName') ?></div>
        </div>
        <div class="<?= field_class($errors, 'email') ?>"><label for="email">Email <span class="req" aria-hidden="true">*</span></label><input type="email" id="email" name="email" value="<?= e($old['email']) ?>" aria-required="true" autocomplete="email" maxlength="120"><?= field_error($errors, 'email') ?></div>
        <div class="<?= field_class($errors, 'password') ?>"><label for="password">Password <span class="req" aria-hidden="true">*</span></label><input type="password" id="password" name="password" aria-required="true" autocomplete="new-password" maxlength="72" aria-describedby="password-rules"><ul class="pw-rules" id="password-rules" aria-live="polite"><li>At least 8 characters, an uppercase and a lowercase letter, a digit and a special symbol, no spaces.</li></ul><?= field_error($errors, 'password') ?></div>
        <div class="<?= field_class($errors, 'confirm') ?>"><label for="confirm">Confirm password <span class="req" aria-hidden="true">*</span></label><input type="password" id="confirm" name="confirm" aria-required="true" autocomplete="new-password" maxlength="72"><?= field_error($errors, 'confirm') ?></div>
        <div class="<?= field_class($errors, 'phone') ?>"><label for="phone">Phone number (optional)</label><input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" autocomplete="tel" maxlength="25" placeholder="+7 700 000 00 00"><?= field_error($errors, 'phone') ?></div>
        <div class="<?= field_class($errors, 'dob') ?>"><label for="dob">Date of birth (optional)</label><input type="date" id="dob" name="dob" value="<?= e($old['dob']) ?>" autocomplete="bday"><?= field_error($errors, 'dob') ?></div>
        <button class="btn btn-primary btn-block" type="submit">REGISTER</button>
      </form>
      <p class="auth-note">Already have an account? <a href="login.php">Login</a></p>
    </section>
  </div>
</main>
<?php page_footer('', ['auth-forms.js']);
