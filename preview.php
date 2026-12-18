<?php
/**
 * BioCraft Studio - Print-Friendly Preview View (Protected)
 * Includes automated Bio-data Quality & Readiness Analyzer (hidden when printing).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/biodata_renderer.php';

$bundle   = fetch_user_biodata_bundle($pdo, $currentUserId);
$biodata  = $bundle['biodata'];
$styles   = $bundle['styles'];
$analysis = analyze_biodata_quality($biodata);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Preview &amp; Print — <?php echo e($biodata['full_name'] ?: 'BioCraft Studio'); ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/templates.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <main class="preview-page-shell">
    <div class="preview-action-bar no-print">
      <div>
        <strong style="font-size:1rem;color:#0f172a;">Print-Ready Bio-data Preview</strong>
        <span style="display:block;font-size:0.82rem;color:#64748b;">
          UI chrome and quality analyzer hide automatically when printing on A4 paper.
        </span>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="builder.php" class="btn btn-secondary">Edit in Studio</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Print Bio-data</button>
        <a href="download_pdf.php" class="btn btn-success">Download PDF</a>
      </div>
    </div>

    <!-- Bio-data Quality & Readiness Analyzer -->
    <section class="analyzer-card no-print" aria-label="Bio-data Quality Analysis">
      <div class="analyzer-header">
        <div>
          <strong style="font-size:0.98rem;color:#0f172a;">Bio-data Quality Analysis</strong>
          <span style="display:block;font-size:0.84rem;color:#475569;margin-top:2px;">
            <?php echo e($analysis['summary']); ?>
          </span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <span class="verdict-badge verdict-<?php echo e($analysis['tier']); ?>">
            <?php echo e($analysis['verdict']); ?>
          </span>
          <strong style="font-size:1.05rem;color:#0f172a;"><?php echo (int) $analysis['score']; ?>/100</strong>
        </div>
      </div>

      <div class="progress-track" role="progressbar" aria-valuenow="<?php echo (int) $analysis['score']; ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-fill" style="width: <?php echo (int) $analysis['score']; ?>%;"></div>
      </div>

      <div class="analyzer-columns">
        <div class="analyzer-box">
          <h4>What Looks Good</h4>
          <?php if (!empty($analysis['strengths'])): ?>
            <ul>
              <?php foreach ($analysis['strengths'] as $str): ?>
                <li><?php echo e($str); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p style="margin:0;color:#64748b;">Fill in your core sections in the Studio to build profile strengths.</p>
          <?php endif; ?>
        </div>

        <div class="analyzer-box">
          <h4>Suggestions to Improve</h4>
          <?php if (!empty($analysis['recommendations'])): ?>
            <ul>
              <?php foreach ($analysis['recommendations'] as $rec): ?>
                <li><?php echo e($rec); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p style="margin:0;color:#065f46;font-weight:600;">No gaps found — your bio-data meets all quality checks!</p>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <div class="preview-sheet-center">
      <?php echo render_biodata_html($biodata, $styles, false); ?>
    </div>
  </main>
</body>
</html>
