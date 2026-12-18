<?php
/**
 * BioCraft Studio - Landing Page / Authenticated Redirect
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/helpers.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BioCraft Studio — Online Bio-data Creation &amp; Customization</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <section class="hero-section">
    <div class="hero-inner">
      <div>
        <span class="hero-pill">Web Development Lab (24CSL54) &bull; PHP 8 + MySQL + Dompdf</span>
        <h1 class="hero-title">Craft Print-Ready Bio-data with Real-Time Precision.</h1>
        <p class="hero-subtitle">
          BioCraft Studio combines a live split-screen editor, instant template styling,
          a built-in VTU CGPA calculator, and one-click A4 PDF export in one clean workspace.
        </p>
        <div class="hero-actions">
          <a href="register.php" class="btn btn-primary btn-lg">Create Free Account</a>
          <a href="login.php" class="btn btn-secondary btn-lg">Sign In to Studio</a>
        </div>
      </div>

      <div class="hero-card-mock">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <strong style="font-size:0.95rem;">Live Studio Capabilities</strong>
          <span style="font-size:0.75rem;color:#a5b4fc;background:rgba(99,102,241,.25);padding:3px 9px;border-radius:999px;">A4 Ready</span>
        </div>
        <ul style="margin:0;padding-left:18px;color:#cbd5e1;font-size:0.9rem;line-height:1.9;">
          <li>3 Instant Templates: Classic, Modern Two-Column &amp; Minimalist</li>
          <li>Live Font, Color, Heading Style &amp; Alignment Controls</li>
          <li>Dynamic Education &amp; Project Rows + VTU CGPA Converter</li>
          <li>Photo Upload with Instant Browser Preview &amp; MIME Security</li>
          <li>One-Click Print View &amp; Dompdf A4 Download</li>
        </ul>
      </div>
    </div>
  </section>

  <section class="features-section">
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon">01</div>
        <h3 style="margin:0 0 8px;font-size:1.05rem;">Split-Screen Live Preview</h3>
        <p style="margin:0;color:#475569;font-size:0.88rem;">
          See every keystroke, photograph, and style adjustment update instantly on an A4 canvas powered by jQuery.
        </p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">02</div>
        <h3 style="margin:0 0 8px;font-size:1.05rem;">CGPA &amp; Completeness Meter</h3>
        <p style="margin:0;color:#475569;font-size:0.88rem;">
          Convert CGPA to percentage using the VTU formula or custom multipliers while tracking bio-data strength in real time.
        </p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">03</div>
        <h3 style="margin:0 0 8px;font-size:1.05rem;">Strict User Isolation</h3>
        <p style="margin:0;color:#475569;font-size:0.88rem;">
          Session-protected routes, prepared PDO queries scoped to your user ID, and bcrypt password hashing.
        </p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">04</div>
        <h3 style="margin:0 0 8px;font-size:1.05rem;">Print &amp; PDF Export</h3>
        <p style="margin:0;color:#475569;font-size:0.88rem;">
          Print cleanly with zero browser chrome or stream a formatted A4 PDF via Dompdf with embedded portraits.
        </p>
      </div>
    </div>
  </section>
</body>
</html>
