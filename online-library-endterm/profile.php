<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();

$errors = [];
$alert = '';
$openForm = '';          // 'edit' or 'password' when the form must stay open after an error
$old = ['firstName' => $user['first_name'], 'lastName' => $user['last_name'], 'email' => $user['email'], 'phone' => (string)$user['phone'], 'dob' => (string)$user['dob']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');

    if ($action === 'update') {                                   // ---- edit profile
        $openForm = 'edit';
        foreach ($old as $k => $_) $old[$k] = input($k);
        $errors = array_filter([
            'firstName' => v_name($old['firstName'], 'First name'),
            'lastName'  => v_name($old['lastName'], 'Last name'),
            'email'     => v_email($old['email']),
            'phone'     => v_phone($old['phone']),
            'dob'       => v_dob($old['dob']),
        ]);
        if (!isset($errors['email']) && email_taken($old['email'], (int)$user['id'])) $errors['email'] = 'Another account already uses this email.';
        if (!$errors) {
            try {
                update_user((int)$user['id'], ['first' => $old['firstName'], 'last' => $old['lastName'], 'email' => $old['email'], 'phone' => $old['phone'], 'dob' => $old['dob']]);
                log_action('profile_update', 'Profile updated');
                flash('Profile updated');
                redirect('profile.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') throw $ex;
                $errors['email'] = 'Another account already uses this email.';
            }
        }
    } elseif ($action === 'password') {                           // ---- change password
        $openForm = 'password';
        $cur = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $conf = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
        $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([(int)$user['id']]);
        $hash = (string)$st->fetchColumn();
        $errors = array_filter([
            'current' => $cur === '' ? 'Current password is required.' : (password_verify($cur, $hash) ? '' : 'Current password is incorrect.'),
            'new'     => v_password($new),
            'confirm' => v_confirm($conf, $new),
        ]);
        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            session_regenerate_id(true);
            log_action('password_change', 'Password changed');
            flash('Password changed');
            redirect('profile.php');
        }
    } elseif ($action === 'cancel') {                             // ---- cancel own booking (works without JavaScript)
        $res = cancel_own_booking((int)input('id'), (int)$user['id']);
        if ($res['ok']) log_action('booking_cancel', 'Booking #' . (int)input('id') . ' cancelled');
        flash($res['ok'] ? 'Booking cancelled' : $res['message'], $res['ok'] ? 'ok' : 'error');
        redirect('profile.php#bookings');
    }
}

