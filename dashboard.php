<?php
/**
 * BioCraft Studio - User Dashboard (Protected)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';

$dashboardNotice = '';
$dashboardError  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_biodata') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $dashboardError = 'Invalid security token. Please try again.';
    } else {
        $stmtPhoto = $pdo->prepare('SELECT photo_path FROM biodata WHERE user_id = :user_id LIMIT 1');
        $stmtPhoto->execute([':user_id' => $currentUserId]);
        $oldPhoto = (string) ($stmtPhoto->fetch()['photo_path'] ?? '');

        $stmtDel = $pdo->prepare('DELETE FROM biodata WHERE user_id = :user_id');
        $stmtDel->execute([':user_id' => $currentUserId]);

        $stmtResetStyle = $pdo->prepare(
            "UPDATE biodata_styles
             SET template_name = 'classic',
                 font_family = 'Inter, Arial, sans-serif',
                 font_size = 13,
                 font_color = '#1e293b',
                 bg_color = '#ffffff',
                 heading_style = 'underline',
                 text_align = 'left'
             WHERE user_id = :user_id"
        );
        $stmtResetStyle->execute([':user_id' => $currentUserId]);

        if ($oldPhoto !== '') {
            $uploadsDir = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
            $oldFull = $uploadsDir ? realpath($uploadsDir . DIRECTORY_SEPARATOR . basename($oldPhoto)) : false;
            if ($oldFull && $uploadsDir && str_starts_with($oldFull, $uploadsDir) && is_file($oldFull)) {
                @unlink($oldFull);
            }
        }
        $dashboardNotice = 'Your saved bio-data and style preferences have been reset.';
    }
}

$bundle       = fetch_user_biodata_bundle($pdo, $currentUserId);
$user         = $bundle['user'];
$biodata      = $bundle['biodata'];
$styles       = $bundle['styles'];
$completeness = calculate_biodata_completeness($biodata);
$analysis     = analyze_biodata_quality($biodata);
$templates    = allowed_templates();

$stmtCount = $pdo->query('SELECT COUNT(*) AS total_users FROM users');
$totalUsers = (int) ($stmtCount->fetch()['total_users'] ?? 0);

$lastLoginDisplay = !empty($user['last_login'])
    ? format_display_date((string) $user['last_login'], 'd M Y, h:i A')
    : 'First active session';

$prevLoginNote = !empty($_SESSION['previous_last_login'])
    ? 'Previous login: ' . format_display_date((string) $_SESSION['previous_last_login'], 'd M Y, h:i A')
    : 'Welcome to your first BioCraft session';

$templateLabel = $templates[$styles['template_name']]['label'] ?? 'Classic Formal';
$pct = (int) $completeness['percentage'];
$strengthLabel = $pct >= 85 ? 'Strong & Ready' : ($pct >= 50 ? 'Good Progress' : 'Needs Details');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — BioCraft Studio</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <main class="page-container">
    <div class="dashboard-header">
      <div>
        <h1>Welcome, <?php echo e((string) $user['name']); ?></h1>
        <p>Manage your bio-data profile, customization styles, and print-ready exports.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="builder.php" class="btn btn-primary">Edit / Customize Bio-data</a>
        <a href="download_pdf.php" class="btn btn-success">Download PDF</a>
      </div>
    </div>

    <?php if ($dashboardNotice !== ''): ?>
      <div class="alert alert-success" role="status"><?php echo e($dashboardNotice); ?></div>
    <?php endif; ?>
    <?php if ($dashboardError !== ''): ?>
      <div class="alert alert-error" role="alert"><?php echo e($dashboardError); ?></div>
    <?php endif; ?>

    <section class="stats-grid" aria-label="Account Overview">
      <div class="stat-card">
        <div class="stat-label">Last Login Date &amp; Time</div>
        <div class="stat-value" style="font-size:1.18rem;"><?php echo e($lastLoginDisplay); ?></div>
        <div class="stat-meta"><?php echo e($prevLoginNote); ?></div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Total Registered Users</div>
        <div class="stat-value"><?php echo e((string) $totalUsers); ?></div>
        <div class="stat-meta">Active accounts in BioCraft Studio</div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Active Template Style</div>
        <div class="stat-value" style="font-size:1.18rem;"><?php echo e($templateLabel); ?></div>
        <div class="stat-meta">
          <?php echo !empty($biodata['updated_at']) ? 'Saved ' . e(format_display_date((string) $biodata['updated_at'], 'd M Y, h:i A')) : 'Not saved to database yet'; ?>
        </div>
      </div>
    </section>

    <section class="dashboard-main-grid">
      <div class="panel-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;flex-wrap:wrap;">
          <h2 style="margin:0;">Bio-data Completeness &amp; Quality</h2>
          <div style="display:flex;align-items:center;gap:8px;">
            <span class="verdict-badge verdict-<?php echo e($analysis['tier']); ?>">
              <?php echo e($analysis['verdict']); ?>
            </span>
            <span style="font-weight:700;color:#4f46e5;font-size:1.05rem;">
              <?php echo (int) $analysis['score']; ?>/100
            </span>
          </div>
        </div>

        <div class="progress-track" role="progressbar" aria-valuenow="<?php echo (int) $analysis['score']; ?>" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-fill" style="width: <?php echo (int) $analysis['score']; ?>%;"></div>
        </div>

        <p style="margin:12px 0 0;font-size:0.86rem;color:#475569;">
          <?php echo e($analysis['summary']); ?> (Completeness: <strong><?php echo $pct; ?>%</strong>)
        </p>

        <div class="checklist-grid">
          <?php foreach ($completeness['completed'] as $item): ?>
            <div class="check-pill done">&#10003; <?php echo e($item); ?></div>
          <?php endforeach; ?>
          <?php foreach ($completeness['missing'] as $item): ?>
            <div class="check-pill todo">&#9675; <?php echo e($item); ?></div>
          <?php endforeach; ?>
        </div>
      </div>

      <aside class="panel-card">
        <h2>Quick Actions</h2>
        <div class="action-stack">
          <a href="builder.php" class="btn btn-primary">Edit / Customize Bio-data</a>
          <a href="preview.php" class="btn btn-secondary">Preview &amp; Print</a>
          <a href="download_pdf.php" class="btn btn-success">Download PDF</a>
          <a href="change_password.php" class="btn btn-secondary">Change Password</a>
          <form method="POST" action="dashboard.php" onsubmit="return confirm('Clear all saved bio-data fields and reset styles to default?');" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="reset_biodata">
            <button type="submit" class="btn btn-danger-outline" style="width:100%;">Reset Saved Bio-data</button>
          </form>
          <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>

        <div style="margin-top:20px;padding-top:16px;border-top:1px solid #e2e8f0;font-size:0.84rem;color:#475569;">
          <strong style="display:block;color:#0f172a;margin-bottom:6px;">Saved Bio-data Snapshot</strong>
          <div>Education entries: <strong><?php echo count($biodata['education']); ?></strong></div>
          <div>Projects listed: <strong><?php echo count($biodata['projects']); ?></strong></div>
          <div>Photo uploaded: <strong><?php echo !empty($biodata['photo_path']) ? 'Yes' : 'No'; ?></strong></div>
        </div>
      </aside>
    </section>
  </main>
</body>
</html>
