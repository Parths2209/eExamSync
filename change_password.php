<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_any_login();

$role = (string)current_role();
$uid  = current_uid();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = (string)($_POST['current'] ?? '');
    $new     = (string)($_POST['new'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    $account = find_account($role, 'id', $uid);

    if (!$account || !password_matches($role, $account, $current)) {
        flash('error', 'Your current password is incorrect.');
    } elseif (strlen($new) < 8) {
        flash('error', 'The new password must be at least 8 characters long.');
    } elseif ($new === (string)$account['login_id']) {
        flash('error', 'The new password cannot be the same as your login ID.');
    } elseif ($new !== $confirm) {
        flash('error', 'The new password and its confirmation do not match.');
    } else {
        store_password($role, $uid, password_hash($new, PASSWORD_DEFAULT));
        flash('success', 'Password changed.');
        redirect(home_url($role));
    }
    redirect('change_password.php');
}

$pageTitle = 'Change Password';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:460px">
  <div class="card-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="current">Current password</label>
        <input class="form-control" id="current" name="current" type="password" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="new">New password (8+ characters)</label>
        <input class="form-control" id="new" name="new" type="password" minlength="8" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="confirm">Confirm new password</label>
        <input class="form-control" id="confirm" name="confirm" type="password" minlength="8" required>
      </div>
      <button class="btn btn-brand" type="submit">Update password</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>