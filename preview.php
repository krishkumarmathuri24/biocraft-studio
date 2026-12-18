<?php
/**
 * BioCraft Studio - Print-Friendly Preview View (Protected)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/biodata_renderer.php';

$bundle  = fetch_user_biodata_bundle($pdo, $currentUserId);
$biodata = $bundle['biodata'];
$styles  = $bundle['styles'];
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
          UI chrome hides automatically when printing on A4 paper.
        </span>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="builder.php" class="btn btn-secondary">Edit in Studio</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Print Bio-data</button>
        <a href="download_pdf.php" class="btn btn-success">Download PDF</a>
      </div>
    </div>

    <div class="preview-sheet-center">
      <?php echo render_biodata_html($biodata, $styles, false); ?>
    </div>
  </main>
</body>
</html>
