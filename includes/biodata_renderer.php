<?php
/**
 * BioCraft Studio - Shared Bio-data HTML Renderer
 * Supports both Browser Preview (Flex/Grid) and Dompdf (Table-safe A4 Layout).
 */

declare(strict_types=1);

if (!function_exists('parse_lines_or_items')) {
    function parse_lines_or_items(?string $raw): array
    {
        $raw = trim((string) ($raw ?? ''));
        if ($raw === '') {
            return [];
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t !== '') {
                $out[] = $t;
            }
        }
        return $out;
    }
}

if (!function_exists('parse_csv_tags')) {
    function parse_csv_tags(?string $raw): array
    {
        $raw = trim((string) ($raw ?? ''));
        if ($raw === '') {
            return [];
        }
        $parts = explode(',', $raw);
        $out = [];
        foreach ($parts as $p) {
            $t = trim($p);
            if ($t !== '') {
                $out[] = $t;
            }
        }
        return $out;
    }
}

if (!function_exists('render_biodata_html')) {
    /**
     * Renders the bio-data document HTML.
     *
     * @param array $biodata Normalized bio-data array
     * @param array $styles  Normalized styles array
     * @param bool  $forPdf  True when rendering for Dompdf
     */
    function render_biodata_html(array $biodata, array $styles, bool $forPdf = false): string
    {
        $template     = (string) ($styles['template_name'] ?? 'classic');
        $fontFamily   = (string) ($styles['font_family'] ?? 'Inter, Arial, sans-serif');
        $fontSize     = (int) ($styles['font_size'] ?? 13);
        $fontColor    = (string) ($styles['font_color'] ?? '#1e293b');
        $bgColor      = (string) ($styles['bg_color'] ?? '#ffffff');
        $headingStyle = (string) ($styles['heading_style'] ?? 'underline');
        $textAlign    = (string) ($styles['text_align'] ?? 'left');

        $fullName       = trim((string) ($biodata['full_name'] ?? '')) ?: 'Your Full Name';
        $dob            = format_display_date((string) ($biodata['dob'] ?? ''), 'd M Y');
        $gender         = trim((string) ($biodata['gender'] ?? ''));
        $phone          = trim((string) ($biodata['phone'] ?? ''));
        $contactEmail   = trim((string) ($biodata['contact_email'] ?? ''));
        $portfolioUrl   = trim((string) ($biodata['portfolio_url'] ?? ''));
        $address        = trim((string) ($biodata['address'] ?? ''));
        $objective      = trim((string) ($biodata['objective'] ?? ''));
        $skillsList     = parse_csv_tags((string) ($biodata['skills'] ?? ''));
        $hobbies        = trim((string) ($biodata['hobbies'] ?? ''));
        $languagesKnown = trim((string) ($biodata['languages_known'] ?? ''));
        $otherInfo      = trim((string) ($biodata['other_info'] ?? ''));
        $achievements   = parse_lines_or_items((string) ($biodata['achievements'] ?? ''));
        $education      = is_array($biodata['education'] ?? null) ? $biodata['education'] : [];
        $projects       = is_array($biodata['projects'] ?? null) ? $biodata['projects'] : [];

        $photoSrc = '';
        if (!empty($biodata['photo_path'])) {
            if ($forPdf) {
                $photoSrc = (string) (encode_image_base64((string) $biodata['photo_path']) ?? '');
            } else {
                $photoSrc = (string) $biodata['photo_path'];
            }
        }

        if ($forPdf) {
            return render_biodata_pdf_html(
                $template,
                $fontFamily,
                $fontSize,
                $fontColor,
                $bgColor,
                $headingStyle,
                $textAlign,
                $fullName,
                $dob,
                $gender,
                $phone,
                $contactEmail,
                $portfolioUrl,
                $address,
                $objective,
                $skillsList,
                $hobbies,
                $languagesKnown,
                $otherInfo,
                $achievements,
                $education,
                $projects,
                $photoSrc
            );
        }

        $sheetStyle = sprintf(
            '--bio-font:%s; --bio-size:%dpx; --bio-color:%s; --bio-bg:%s; --bio-align:%s;',
            e($fontFamily),
            $fontSize,
            e($fontColor),
            e($bgColor),
            e($textAlign)
        );

        $classes = sprintf(
            'biodata-sheet template-%s heading-%s',
            e($template),
            e($headingStyle)
        );

        ob_start();
        ?>
        <div id="liveBiodataSheet" class="<?php echo $classes; ?>" style="<?php echo $sheetStyle; ?>">
          <?php if ($template === 'modern'): ?>
            <aside class="bio-sidebar">
              <div class="bio-sidebar-photo">
                <?php if ($photoSrc !== ''): ?>
                  <img src="<?php echo e($photoSrc); ?>" alt="Profile Photograph" class="bio-photo">
                <?php else: ?>
                  <div class="bio-photo-placeholder">Photo</div>
                <?php endif; ?>
              </div>

              <div class="bio-section">
                <h2 class="bio-section-title">Personal Info</h2>
                <ul class="bio-sidebar-list">
                  <?php if ($contactEmail !== ''): ?><li><strong>Email:</strong> <?php echo e($contactEmail); ?></li><?php endif; ?>
                  <?php if ($phone !== ''): ?><li><strong>Phone:</strong> <?php echo e($phone); ?></li><?php endif; ?>
                  <?php if ($dob !== ''): ?><li><strong>DOB:</strong> <?php echo e($dob); ?></li><?php endif; ?>
                  <?php if ($gender !== ''): ?><li><strong>Gender:</strong> <?php echo e($gender); ?></li><?php endif; ?>
                  <?php if ($portfolioUrl !== ''): ?><li><strong>Portfolio:</strong> <?php echo e($portfolioUrl); ?></li><?php endif; ?>
                  <?php if ($languagesKnown !== ''): ?><li><strong>Languages:</strong> <?php echo e($languagesKnown); ?></li><?php endif; ?>
                  <?php if ($address !== ''): ?><li><strong>Address:</strong> <?php echo nl2br(e($address)); ?></li><?php endif; ?>
                </ul>
              </div>

              <?php if (!empty($skillsList)): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Technical Skills</h2>
                  <div class="bio-skills-list">
                    <?php foreach ($skillsList as $skill): ?>
                      <span class="bio-skill-chip"><?php echo e($skill); ?></span>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($hobbies !== ''): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Hobbies</h2>
                  <p><?php echo nl2br(e($hobbies)); ?></p>
                </div>
              <?php endif; ?>
            </aside>

            <div class="bio-main">
              <h1 class="bio-name"><?php echo e($fullName); ?></h1>

              <?php if ($objective !== ''): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Career Objective</h2>
                  <p><?php echo nl2br(e($objective)); ?></p>
                </div>
              <?php endif; ?>

              <?php if (!empty($education)): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Education</h2>
                  <?php foreach ($education as $edu): ?>
                    <div class="bio-item">
                      <div class="bio-item-head">
                        <span class="bio-item-title"><?php echo e((string) ($edu['degree'] ?? '')); ?></span>
                        <span class="bio-item-badge"><?php echo e((string) ($edu['year'] ?? '')); ?></span>
                      </div>
                      <div class="bio-item-sub">
                        <?php echo e((string) ($edu['institution'] ?? '')); ?>
                        <?php if (!empty($edu['score'])): ?>
                          &bull; Score: <strong><?php echo e((string) $edu['score']); ?></strong>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($projects)): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Projects</h2>
                  <?php foreach ($projects as $proj): ?>
                    <div class="bio-item">
                      <div class="bio-item-head">
                        <span class="bio-item-title"><?php echo e((string) ($proj['title'] ?? '')); ?></span>
                        <?php if (!empty($proj['tech_stack'])): ?>
                          <span class="bio-item-badge"><?php echo e((string) $proj['tech_stack']); ?></span>
                        <?php endif; ?>
                      </div>
                      <?php if (!empty($proj['description'])): ?>
                        <p class="bio-item-sub" style="margin-bottom:0;"><?php echo nl2br(e((string) $proj['description'])); ?></p>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($achievements)): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Achievements</h2>
                  <ul class="bio-bullets">
                    <?php foreach ($achievements as $ach): ?>
                      <li><?php echo e($ach); ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <?php if ($otherInfo !== ''): ?>
                <div class="bio-section">
                  <h2 class="bio-section-title">Other Relevant Information</h2>
                  <p><?php echo nl2br(e($otherInfo)); ?></p>
                </div>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <header class="bio-header">
              <div>
                <h1 class="bio-name"><?php echo e($fullName); ?></h1>
                <div class="bio-contact-line">
                  <?php if ($contactEmail !== ''): ?><span>Email: <?php echo e($contactEmail); ?></span><?php endif; ?>
                  <?php if ($phone !== ''): ?><span>Phone: <?php echo e($phone); ?></span><?php endif; ?>
                  <?php if ($portfolioUrl !== ''): ?><span>Link: <?php echo e($portfolioUrl); ?></span><?php endif; ?>
                  <?php if ($address !== ''): ?><span>Address: <?php echo e($address); ?></span><?php endif; ?>
                </div>
              </div>
              <?php if ($photoSrc !== ''): ?>
                <img src="<?php echo e($photoSrc); ?>" alt="Profile Photograph" class="bio-photo">
              <?php else: ?>
                <div class="bio-photo-placeholder">Photo</div>
              <?php endif; ?>
            </header>

            <?php if ($dob !== '' || $gender !== '' || $languagesKnown !== ''): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Personal Details</h2>
                <div class="bio-meta-grid">
                  <?php if ($dob !== ''): ?><div class="bio-meta-item"><strong>Date of Birth:</strong> <?php echo e($dob); ?></div><?php endif; ?>
                  <?php if ($gender !== ''): ?><div class="bio-meta-item"><strong>Gender:</strong> <?php echo e($gender); ?></div><?php endif; ?>
                  <?php if ($languagesKnown !== ''): ?><div class="bio-meta-item"><strong>Languages Known:</strong> <?php echo e($languagesKnown); ?></div><?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($objective !== ''): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Career Objective</h2>
                <p><?php echo nl2br(e($objective)); ?></p>
              </div>
            <?php endif; ?>

            <?php if (!empty($education)): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Education</h2>
                <?php foreach ($education as $edu): ?>
                  <div class="bio-item">
                    <div class="bio-item-head">
                      <span class="bio-item-title"><?php echo e((string) ($edu['degree'] ?? '')); ?></span>
                      <span class="bio-item-badge"><?php echo e((string) ($edu['year'] ?? '')); ?></span>
                    </div>
                    <div class="bio-item-sub">
                      <?php echo e((string) ($edu['institution'] ?? '')); ?>
                      <?php if (!empty($edu['score'])): ?>
                        &bull; Score: <strong><?php echo e((string) $edu['score']); ?></strong>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($skillsList)): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Technical Skills</h2>
                <div class="bio-skills-list">
                  <?php foreach ($skillsList as $skill): ?>
                    <span class="bio-skill-chip"><?php echo e($skill); ?></span>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if (!empty($projects)): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Projects</h2>
                <?php foreach ($projects as $proj): ?>
                  <div class="bio-item">
                    <div class="bio-item-head">
                      <span class="bio-item-title"><?php echo e((string) ($proj['title'] ?? '')); ?></span>
                      <?php if (!empty($proj['tech_stack'])): ?>
                        <span class="bio-item-badge"><?php echo e((string) $proj['tech_stack']); ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($proj['description'])): ?>
                      <p class="bio-item-sub" style="margin-bottom:0;"><?php echo nl2br(e((string) $proj['description'])); ?></p>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($achievements)): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Achievements</h2>
                <ul class="bio-bullets">
                  <?php foreach ($achievements as $ach): ?>
                    <li><?php echo e($ach); ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <?php if ($hobbies !== ''): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Hobbies &amp; Interests</h2>
                <p><?php echo nl2br(e($hobbies)); ?></p>
              </div>
            <?php endif; ?>

            <?php if ($otherInfo !== ''): ?>
              <div class="bio-section">
                <h2 class="bio-section-title">Other Relevant Information</h2>
                <p><?php echo nl2br(e($otherInfo)); ?></p>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}