$bookings = user_bookings((int)$user['id']);
page_header('My profile — Online Library');
?>
<main id="main">
  <div class="container profile-wrap">
    <section class="panel" aria-labelledby="p-h">
      <h1 id="p-h" style="text-transform:uppercase">My profile</h1>
      <div class="profile-top">
        <div class="avatar-lg" id="avatar" aria-hidden="true"><?= e(user_initials($user)) ?></div>
        <div class="profile-info">
          <dl id="profile-info">
            <dt>Name:</dt><dd><?= e($user['first_name'] . ' ' . $user['last_name']) ?></dd>
            <dt>Email:</dt><dd><?= e($user['email']) ?></dd>
            <dt>Phone:</dt><dd><?= $user['phone'] ? e($user['phone']) : '—' ?></dd>
            <dt>Date of birth:</dt><dd><?= $user['dob'] ? e(fmt_date($user['dob'])) : '—' ?></dd>
            <dt>Role:</dt><dd><?= $user['role'] === 'admin' ? 'Administrator' : 'Reader' ?></dd>
          </dl>
          <div class="profile-actions">
            <button class="btn" type="button" id="edit-btn" aria-expanded="<?= $openForm === 'edit' ? 'true' : 'false' ?>" aria-controls="edit-form"><?= $openForm === 'edit' ? 'CANCEL EDITING' : 'EDIT PROFILE' ?></button>
            <button class="btn" type="button" id="pass-btn" aria-expanded="<?= $openForm === 'password' ? 'true' : 'false' ?>" aria-controls="password-form">CHANGE PASSWORD</button>
            <form class="logout-form" method="post" action="logout.php"><?= csrf_field() ?><button class="btn" type="submit">LOGOUT</button></form>
          </div>
        </div>
      </div>

      <form id="edit-form" class="edit-form" method="post" action="profile.php" novalidate<?= $openForm === 'edit' ? '' : ' hidden' ?>>
        <?= csrf_field() ?><input type="hidden" name="action" value="update">
        <h2>Edit profile</h2>
        <div class="form-alert" role="alert"></div>
        <div class="field-row">
          <div class="<?= field_class($errors, 'firstName') ?>"><label for="e-first">First name <span class="req" aria-hidden="true">*</span></label><input type="text" id="e-first" name="firstName" value="<?= e($old['firstName']) ?>" aria-required="true" maxlength="50"><?= field_error($errors, 'firstName', 'e-first') ?></div>
          <div class="<?= field_class($errors, 'lastName') ?>"><label for="e-last">Last name <span class="req" aria-hidden="true">*</span></label><input type="text" id="e-last" name="lastName" value="<?= e($old['lastName']) ?>" aria-required="true" maxlength="50"><?= field_error($errors, 'lastName', 'e-last') ?></div>
        </div>
        <div class="<?= field_class($errors, 'email') ?>"><label for="e-email">Email <span class="req" aria-hidden="true">*</span></label><input type="email" id="e-email" name="email" value="<?= e($old['email']) ?>" aria-required="true" maxlength="120"><?= field_error($errors, 'email', 'e-email') ?></div>
        <div class="field-row">
          <div class="<?= field_class($errors, 'phone') ?>"><label for="e-phone">Phone number (optional)</label><input type="tel" id="e-phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="25"><?= field_error($errors, 'phone', 'e-phone') ?></div>
          <div class="<?= field_class($errors, 'dob') ?>"><label for="e-dob">Date of birth (optional)</label><input type="date" id="e-dob" name="dob" value="<?= e($old['dob']) ?>"><?= field_error($errors, 'dob', 'e-dob') ?></div>
        </div>
        <button class="btn btn-primary" type="submit">SAVE CHANGES</button>
      </form>

      <form id="password-form" class="edit-form" method="post" action="profile.php" novalidate<?= $openForm === 'password' ? '' : ' hidden' ?>>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h2>Change password</h2>
        <div class="form-alert" role="alert"></div>
        <div class="<?= field_class($errors, 'current') ?>"><label for="p-current">Current password <span class="req" aria-hidden="true">*</span></label><input type="password" id="p-current" name="current" autocomplete="current-password" aria-required="true"><?= field_error($errors, 'current', 'p-current') ?></div>
        <div class="<?= field_class($errors, 'new') ?>"><label for="p-new">New password <span class="req" aria-hidden="true">*</span></label><input type="password" id="p-new" name="new" autocomplete="new-password" aria-required="true" maxlength="72" aria-describedby="new-password-rules"><ul class="pw-rules" id="new-password-rules" aria-live="polite"><li>At least 8 characters, an uppercase and a lowercase letter, a digit and a special symbol, no spaces.</li></ul><?= field_error($errors, 'new', 'p-new') ?></div>
        <div class="<?= field_class($errors, 'confirm') ?>"><label for="p-confirm">Confirm new password <span class="req" aria-hidden="true">*</span></label><input type="password" id="p-confirm" name="confirm" autocomplete="new-password" aria-required="true" maxlength="72"><?= field_error($errors, 'confirm', 'p-confirm') ?></div>
        <button class="btn btn-primary" type="submit">CHANGE PASSWORD</button>
      </form>
    </section>

    <section class="panel" id="bookings" aria-labelledby="mb-h">
      <h2 id="mb-h" style="text-transform:uppercase">My bookings</h2>
      <div id="bookings-box">
<?php if (!$bookings): ?>
        <p>You have no bookings yet. <a class="link" href="pages/catalog.php">Find a book</a>.</p>
<?php else: ?>
        <div class="table-wrap"><table><caption class="visually-hidden">Your bookings</caption>
          <thead><tr><th scope="col">ID</th><th scope="col">Book</th><th scope="col">Format</th><th scope="col">Type</th><th scope="col">Date</th><th scope="col">Return by</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
          <tbody>
<?php foreach ($bookings as $b): ?>
            <tr id="booking-<?= (int)$b['id'] ?>"><td>#<?= (int)$b['id'] ?></td>
              <td><a class="link" href="<?= e(book_url((int)$b['book_id'], '')) ?>"><?= e($b['book_title']) ?></a></td>
              <td><?= $b['format'] === 'ebook' ? 'E-book' : 'Paper' ?></td>
              <td><?= $b['type'] === 'borrow' ? 'Borrow' : 'Reserve' ?></td>
              <td><?= e(fmt_date($b['start_date'])) ?></td><td><?= e(fmt_date($b['return_date'])) ?></td>
              <td class="status-cell"><?= status_badge($b['status']) ?></td>
              <td class="action-cell"><?php if (in_array($b['status'], ['Pending', 'Confirmed'], true)): ?>
                <form method="post" action="profile.php" class="cancel-form" data-title="<?= e($b['book_title']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-danger btn-small" type="submit">Cancel</button></form>
              <?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?>
          </tbody></table></div>
<?php endif; ?>
      </div>
    </section>
  </div>
</main>
<dialog id="confirm-dialog" aria-labelledby="confirm-title">
  <h2 id="confirm-title">Confirm</h2>
  <p id="confirm-text"></p>
  <div class="dialog-actions"><button class="btn" type="button" id="confirm-no">NO, KEEP IT</button><button class="btn btn-danger" type="button" id="confirm-yes">YES</button></div>
</dialog>
<?php page_footer('', ['profile.js']);
