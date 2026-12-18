<?php
/**
 * BioCraft Studio - Split-Screen Bio-data Builder & Live Customization Studio
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/biodata_renderer.php';

$bundle  = fetch_user_biodata_bundle($pdo, $currentUserId);
$user    = $bundle['user'];
$biodata = $bundle['biodata'];
$styles  = $bundle['styles'];

$educationRows = !empty($biodata['education']) ? $biodata['education'] : [
    ['degree' => '', 'institution' => '', 'year' => '', 'score' => ''],
];
$projectRows = !empty($biodata['projects']) ? $biodata['projects'] : [
    ['title' => '', 'tech_stack' => '', 'description' => ''],
];

$templates     = allowed_templates();
$fontFamilies  = allowed_font_families();
$headingStyles = allowed_heading_styles();
$textAligns    = allowed_text_alignments();
$completeness  = calculate_biodata_completeness($biodata);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bio-data Studio Builder — BioCraft Studio</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/templates.css">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <div id="toastContainer" class="toast-container" aria-live="polite"></div>

  <?php if (!empty($_SESSION['flash_message'])): ?>
    <div class="alert <?php echo ($_SESSION['flash_status'] ?? '') === 'success' ? 'alert-success' : 'alert-error'; ?>" style="margin:12px 24px 0;">
      <?php echo e((string) $_SESSION['flash_message']); ?>
    </div>
    <?php unset($_SESSION['flash_message'], $_SESSION['flash_status']); ?>
  <?php endif; ?>

  <div class="studio-toolbar">
    <div>
      <strong style="font-size:1rem;color:#0f172a;">Live Customization Studio</strong>
      <span style="font-size:0.82rem;color:#64748b;margin-left:8px;">Changes preview immediately on the right</span>
      <span id="unsavedBadge" style="display:none;margin-left:10px;padding:2px 9px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:0.75rem;font-weight:600;border:1px solid #fcd34d;">Unsaved changes</span>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button type="button" id="saveBiodataBtnTop" class="btn btn-primary">Save Bio-data</button>
      <a href="preview.php" class="btn btn-secondary">Preview &amp; Print</a>
      <a href="download_pdf.php" class="btn btn-success">Download PDF</a>
    </div>
  </div>

  <div class="studio-workspace">
    <!-- LEFT PANEL: Tabbed Form & Customization Controls -->
    <section class="studio-left" aria-label="Bio-data Editor">
      <div class="studio-tabs" role="tablist">
        <button type="button" class="tab-btn active" data-tab="tab-personal" role="tab">1. Personal</button>
        <button type="button" class="tab-btn" data-tab="tab-education" role="tab">2. Education</button>
        <button type="button" class="tab-btn" data-tab="tab-skills" role="tab">3. Skills &amp; Hobbies</button>
        <button type="button" class="tab-btn" data-tab="tab-projects" role="tab">4. Projects</button>
        <button type="button" class="tab-btn" data-tab="tab-style" role="tab">5. Customize</button>
      </div>

      <div class="studio-form-scroll">
        <form id="biodataForm" action="save_biodata.php" method="POST" enctype="multipart/form-data" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <input type="hidden" name="remove_photo" id="removePhotoFlag" value="0">

          <!-- TAB 1: Personal Details -->
          <div id="tab-personal" class="tab-pane active">
            <h2 class="section-heading">Personal Details</h2>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="fullName" class="form-label">Full Name <span class="req">*</span></label>
                <input type="text" id="fullName" name="full_name" class="form-control live-input" value="<?php echo e($biodata['full_name']); ?>" placeholder="e.g., Aarav Kulkarni" required>
                <span class="field-error" id="errFullName"></span>
              </div>

              <div class="form-group">
                <label for="dob" class="form-label">Date of Birth</label>
                <input type="date" id="dob" name="dob" class="form-control live-input" value="<?php echo e($biodata['dob']); ?>">
                <span class="field-error" id="errDob"></span>
              </div>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="gender" class="form-label">Gender</label>
                <select id="gender" name="gender" class="form-control live-input">
                  <option value="">Select gender</option>
                  <?php foreach (['Male', 'Female', 'Non-binary', 'Prefer not to say'] as $gOpt): ?>
                    <option value="<?php echo e($gOpt); ?>" <?php echo $biodata['gender'] === $gOpt ? 'selected' : ''; ?>>
                      <?php echo e($gOpt); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label for="phone" class="form-label">Phone Number (10 digits) <span class="req">*</span></label>
                <input type="tel" id="phone" name="phone" class="form-control live-input" value="<?php echo e($biodata['phone']); ?>" placeholder="e.g., 9876543210" maxlength="15" required>
                <span class="field-error" id="errPhone"></span>
              </div>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="contactEmail" class="form-label">Contact Email <span class="req">*</span></label>
                <input type="email" id="contactEmail" name="contact_email" class="form-control live-input" value="<?php echo e($biodata['contact_email']); ?>" placeholder="you@example.com" required>
                <span class="field-error" id="errContactEmail"></span>
              </div>

              <div class="form-group">
                <label for="portfolioUrl" class="form-label">LinkedIn / GitHub / Portfolio URL</label>
                <input type="url" id="portfolioUrl" name="portfolio_url" class="form-control live-input" value="<?php echo e($biodata['portfolio_url']); ?>" placeholder="https://github.com/username">
                <span class="field-error" id="errPortfolioUrl"></span>
              </div>
            </div>

            <div class="form-group">
              <label for="languagesKnown" class="form-label">Languages Known</label>
              <input type="text" id="languagesKnown" name="languages_known" class="form-control live-input" value="<?php echo e($biodata['languages_known']); ?>" placeholder="e.g., English, Kannada, Hindi">
            </div>

            <div class="form-group">
              <label for="address" class="form-label">Address</label>
              <textarea id="address" name="address" class="form-control live-input" rows="2" placeholder="Street, City, State, PIN"><?php echo e($biodata['address']); ?></textarea>
            </div>

            <div class="form-group">
              <label for="objective" class="form-label">Career Objective</label>
              <textarea id="objective" name="objective" class="form-control live-input" rows="3" placeholder="Concise summary of your career goals and strengths..."><?php echo e($biodata['objective']); ?></textarea>
            </div>

            <div class="form-group">
              <label for="photoInput" class="form-label">Photograph Upload (JPG, PNG, WEBP &le; 2MB)</label>
              <div class="photo-upload-box">
                <img id="photoFormThumb"
                     src="<?php echo !empty($biodata['photo_path']) ? e($biodata['photo_path']) : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2272%22 height=%2272%22%3E%3Crect width=%22100%25%22 height=%22100%25%22 fill=%22%23e2e8f0%22/%3E%3Ctext x=%2250%25%22 y=%2254%25%22 font-size=%2212%22 text-anchor=%22middle%22 fill=%22%2364748b%22 font-family=%22Arial%22%3EPhoto%3C/text%3E%3C/svg%3E'; ?>"
                     alt="Photo preview"
                     class="photo-thumb">
                <div style="flex:1;">
                  <input type="file" id="photoInput" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control" style="padding:7px;">
                  <div style="display:flex;align-items:center;justify-content:space-between;margin-top:6px;">
                    <span class="form-hint" style="margin:0;">Instant FileReader preview before upload</span>
                    <button type="button" id="clearPhotoBtn" class="btn btn-sm btn-danger-outline" style="padding:4px 9px;font-size:0.74rem;">Remove</button>
                  </div>
                  <span class="field-error" id="errPhoto"></span>
                </div>
              </div>
              <input type="hidden" id="existingPhotoPath" value="<?php echo e($biodata['photo_path']); ?>">
            </div>
          </div>

          <!-- TAB 2: Education + CGPA Calculator -->
          <div id="tab-education" class="tab-pane">
            <div class="section-heading">
              <span>Education Qualifications</span>
              <button type="button" id="addEducationBtn" class="btn btn-sm btn-primary">+ Add Education</button>
            </div>

            <div id="educationContainer">
              <?php foreach ($educationRows as $idx => $edu): ?>
                <div class="repeater-card education-row">
                  <div class="repeater-header">
                    <span class="repeater-title">Qualification #<span class="row-num"><?php echo $idx + 1; ?></span></span>
                    <button type="button" class="btn btn-sm btn-danger-outline remove-education-btn">Remove</button>
                  </div>
                  <div class="form-grid-2">
                    <div class="form-group">
                      <label class="form-label">Degree / Course</label>
                      <input type="text" name="edu_degree[]" class="form-control edu-degree live-input" value="<?php echo e((string) ($edu['degree'] ?? '')); ?>" placeholder="e.g., B.E. in Computer Science">
                    </div>
                    <div class="form-group">
                      <label class="form-label">Year of Passing</label>
                      <input type="text" name="edu_year[]" class="form-control edu-year live-input" value="<?php echo e((string) ($edu['year'] ?? '')); ?>" placeholder="e.g., 2026">
                    </div>
                  </div>
                  <div class="form-grid-2">
                    <div class="form-group" style="margin-bottom:0;">
                      <label class="form-label">Institution / University</label>
                      <input type="text" name="edu_institution[]" class="form-control edu-institution live-input" value="<?php echo e((string) ($edu['institution'] ?? '')); ?>" placeholder="e.g., VTU Belagavi">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                      <label class="form-label">Score / CGPA / %</label>
                      <input type="text" name="edu_score[]" class="form-control edu-score live-input" value="<?php echo e((string) ($edu['score'] ?? '')); ?>" placeholder="e.g., 8.75 CGPA (80.0%)">
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Built-in CGPA to Percentage Calculator Widget -->
            <div class="cgpa-widget">
              <div class="cgpa-widget-title">CGPA-to-Percentage Calculator (VTU &amp; Custom)</div>
              <div class="form-grid-2">
                <div class="form-group" style="margin-bottom:8px;">
                  <label for="cgpaInput" class="form-label">Enter CGPA (0 – 10)</label>
                  <input type="number" id="cgpaInput" class="form-control" step="0.01" min="0" max="10" placeholder="e.g., 8.65">
                </div>
                <div class="form-group" style="margin-bottom:8px;">
                  <label for="cgpaFormula" class="form-label">Conversion Formula</label>
                  <select id="cgpaFormula" class="form-control">
                    <option value="vtu">VTU: (CGPA - 0.75) &times; 10</option>
                    <option value="10">Standard: CGPA &times; 10</option>
                    <option value="9.5">CBSE / 9.5x: CGPA &times; 9.5</option>
                    <option value="custom">Custom Multiplier</option>
                  </select>
                </div>
              </div>
              <div id="customMultiplierGroup" class="form-group" style="display:none;margin-bottom:8px;">
                <label for="customMultiplier" class="form-label">Custom Multiplier (e.g., 9.25)</label>
                <input type="number" id="customMultiplier" class="form-control" step="0.01" min="1" max="20" value="10">
              </div>
              <div class="cgpa-result-bar">
                <div>
                  <span style="font-size:0.82rem;color:#475569;">Converted Percentage:</span>
                  <span id="cgpaResultText" class="cgpa-badge">-- %</span>
                </div>
                <button type="button" id="applyCgpaBtn" class="btn btn-sm btn-primary">Apply to Latest Row</button>
              </div>
            </div>
          </div>

          <!-- TAB 3: Skills, Hobbies & Other Relevant Info -->
          <div id="tab-skills" class="tab-pane">
            <h2 class="section-heading">Technical Skills, Hobbies &amp; Other Info</h2>

            <div class="form-group">
              <label for="skillsInput" class="form-label">Technical Skills (comma-separated)</label>
              <input type="text" id="skillsInput" name="skills" class="form-control live-input" value="<?php echo e($biodata['skills']); ?>" placeholder="e.g., PHP 8, MySQL, JavaScript, jQuery, HTML5, CSS3, Git">
              <span class="form-hint">Separate each skill with a comma to render crisp skill badges.</span>
              <div id="skillTagsPreview" class="skill-tags-preview"></div>
            </div>

            <div class="form-group">
              <label for="hobbiesInput" class="form-label">Hobbies &amp; Personal Interests</label>
              <textarea id="hobbiesInput" name="hobbies" class="form-control live-input" rows="3" placeholder="e.g., Open-source contributing, UI sketching, Chess, Technical blogging"><?php echo e($biodata['hobbies']); ?></textarea>
            </div>

            <div class="form-group">
              <label for="otherInfoInput" class="form-label">Other Relevant Information (Extra-Curricular, Strengths, Declaration)</label>
              <textarea id="otherInfoInput" name="other_info" class="form-control live-input" rows="3" placeholder="e.g., NCC Cadet, Volunteer at College Tech Fest, or Declaration statement..."><?php echo e($biodata['other_info']); ?></textarea>
            </div>
          </div>

          <!-- TAB 4: Projects & Achievements -->
          <div id="tab-projects" class="tab-pane">
            <div class="section-heading">
              <span>Academic &amp; Technical Projects</span>
              <button type="button" id="addProjectBtn" class="btn btn-sm btn-primary">+ Add Project</button>
            </div>

            <div id="projectsContainer">
              <?php foreach ($projectRows as $idx => $proj): ?>
                <div class="repeater-card project-row">
                  <div class="repeater-header">
                    <span class="repeater-title">Project #<span class="row-num"><?php echo $idx + 1; ?></span></span>
                    <button type="button" class="btn btn-sm btn-danger-outline remove-project-btn">Remove</button>
                  </div>
                  <div class="form-grid-2">
                    <div class="form-group">
                      <label class="form-label">Project Title</label>
                      <input type="text" name="proj_title[]" class="form-control proj-title live-input" value="<?php echo e((string) ($proj['title'] ?? '')); ?>" placeholder="e.g., BioCraft Studio">
                    </div>
                    <div class="form-group">
                      <label class="form-label">Tech Stack</label>
                      <input type="text" name="proj_tech[]" class="form-control proj-tech live-input" value="<?php echo e((string) ($proj['tech_stack'] ?? '')); ?>" placeholder="e.g., PHP 8, MySQL, jQuery">
                    </div>
                  </div>
                  <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Project Description</label>
                    <textarea name="proj_desc[]" class="form-control proj-desc live-input" rows="2" placeholder="Briefly describe what you built and its impact..."><?php echo e((string) ($proj['description'] ?? '')); ?></textarea>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="form-group" style="margin-top:20px;">
              <label for="achievementsInput" class="form-label">Achievements &amp; Certifications (one per line)</label>
              <textarea id="achievementsInput" name="achievements" class="form-control live-input" rows="4" placeholder="1st Place at College Web Dev Hackathon 2026&#10;AWS Cloud Practitioner Certified"><?php echo e($biodata['achievements']); ?></textarea>
            </div>
          </div>

          <!-- TAB 5: Customization Panel -->
          <div id="tab-style" class="tab-pane">
            <h2 class="section-heading">Template &amp; Visual Customization</h2>

            <div class="form-group">
              <span class="form-label">Layout Template</span>
              <div class="template-grid">
                <?php foreach ($templates as $tplKey => $tplMeta): ?>
                  <div class="template-option">
                    <input type="radio"
                           id="tpl_<?php echo e($tplKey); ?>"
                           name="template_name"
                           value="<?php echo e($tplKey); ?>"
                           class="style-input"
                           <?php echo $styles['template_name'] === $tplKey ? 'checked' : ''; ?>>
                    <label for="tpl_<?php echo e($tplKey); ?>" class="template-card-label">
                      <span class="template-card-title"><?php echo e($tplMeta['label']); ?></span>
                      <span class="template-card-desc"><?php echo e($tplMeta['description']); ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="fontFamily" class="form-label">Font Style</label>
                <select id="fontFamily" name="font_family" class="form-control style-input">
                  <?php foreach ($fontFamilies as $fontVal => $fontMeta): ?>
                    <option value="<?php echo e($fontVal); ?>" <?php echo $styles['font_family'] === $fontVal ? 'selected' : ''; ?>>
                      <?php echo e($fontMeta['label']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label for="fontSize" class="form-label">
                  Font Size: <strong id="fontSizeValue"><?php echo (int) $styles['font_size']; ?>px</strong>
                </label>
                <input type="range" id="fontSize" name="font_size" min="11" max="16" step="1" value="<?php echo (int) $styles['font_size']; ?>" class="style-input" style="width:100%;margin-top:8px;">
              </div>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="fontColor" class="form-label">Font Color</label>
                <div class="color-picker-wrap">
                  <input type="color" id="fontColor" name="font_color" value="<?php echo e($styles['font_color']); ?>" class="style-input">
                  <span id="fontColorHex" class="color-hex-tag"><?php echo e($styles['font_color']); ?></span>
                </div>
              </div>

              <div class="form-group">
                <label for="bgColor" class="form-label">Background Color</label>
                <div class="color-picker-wrap">
                  <input type="color" id="bgColor" name="bg_color" value="<?php echo e($styles['bg_color']); ?>" class="style-input">
                  <span id="bgColorHex" class="color-hex-tag"><?php echo e($styles['bg_color']); ?></span>
                </div>
              </div>
            </div>

            <div class="form-group">
              <span class="form-label">Quick Color Theme Presets</span>
              <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                <button type="button" class="btn btn-sm btn-secondary theme-preset-btn" data-font="#1e293b" data-bg="#ffffff">Classic Slate</button>
                <button type="button" class="btn btn-sm btn-secondary theme-preset-btn" data-font="#0f172a" data-bg="#f8fafc">Cool Paper</button>
                <button type="button" class="btn btn-sm btn-secondary theme-preset-btn" data-font="#1e1b4b" data-bg="#eef2ff">Indigo Tint</button>
                <button type="button" class="btn btn-sm btn-secondary theme-preset-btn" data-font="#292524" data-bg="#fffbeb">Warm Ivory</button>
                <button type="button" class="btn btn-sm btn-secondary theme-preset-btn" data-font="#f8fafc" data-bg="#0f172a">Midnight Dark</button>
              </div>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="headingStyle" class="form-label">Heading Style</label>
                <select id="headingStyle" name="heading_style" class="form-control style-input">
                  <?php foreach ($headingStyles as $hKey => $hLabel): ?>
                    <option value="<?php echo e($hKey); ?>" <?php echo $styles['heading_style'] === $hKey ? 'selected' : ''; ?>>
                      <?php echo e($hLabel); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label for="textAlign" class="form-label">Text Alignment</label>
                <select id="textAlign" name="text_align" class="form-control style-input">
                  <?php foreach ($textAligns as $aKey => $aLabel): ?>
                    <option value="<?php echo e($aKey); ?>" <?php echo $styles['text_align'] === $aKey ? 'selected' : ''; ?>>
                      <?php echo e($aLabel); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <div style="margin-top:24px;padding-top:16px;border-top:1px solid #e2e8f0;display:flex;gap:10px;justify-content:flex-end;">
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            <button type="submit" id="saveBiodataBtnBottom" class="btn btn-primary">Save Bio-data &amp; Styles</button>
          </div>
        </form>
      </div>
    </section>

    <!-- RIGHT PANEL: Real-Time Completeness, Quality Verdict & Live Preview -->
    <section class="studio-right" aria-label="Real-Time Bio-data Preview">
      <div class="completeness-card">
        <div class="completeness-row">
          <span>Bio-data Quality &amp; Completeness</span>
          <div style="display:flex;align-items:center;gap:8px;">
            <span id="liveQualityBadge" class="verdict-badge verdict-warning" style="padding:2px 9px;font-size:0.74rem;">Analyzing...</span>
            <span id="completenessPercentText" style="color:#4f46e5;"><?php echo (int) $completeness['percentage']; ?>%</span>
          </div>
        </div>
        <div class="progress-track">
          <div id="completenessFill" class="progress-fill" style="width: <?php echo (int) $completeness['percentage']; ?>%;"></div>
        </div>
        <div id="completenessTip" style="font-size:0.78rem;color:#64748b;margin-top:6px;">
          Live A4 preview updates automatically as you type or customize styles.
        </div>
      </div>

      <div class="preview-stage" id="previewStage">
        <?php echo render_biodata_html($biodata, $styles, false); ?>
      </div>
    </section>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="assets/js/builder.js"></script>
</body>
</html>