if (!function_exists('render_biodata_pdf_html')) {
    /**
     * Generates self-contained A4 HTML tailored for Dompdf table-based rendering.
     */
    function render_biodata_pdf_html(
        string $template,
        string $fontFamily,
        int $fontSize,
        string $fontColor,
        string $bgColor,
        string $headingStyle,
        string $textAlign,
        string $fullName,
        string $dob,
        string $gender,
        string $phone,
        string $contactEmail,
        string $portfolioUrl,
        string $address,
        string $objective,
        array $skillsList,
        string $hobbies,
        string $languagesKnown,
        string $otherInfo,
        array $achievements,
        array $education,
        array $projects,
        string $photoSrc
    ): string {
        $fontsMap = allowed_font_families();
        $pdfFont = $fontsMap[$fontFamily]['pdf_font'] ?? 'DejaVu Sans, Helvetica, Arial, sans-serif';

        $headingCss = match ($headingStyle) {
            'accent-bar'     => 'border-left: 4px solid #4f46e5; padding: 3px 0 3px 10px;',
            'uppercase-bold' => 'text-transform: uppercase; letter-spacing: 1.4px; font-weight: bold; border-bottom: 1px solid #94a3b8; padding-bottom: 4px;',
            'minimal'        => 'font-weight: bold; border-bottom: none; margin-bottom: 6px;',
            default          => 'border-bottom: 2px solid ' . $fontColor . '; padding-bottom: 4px;',
        };

        ob_start();
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>BioData - <?php echo e($fullName); ?></title>
  <style>
    @page {
      size: A4 portrait;
      margin: 14mm;
    }
    body {
      margin: 0;
      padding: 18px 22px;
      background-color: <?php echo e($bgColor); ?>;
      color: <?php echo e($fontColor); ?>;
      font-family: <?php echo $pdfFont; ?>;
      font-size: <?php echo $fontSize; ?>px;
      text-align: <?php echo e($textAlign); ?>;
      line-height: 1.5;
    }
    table, td, th, p, li, div, span {
      color: <?php echo e($fontColor); ?>;
      font-family: <?php echo $pdfFont; ?>;
      font-size: <?php echo $fontSize; ?>px;
      text-align: <?php echo e($textAlign); ?>;
    }
    h1, h2, h3, p, ul { margin-top: 0; }
    .bio-name {
      font-size: <?php echo $fontSize + 9; ?>px;
      font-weight: bold;
      margin-bottom: 6px;
    }
    .bio-section {
      margin-bottom: 16px;
      <?php if ($template === 'minimal'): ?>
      border-top: 1px solid #cbd5e1;
      padding-top: 10px;
      <?php endif; ?>
    }
    .bio-section-title {
      font-size: <?php echo $fontSize + 2; ?>px;
      font-weight: bold;
      margin-bottom: 8px;
      <?php echo $headingCss; ?>
    }
    .bio-photo {
      width: 96px;
      height: 112px;
      border: 1px solid #94a3b8;
      border-radius: <?php echo $template === 'classic' ? '4px' : '48px'; ?>;
    }
    .bio-item {
      margin-bottom: 10px;
    }
    .bio-item-table {
      width: 100%;
      border-collapse: collapse;
    }
    .bio-skill-chip {
      display: inline-block;
      padding: 2px 8px;
      margin: 0 4px 5px 0;
      border: 1px solid #94a3b8;
      border-radius: 3px;
      font-size: <?php echo max(10, $fontSize - 1); ?>px;
    }
    .bio-bullets {
      padding-left: 18px;
      margin: 0;
    }
    .bio-bullets li {
      margin-bottom: 3px;
    }
    .header-classic {
      border-bottom: 2px solid <?php echo e($fontColor); ?>;
      padding-bottom: 12px;
      margin-bottom: 16px;
    }
    .modern-table {
      width: 100%;
      border-collapse: collapse;
    }
    .modern-sidebar {
      width: 34%;
      vertical-align: top;
      border-right: 1px solid #94a3b8;
      padding: 14px 14px 14px 0;
    }
    .modern-main {
      width: 66%;
      vertical-align: top;
      padding: 14px 0 14px 18px;
    }
  </style>
</head>
<body>
<?php if ($template === 'modern'): ?>
  <table class="modern-table">
    <tr>
      <td class="modern-sidebar">
        <?php if ($photoSrc !== ''): ?>
          <div style="text-align:center;margin-bottom:14px;">
            <img src="<?php echo $photoSrc; ?>" alt="Photo" class="bio-photo" style="width:104px;height:104px;border-radius:52px;">
          </div>
        <?php endif; ?>

        <div class="bio-section">
          <div class="bio-section-title">Personal Info</div>
          <?php if ($contactEmail !== ''): ?><p style="margin-bottom:5px;"><strong>Email:</strong> <?php echo e($contactEmail); ?></p><?php endif; ?>
          <?php if ($phone !== ''): ?><p style="margin-bottom:5px;"><strong>Phone:</strong> <?php echo e($phone); ?></p><?php endif; ?>
          <?php if ($dob !== ''): ?><p style="margin-bottom:5px;"><strong>DOB:</strong> <?php echo e($dob); ?></p><?php endif; ?>
          <?php if ($gender !== ''): ?><p style="margin-bottom:5px;"><strong>Gender:</strong> <?php echo e($gender); ?></p><?php endif; ?>
          <?php if ($portfolioUrl !== ''): ?><p style="margin-bottom:5px;"><strong>Portfolio:</strong> <?php echo e($portfolioUrl); ?></p><?php endif; ?>
          <?php if ($languagesKnown !== ''): ?><p style="margin-bottom:5px;"><strong>Languages:</strong> <?php echo e($languagesKnown); ?></p><?php endif; ?>
          <?php if ($address !== ''): ?><p style="margin-bottom:0;"><strong>Address:</strong> <?php echo nl2br(e($address)); ?></p><?php endif; ?>
        </div>

        <?php if (!empty($skillsList)): ?>
          <div class="bio-section">
            <div class="bio-section-title">Technical Skills</div>
            <div>
              <?php foreach ($skillsList as $skill): ?>
                <span class="bio-skill-chip"><?php echo e($skill); ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($hobbies !== ''): ?>
          <div class="bio-section">
            <div class="bio-section-title">Hobbies</div>
            <p style="margin-bottom:0;"><?php echo nl2br(e($hobbies)); ?></p>
          </div>
        <?php endif; ?>
      </td>

      <td class="modern-main">
        <div class="bio-name"><?php echo e($fullName); ?></div>

        <?php if ($objective !== ''): ?>
          <div class="bio-section">
            <div class="bio-section-title">Career Objective</div>
            <p><?php echo nl2br(e($objective)); ?></p>
          </div>
        <?php endif; ?>

        <?php if (!empty($education)): ?>
          <div class="bio-section">
            <div class="bio-section-title">Education</div>
            <?php foreach ($education as $edu): ?>
              <div class="bio-item">
                <table class="bio-item-table">
                  <tr>
                    <td><strong><?php echo e((string) ($edu['degree'] ?? '')); ?></strong></td>
                    <td style="text-align:right;font-weight:bold;"><?php echo e((string) ($edu['year'] ?? '')); ?></td>
                  </tr>
                </table>
                <div>
                  <?php echo e((string) ($edu['institution'] ?? '')); ?>
                  <?php if (!empty($edu['score'])): ?>
                    &bull; Score: <strong><?php echo e((string) $edu['score']); ?></strong>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($projects)): ?>
          <div class="bio-section">
            <div class="bio-section-title">Projects</div>
            <?php foreach ($projects as $proj): ?>
              <div class="bio-item">
                <table class="bio-item-table">
                  <tr>
                    <td><strong><?php echo e((string) ($proj['title'] ?? '')); ?></strong></td>
                    <td style="text-align:right;"><?php echo e((string) ($proj['tech_stack'] ?? '')); ?></td>
                  </tr>
                </table>
                <?php if (!empty($proj['description'])): ?>
                  <p style="margin-bottom:0;"><?php echo nl2br(e((string) $proj['description'])); ?></p>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($achievements)): ?>
          <div class="bio-section">
            <div class="bio-section-title">Achievements</div>
            <ul class="bio-bullets">
              <?php foreach ($achievements as $ach): ?>
                <li><?php echo e($ach); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($otherInfo !== ''): ?>
          <div class="bio-section">
            <div class="bio-section-title">Other Relevant Information</div>
            <p style="margin-bottom:0;"><?php echo nl2br(e($otherInfo)); ?></p>
          </div>
        <?php endif; ?>
      </td>
    </tr>
  </table>
