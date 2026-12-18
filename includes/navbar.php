<?php
/**
 * BioCraft Studio - Shared Top Navigation Bar
 */

declare(strict_types=1);

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$isLoggedIn  = !empty($_SESSION['user_id']);
$navUserName = (string) ($_SESSION['user_name'] ?? 'User');
?>
<header class="app-navbar no-print">
  <div class="navbar-inner">
    <a href="<?php echo $isLoggedIn ? 'dashboard.php' : 'index.php'; ?>" class="brand-logo">
      <span class="brand-badge">BC</span>
      <span>
        BioCraft Studio
        <span class="brand-sub">Bio-data &amp; Customization Suite</span>
      </span>
    </a>

    <nav class="nav-links" aria-label="Primary Navigation">
      <?php if ($isLoggedIn): ?>
        <span class="nav-user-pill">Hi, <?php echo e($navUserName); ?></span>
        <a href="dashboard.php" class="nav-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
        <a href="builder.php" class="nav-link <?php echo $currentPage === 'builder.php' ? 'active' : ''; ?>">Studio Builder</a>
        <a href="preview.php" class="nav-link <?php echo $currentPage === 'preview.php' ? 'active' : ''; ?>">Preview &amp; Print</a>
        <a href="download_pdf.php" class="nav-link">Download PDF</a>
        <a href="change_password.php" class="nav-link <?php echo $currentPage === 'change_password.php' ? 'active' : ''; ?>">Password</a>
        <a href="logout.php" class="nav-link">Logout</a>
      <?php else: ?>
        <a href="index.php" class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a>
        <a href="login.php" class="nav-link <?php echo $currentPage === 'login.php' ? 'active' : ''; ?>">Login</a>
        <a href="register.php" class="nav-link <?php echo $currentPage === 'register.php' ? 'active' : ''; ?>">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($isLoggedIn): ?>
<script>
document.addEventListener('click', async function (e) {
  const link = e.target.closest('a[href="download_pdf.php"]');
  if (!link) return;
  e.preventDefault();

  const origText = link.textContent;
  link.style.pointerEvents = 'none';
  link.textContent = 'Generating PDF...';

  try {
    const resp = await fetch('download_pdf.php?stream_blob=1', { credentials: 'same-origin' });
    if (!resp.ok) {
      window.location.href = 'download_pdf.php';
      return;
    }
    const buf = await resp.arrayBuffer();
    const headerCheck = new TextDecoder().decode(buf.slice(0, 5));
    if (headerCheck !== '%PDF-') {
      window.location.href = 'download_pdf.php';
      return;
    }
    const filename = resp.headers.get('X-Pdf-Filename') || 'BioData.pdf';
    const blob = new Blob([buf], { type: 'application/pdf' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
  } catch (err) {
    window.location.href = 'download_pdf.php';
  } finally {
    link.style.pointerEvents = '';
    link.textContent = origText;
  }
});
</script>
<?php endif; ?>
