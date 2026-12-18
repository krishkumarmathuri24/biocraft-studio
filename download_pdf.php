<?php
/**
 * BioCraft Studio - Dynamic A4 PDF Download via Dompdf (Protected)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/biodata_renderer.php';

$bundle  = fetch_user_biodata_bundle($pdo, $currentUserId);
$biodata = $bundle['biodata'];
$styles  = $bundle['styles'];

// Locate Dompdf (Composer vendor/autoload.php or standalone dompdf/autoload.inc.php)
$composerAutoload   = __DIR__ . '/vendor/autoload.php';
$standaloneAutoload = __DIR__ . '/dompdf/autoload.inc.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} elseif (is_file($standaloneAutoload)) {
    require_once $standaloneAutoload;
}

if (!class_exists(\Dompdf\Dompdf::class)) {
    http_response_code(503);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dompdf Setup Required — BioCraft Studio</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>
  <main class="page-container" style="max-width:760px;">
    <div class="panel-card">
      <h1 style="margin-top:0;font-size:1.35rem;">Dompdf Library Not Installed Yet</h1>
      <p style="color:#475569;">
        To enable server-side A4 PDF downloads (<code>BioData_Name.pdf</code>), install <strong>Dompdf</strong> inside this project folder:
      </p>
      <div style="background:#0f172a;color:#e2e8f0;padding:14px 16px;border-radius:8px;font-family:monospace;font-size:0.9rem;margin:14px 0;">
        composer require dompdf/dompdf
      </div>
      <p style="color:#475569;font-size:0.9rem;">
        <strong>Standalone fallback (without Composer):</strong> Download the latest Dompdf release archive, extract it into <code>htdocs/biocraft-studio/dompdf/</code> so <code>dompdf/autoload.inc.php</code> exists, and retry.
      </p>
      <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap;">
        <a href="preview.php" class="btn btn-primary">Use Print &rarr; Save as PDF Now</a>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
      </div>
    </div>
  </main>
</body>
</html>
    <?php
    exit;
}

$html = render_biodata_html($biodata, $styles, true);

$options = new \Dompdf\Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$safeName = sanitize_filename_part((string) ($biodata['full_name'] ?? 'User'));
$filename = 'BioData_' . $safeName . '.pdf';

if (isset($_GET['stream_blob']) && $_GET['stream_blob'] === '1') {
    $pdfBytes = $dompdf->output();
    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . strlen($pdfBytes));
    header('X-Pdf-Filename: ' . $filename);
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo $pdfBytes;
    exit;
}

$attachment = !(isset($_GET['view']) && $_GET['view'] === '1');
$dompdf->stream($filename, ['Attachment' => $attachment]);
exit;
