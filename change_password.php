<?php
/**
 * BioCraft Studio - Change Password (Protected)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '') {
            $errors[] = 'Please enter your current password.';
        }
        if (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters long.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password and confirmation do not match.';
        }
        if ($currentPassword !== '' && $currentPassword === $newPassword) {
            $errors[] = 'New password must be different from your current password.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $currentUserId]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
                $errors[] = 'Your current password is incorrect.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmtUpdate = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $stmtUpdate->execute([
                    ':hash' => $newHash,
                    ':id'   => $currentUserId,
                ]);
                $success = 'Your password has been updated successfully.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Change Password — BioCraft Studio</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <main class="auth-wrapper">
    <div class="auth-card">
      <h1 class="auth-title">Change Password</h1>
      <p class="auth-subtitle">Update your BioCraft Studio account credentials.</p>

      <?php if ($success !== ''): ?>
        <div class="alert alert-success" role="status">
          <?php echo e($success); ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
          <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form id="changePasswordForm" method="POST" action="change_password.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
          <label for="currentPassword" class="form-label">Current Password <span class="req">*</span></label>
          <input type="password" id="currentPassword" name="current_password" class="form-control" required>
          <span class="field-error" id="errCurrentPassword"></span>
        </div>

        <div class="form-group">
          <label for="newPassword" class="form-label">New Password <span class="req">*</span></label>
          <input type="password" id="newPassword" name="new_password" class="form-control" placeholder="Minimum 6 characters" required>
          <span class="field-error" id="errNewPassword"></span>
        </div>

        <div class="form-group">
          <label for="confirmNewPassword" class="form-label">Confirm New Password <span class="req">*</span></label>
          <input type="password" id="confirmNewPassword" name="confirm_password" class="form-control" required>
          <span class="field-error" id="errConfirmNewPassword"></span>
        </div>

        <div style="display:flex;gap:10px;margin-top:8px;">
          <button type="submit" class="btn btn-primary" style="flex:1;">Update Password</button>
          <a href="dashboard.php" class="btn btn-secondary">Back</a>
        </div>
      </form>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    $(function () {
      $('#changePasswordForm').on('submit', function (e) {
        let valid = true;
        $('.field-error').text('');
        $('.form-control').removeClass('is-invalid');

        const curr = $('#currentPassword').val();
        const next = $('#newPassword').val();
        const conf = $('#confirmNewPassword').val();

        if (!curr) {
          $('#currentPassword').addClass('is-invalid');
          $('#errCurrentPassword').text('Current password is required.');
          valid = false;
        }
        if (next.length < 6) {
          $('#newPassword').addClass('is-invalid');
          $('#errNewPassword').text('New password must be at least 6 characters.');
          valid = false;
        }
        if (next !== conf) {
          $('#confirmNewPassword').addClass('is-invalid');
          $('#errConfirmNewPassword').text('Passwords do not match.');
          valid = false;
        }

        if (!valid) {
          e.preventDefault();
        }
      });
    });
  </script>
</body>
</html>
