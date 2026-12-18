<?php
/**
 * BioCraft Studio - User Registration
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $name            = trim((string) ($_POST['name'] ?? ''));
        $email           = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Full Name must be between 2 and 100 characters.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Password and Confirm Password do not match.';
        }

        if (empty($errors)) {
            $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmtCheck->execute([':email' => $email]);

            if ($stmtCheck->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                try {
                    $pdo->beginTransaction();

                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
                    );
                    $stmtInsert->execute([
                        ':name'          => $name,
                        ':email'         => $email,
                        ':password_hash' => $hash,
                    ]);

                    $newUserId = (int) $pdo->lastInsertId();

                    $stmtStyle = $pdo->prepare(
                        'INSERT INTO biodata_styles (user_id) VALUES (:user_id)'
                    );
                    $stmtStyle->execute([':user_id' => $newUserId]);

                    $pdo->commit();
                    header('Location: login.php?registered=1');
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = 'Unable to create your account right now. Please try again.';
                }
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
  <title>Create Account — BioCraft Studio</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <main class="auth-wrapper">
    <div class="auth-card">
      <h1 class="auth-title">Create your account</h1>
      <p class="auth-subtitle">Start crafting and customizing your bio-data in minutes.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
          <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form id="registerForm" method="POST" action="register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
          <label for="regName" class="form-label">Full Name <span class="req">*</span></label>
          <input type="text" id="regName" name="name" class="form-control" value="<?php echo e($name); ?>" placeholder="e.g., Aarav Kulkarni" required>
          <span class="field-error" id="errRegName"></span>
        </div>

        <div class="form-group">
          <label for="regEmail" class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" id="regEmail" name="email" class="form-control" value="<?php echo e($email); ?>" placeholder="you@example.com" required>
          <span class="field-error" id="errRegEmail"></span>
        </div>

        <div class="form-group">
          <label for="regPassword" class="form-label">Password <span class="req">*</span></label>
          <input type="password" id="regPassword" name="password" class="form-control" placeholder="Minimum 6 characters" required>
          <span class="field-error" id="errRegPassword"></span>
        </div>

        <div class="form-group">
          <label for="regConfirm" class="form-label">Confirm Password <span class="req">*</span></label>
          <input type="password" id="regConfirm" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
          <span class="field-error" id="errRegConfirm"></span>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:6px;">Create Account</button>
      </form>

      <p style="margin:20px 0 0;text-align:center;font-size:0.88rem;color:#475569;">
        Already registered? <a href="login.php" style="font-weight:600;">Sign in here</a>
      </p>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    $(function () {
      $('#registerForm').on('submit', function (e) {
        let valid = true;
        $('.field-error').text('');
        $('.form-control').removeClass('is-invalid');

        const name = $.trim($('#regName').val());
        const email = $.trim($('#regEmail').val());
        const pass = $('#regPassword').val();
        const confirm = $('#regConfirm').val();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        if (name.length < 2) {
          $('#regName').addClass('is-invalid');
          $('#errRegName').text('Name must be at least 2 characters.');
          valid = false;
        }
        if (!emailRegex.test(email)) {
          $('#regEmail').addClass('is-invalid');
          $('#errRegEmail').text('Enter a valid email address.');
          valid = false;
        }
        if (pass.length < 6) {
          $('#regPassword').addClass('is-invalid');
          $('#errRegPassword').text('Password must be at least 6 characters.');
          valid = false;
        }
        if (pass !== confirm) {
          $('#regConfirm').addClass('is-invalid');
          $('#errRegConfirm').text('Passwords do not match.');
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
