<?php
/**
 * BioCraft Studio - User Login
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
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash, last_login FROM users WHERE email = :email LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                $errors[] = 'Invalid email address or password.';
            } else {
                // Update last_login timestamp on every login
                $stmtUpdate = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
                $stmtUpdate->execute([':id' => (int) $user['id']]);

                session_regenerate_id(true);
                $_SESSION['user_id']    = (int) $user['id'];
                $_SESSION['user_name']  = (string) $user['name'];
                $_SESSION['user_email'] = (string) $user['email'];
                $_SESSION['previous_last_login'] = $user['last_login'];

                header('Location: dashboard.php');
                exit;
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
  <title>Sign In — BioCraft Studio</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <main class="auth-wrapper">
    <div class="auth-card">
      <h1 class="auth-title">Welcome back</h1>
      <p class="auth-subtitle">Sign in to access your BioCraft Studio dashboard.</p>

      <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success" role="status">
          Account created successfully! Please sign in with your credentials.
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['logged_out'])): ?>
        <div class="alert alert-info" role="status">
          You have been signed out safely.
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['auth']) && $_GET['auth'] === 'required'): ?>
        <div class="alert alert-error" role="alert">
          Please sign in to access that page.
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

      <form id="loginForm" method="POST" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
          <label for="loginEmail" class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" id="loginEmail" name="email" class="form-control" value="<?php echo e($email); ?>" placeholder="you@example.com" required>
          <span class="field-error" id="errLoginEmail"></span>
        </div>

        <div class="form-group">
          <label for="loginPassword" class="form-label">Password <span class="req">*</span></label>
          <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter your password" required>
          <span class="field-error" id="errLoginPassword"></span>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:6px;">Sign In</button>
      </form>

      <p style="margin:20px 0 0;text-align:center;font-size:0.88rem;color:#475569;">
        New to BioCraft Studio? <a href="register.php" style="font-weight:600;">Create an account</a>
      </p>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    $(function () {
      $('#loginForm').on('submit', function (e) {
        let valid = true;
        $('.field-error').text('');
        $('.form-control').removeClass('is-invalid');

        const email = $.trim($('#loginEmail').val());
        const pass = $('#loginPassword').val();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        if (!emailRegex.test(email)) {
          $('#loginEmail').addClass('is-invalid');
          $('#errLoginEmail').text('Enter a valid email address.');
          valid = false;
        }
        if (pass.length === 0) {
          $('#loginPassword').addClass('is-invalid');
          $('#errLoginPassword').text('Password is required.');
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