<?php else: ?>
  <table class="bio-item-table <?php echo $template === 'classic' ? 'header-classic' : ''; ?>" style="margin-bottom:16px;">
    <tr>
      <td style="vertical-align:middle;">
        <div class="bio-name"><?php echo e($fullName); ?></div>
        <div>
          <?php if ($contactEmail !== ''): ?>Email: <?php echo e($contactEmail); ?> &nbsp;|&nbsp; <?php endif; ?>
          <?php if ($phone !== ''): ?>Phone: <?php echo e($phone); ?><?php endif; ?>
          <?php if ($portfolioUrl !== ''): ?> &nbsp;|&nbsp; <?php echo e($portfolioUrl); ?><?php endif; ?>
        </div>
        <?php if ($address !== ''): ?>
          <div style="margin-top:3px;">Address: <?php echo e($address); ?></div>
        <?php endif; ?>
      </td>
      <?php if ($photoSrc !== ''): ?>
        <td style="width:110px;text-align:right;vertical-align:top;">
          <img src="<?php echo $photoSrc; ?>" alt="Photo" class="bio-photo">
        </td>
      <?php endif; ?>
    </tr>
  </table>

  <?php if ($dob !== '' || $gender !== '' || $languagesKnown !== ''): ?>
    <div class="bio-section">
      <div class="bio-section-title">Personal Details</div>
      <table class="bio-item-table">
        <tr>
          <?php if ($dob !== ''): ?><td><strong>Date of Birth:</strong> <?php echo e($dob); ?></td><?php endif; ?>
          <?php if ($gender !== ''): ?><td><strong>Gender:</strong> <?php echo e($gender); ?></td><?php endif; ?>
          <?php if ($languagesKnown !== ''): ?><td><strong>Languages:</strong> <?php echo e($languagesKnown); ?></td><?php endif; ?>
        </tr>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($objective !== ''): ?>
    <div class="bio-section">
      <div class="bio-section-title">Career Objective</div>
      <p><?php echo nl2br(e($objective)); ?></p>
    </div>
  <?php endif; ?>

  <?php if (!empty($education)): ?>
    <div class="bio-section">
      <div class="bio-section-title">Education</div>
      <?php foreach ($education as $edu): ?>
        <div class="bio-item">
          <table class="bio-item-table">
            <tr>
              <td><strong><?php echo e((string) ($edu['degree'] ?? '')); ?></strong></td>
              <td style="text-align:right;font-weight:bold;"><?php echo e((string) ($edu['year'] ?? '')); ?></td>
            </tr>
          </table>
          <div>
            <?php echo e((string) ($edu['institution'] ?? '')); ?>
            <?php if (!empty($edu['score'])): ?>
              &bull; Score: <strong><?php echo e((string) $edu['score']); ?></strong>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($skillsList)): ?>
    <div class="bio-section">
      <div class="bio-section-title">Technical Skills</div>
      <div>
        <?php foreach ($skillsList as $skill): ?>
          <span class="bio-skill-chip"><?php echo e($skill); ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($projects)): ?>
    <div class="bio-section">
      <div class="bio-section-title">Projects</div>
      <?php foreach ($projects as $proj): ?>
        <div class="bio-item">
          <table class="bio-item-table">
            <tr>
              <td><strong><?php echo e((string) ($proj['title'] ?? '')); ?></strong></td>
              <td style="text-align:right;"><?php echo e((string) ($proj['tech_stack'] ?? '')); ?></td>
            </tr>
          </table>
          <?php if (!empty($proj['description'])): ?>
            <p style="margin-bottom:0;"><?php echo nl2br(e((string) $proj['description'])); ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($achievements)): ?>
    <div class="bio-section">
      <div class="bio-section-title">Achievements</div>
      <ul class="bio-bullets">
        <?php foreach ($achievements as $ach): ?>
          <li><?php echo e($ach); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($hobbies !== ''): ?>
    <div class="bio-section">
      <div class="bio-section-title">Hobbies &amp; Interests</div>
      <p style="margin-bottom:0;"><?php echo nl2br(e($hobbies)); ?></p>
    </div>
  <?php endif; ?>

  <?php if ($otherInfo !== ''): ?>
    <div class="bio-section">
      <div class="bio-section-title">Other Relevant Information</div>
      <p style="margin-bottom:0;"><?php echo nl2br(e($otherInfo)); ?></p>
    </div>
  <?php endif; ?>
<?php endif; ?>
</body>
</html>
        <?php
        return (string) ob_get_clean();
    }
}
