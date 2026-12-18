<?php
/**
 * BioCraft Studio - Save Bio-data, Styles & Photo Upload Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';

function respond_save(bool $success, string $message, int $statusCode = 200, array $extra = []): void
{
    if (is_ajax_request()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge([
            'success' => $success,
            'message' => $message,
        ], $extra));
        exit;
    }

    $_SESSION['flash_status']  = $success ? 'success' : 'error';
    $_SESSION['flash_message'] = $message;
    header('Location: builder.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_save(false, 'Invalid request method.', 405);
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    respond_save(false, 'Security token expired. Please reload the page and try again.', 403);
}

$errors = [];

$fullName     = trim((string) ($_POST['full_name'] ?? ''));
$dob          = trim((string) ($_POST['dob'] ?? ''));
$gender       = trim((string) ($_POST['gender'] ?? ''));
$phoneRaw     = trim((string) ($_POST['phone'] ?? ''));
$phoneDigits  = preg_replace('/\D+/', '', $phoneRaw) ?? '';
$contactEmail = strtolower(trim((string) ($_POST['contact_email'] ?? '')));
$address        = trim((string) ($_POST['address'] ?? ''));
$objective      = trim((string) ($_POST['objective'] ?? ''));
$skills         = trim((string) ($_POST['skills'] ?? ''));
$hobbies        = trim((string) ($_POST['hobbies'] ?? ''));
$languagesKnown = mb_substr(trim((string) ($_POST['languages_known'] ?? '')), 0, 255);
$portfolioUrl   = mb_substr(trim((string) ($_POST['portfolio_url'] ?? '')), 0, 255);
$otherInfo      = trim((string) ($_POST['other_info'] ?? ''));
$achievements   = trim((string) ($_POST['achievements'] ?? ''));

if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
    $errors[] = 'Full Name must be between 2 and 120 characters.';
}

if (preg_match('/^\d{10}$/', $phoneDigits) !== 1) {
    $errors[] = 'Phone number must be a valid 10-digit number.';
}

if ($contactEmail === '' || filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false) {
    $errors[] = 'Please provide a valid contact email address.';
}

if ($portfolioUrl !== '') {
    $isValidUrl = filter_var($portfolioUrl, FILTER_VALIDATE_URL) !== false
        && preg_match('/^https?:\/\//i', $portfolioUrl) === 1;
    if (!$isValidUrl) {
        $errors[] = 'Portfolio URL must be a valid http:// or https:// link.';
    }
}

$dobValue = null;
if ($dob !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $dob);
    $dtErrors = DateTime::getLastErrors();
    $hasDateError = is_array($dtErrors) && ($dtErrors['warning_count'] > 0 || $dtErrors['error_count'] > 0);
    if (!$dt || $hasDateError || $dt->format('Y-m-d') !== $dob) {
        $errors[] = 'Date of Birth must be a valid date (YYYY-MM-DD).';
    } elseif ($dt > new DateTime('today')) {
        $errors[] = 'Date of Birth cannot be in the future.';
    } else {
        $dobValue = $dob;
    }
}

$allowedGenders = ['', 'Male', 'Female', 'Non-binary', 'Prefer not to say'];
if (!in_array($gender, $allowedGenders, true)) {
    $errors[] = 'Invalid gender selection.';
}

// Parse dynamic education rows
$eduDegrees      = is_array($_POST['edu_degree'] ?? null) ? $_POST['edu_degree'] : [];
$eduYears        = is_array($_POST['edu_year'] ?? null) ? $_POST['edu_year'] : [];
$eduInstitutions = is_array($_POST['edu_institution'] ?? null) ? $_POST['edu_institution'] : [];
$eduScores       = is_array($_POST['edu_score'] ?? null) ? $_POST['edu_score'] : [];

$educationRows = [];
$eduCount = max(count($eduDegrees), count($eduYears), count($eduInstitutions), count($eduScores));
for ($i = 0; $i < $eduCount; $i++) {
    $deg  = trim((string) ($eduDegrees[$i] ?? ''));
    $yr   = trim((string) ($eduYears[$i] ?? ''));
    $inst = trim((string) ($eduInstitutions[$i] ?? ''));
    $scr  = trim((string) ($eduScores[$i] ?? ''));
    if ($deg !== '' || $yr !== '' || $inst !== '' || $scr !== '') {
        $educationRows[] = [
            'degree'      => mb_substr($deg, 0, 120),
            'year'        => mb_substr($yr, 0, 30),
            'institution' => mb_substr($inst, 0, 160),
            'score'       => mb_substr($scr, 0, 60),
        ];
    }
}

// Parse dynamic project rows
$projTitles = is_array($_POST['proj_title'] ?? null) ? $_POST['proj_title'] : [];
$projTechs  = is_array($_POST['proj_tech'] ?? null) ? $_POST['proj_tech'] : [];
$projDescs  = is_array($_POST['proj_desc'] ?? null) ? $_POST['proj_desc'] : [];

$projectRows = [];
$projCount = max(count($projTitles), count($projTechs), count($projDescs));
for ($i = 0; $i < $projCount; $i++) {
    $title = trim((string) ($projTitles[$i] ?? ''));
    $tech  = trim((string) ($projTechs[$i] ?? ''));
    $desc  = trim((string) ($projDescs[$i] ?? ''));
    if ($title !== '' || $tech !== '' || $desc !== '') {
        $projectRows[] = [
            'title'       => mb_substr($title, 0, 150),
            'tech_stack'  => mb_substr($tech, 0, 150),
            'description' => mb_substr($desc, 0, 1000),
        ];
    }
}

// Validate style preferences against whitelists
$templates     = allowed_templates();
$fontFamilies  = allowed_font_families();
$headingStyles = allowed_heading_styles();
$textAligns    = allowed_text_alignments();

$templateName = (string) ($_POST['template_name'] ?? 'classic');
if (!isset($templates[$templateName])) {
    $templateName = 'classic';
}

$fontFamily = (string) ($_POST['font_family'] ?? 'Inter, Arial, sans-serif');
if (!isset($fontFamilies[$fontFamily])) {
    $fontFamily = 'Inter, Arial, sans-serif';
}

$fontSize = (int) ($_POST['font_size'] ?? 13);
$fontSize = max(11, min(16, $fontSize));

$fontColor = (string) ($_POST['font_color'] ?? '#1e293b');
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $fontColor)) {
    $fontColor = '#1e293b';
}

$bgColor = (string) ($_POST['bg_color'] ?? '#ffffff');
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bgColor)) {
    $bgColor = '#ffffff';
}

$headingStyle = (string) ($_POST['heading_style'] ?? 'underline');
if (!isset($headingStyles[$headingStyle])) {
    $headingStyle = 'underline';
}

$textAlign = (string) ($_POST['text_align'] ?? 'left');
if (!isset($textAligns[$textAlign])) {
    $textAlign = 'left';
}

// Fetch existing photo path strictly scoped to user_id
$stmtExisting = $pdo->prepare('SELECT photo_path FROM biodata WHERE user_id = :user_id LIMIT 1');
$stmtExisting->execute([':user_id' => $currentUserId]);
$existingRow = $stmtExisting->fetch();
$oldPhotoPath = (string) ($existingRow['photo_path'] ?? '');
$finalPhotoPath = $oldPhotoPath;

$removePhoto = ((string) ($_POST['remove_photo'] ?? '0')) === '1';
$hasUploadedFile = isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

$newUploadedFullPath = null;
$uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

if ($hasUploadedFile) {
    $file = $_FILES['photo'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload failed. Please choose a valid image under 2MB.';
    } else {
        $maxBytes = 2 * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) <= 0 || (int) ($file['size'] ?? 0) > $maxBytes) {
            $errors[] = 'Uploaded photograph must be 2MB or smaller.';
        } else {
            $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $detectedMime = null;
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $detectedMime = finfo_file($finfo, $tmpPath) ?: null;
                    finfo_close($finfo);
                }
            }
            if (!$detectedMime) {
                $imgInfo = @getimagesize($tmpPath);
                $detectedMime = $imgInfo['mime'] ?? null;
            }

            if (!in_array($ext, $allowedExts, true) || !$detectedMime || !isset($allowedMimes[$detectedMime])) {
                $errors[] = 'Photograph must be a valid JPG, JPEG, PNG, or WEBP image.';
            } elseif (@getimagesize($tmpPath) === false) {
                $errors[] = 'Uploaded file is not a valid image.';
            } else {
                $isServerless = (getenv('VERCEL') !== false && getenv('VERCEL') !== '')
                    || (is_dir($uploadsDir) && !is_writable($uploadsDir));

                if ($isServerless) {
                    $imgBytes = @file_get_contents($tmpPath);
                    if ($imgBytes === false) {
                        $errors[] = 'Failed to process uploaded photograph.';
                    } else {
                        $finalPhotoPath = 'data:' . $detectedMime . ';base64,' . base64_encode($imgBytes);
                    }
                } else {
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    $safeExt = $allowedMimes[$detectedMime];
                    $uniqueFilename = uniqid('', false) . '_' . $currentUserId . '.' . $safeExt;
                    $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $uniqueFilename;

                    if (!move_uploaded_file($tmpPath, $destPath)) {
                        $errors[] = 'Failed to save uploaded photograph to server.';
                    } else {
                        $newUploadedFullPath = $destPath;
                        $finalPhotoPath = 'uploads/' . $uniqueFilename;
                    }
                }
            }
        }
    }
} elseif ($removePhoto) {
    $finalPhotoPath = '';
}

if (!empty($errors)) {
    if ($newUploadedFullPath && is_file($newUploadedFullPath)) {
        @unlink($newUploadedFullPath);
    }
    respond_save(false, implode(' ', $errors), 422);
}

$educationJson = json_encode($educationRows, JSON_UNESCAPED_UNICODE);
$projectsJson  = json_encode($projectRows, JSON_UNESCAPED_UNICODE);

try {
    $pdo->beginTransaction();

    $stmtBio = $pdo->prepare(
        'INSERT INTO biodata (
            user_id, full_name, dob, gender, phone, contact_email, address,
            objective, skills, hobbies, languages_known, portfolio_url, other_info,
            achievements, education_json, projects_json, photo_path
         ) VALUES (
            :user_id, :full_name, :dob, :gender, :phone, :contact_email, :address,
            :objective, :skills, :hobbies, :languages_known, :portfolio_url, :other_info,
            :achievements, :education_json, :projects_json, :photo_path
         )
         ON DUPLICATE KEY UPDATE
            full_name       = VALUES(full_name),
            dob             = VALUES(dob),
            gender          = VALUES(gender),
            phone           = VALUES(phone),
            contact_email   = VALUES(contact_email),
            address         = VALUES(address),
            objective       = VALUES(objective),
            skills          = VALUES(skills),
            hobbies         = VALUES(hobbies),
            languages_known = VALUES(languages_known),
            portfolio_url   = VALUES(portfolio_url),
            other_info      = VALUES(other_info),
            achievements    = VALUES(achievements),
            education_json  = VALUES(education_json),
            projects_json   = VALUES(projects_json),
            photo_path      = VALUES(photo_path)'
    );

    $stmtBio->execute([
        ':user_id'         => $currentUserId,
        ':full_name'       => $fullName,
        ':dob'             => $dobValue,
        ':gender'          => $gender,
        ':phone'           => $phoneDigits,
        ':contact_email'   => $contactEmail,
        ':address'         => $address,
        ':objective'       => $objective,
        ':skills'          => $skills,
        ':hobbies'         => $hobbies,
        ':languages_known' => $languagesKnown,
        ':portfolio_url'   => $portfolioUrl,
        ':other_info'      => $otherInfo,
        ':achievements'    => $achievements,
        ':education_json'  => $educationJson,
        ':projects_json'   => $projectsJson,
        ':photo_path'      => $finalPhotoPath !== '' ? $finalPhotoPath : null,
    ]);

    $stmtStyle = $pdo->prepare(
        'INSERT INTO biodata_styles (
            user_id, template_name, font_family, font_size, font_color, bg_color, heading_style, text_align
         ) VALUES (
            :user_id, :template_name, :font_family, :font_size, :font_color, :bg_color, :heading_style, :text_align
         )
         ON DUPLICATE KEY UPDATE
            template_name = VALUES(template_name),
            font_family   = VALUES(font_family),
            font_size     = VALUES(font_size),
            font_color    = VALUES(font_color),
            bg_color      = VALUES(bg_color),
            heading_style = VALUES(heading_style),
            text_align    = VALUES(text_align)'
    );

    $stmtStyle->execute([
        ':user_id'       => $currentUserId,
        ':template_name' => $templateName,
        ':font_family'   => $fontFamily,
        ':font_size'     => $fontSize,
        ':font_color'    => $fontColor,
        ':bg_color'      => $bgColor,
        ':heading_style' => $headingStyle,
        ':text_align'    => $textAlign,
    ]);

    $pdo->commit();

    // Clean up replaced/removed old photo safely inside uploads/
    if ($oldPhotoPath !== '' && $oldPhotoPath !== $finalPhotoPath) {
        $oldFull = realpath($uploadsDir . DIRECTORY_SEPARATOR . basename($oldPhotoPath));
        $realUploads = realpath($uploadsDir);
        if ($oldFull && $realUploads && str_starts_with($oldFull, $realUploads) && is_file($oldFull)) {
            @unlink($oldFull);
        }
    }

    $completeness = calculate_biodata_completeness([
        'full_name'     => $fullName,
        'dob'           => $dobValue ?? '',
        'gender'        => $gender,
        'phone'         => $phoneDigits,
        'contact_email' => $contactEmail,
        'address'       => $address,
        'objective'     => $objective,
        'photo_path'    => $finalPhotoPath,
        'education'     => $educationRows,
        'skills'        => $skills,
        'hobbies'       => $hobbies,
        'projects'      => $projectRows,
        'achievements'  => $achievements,
    ]);

    respond_save(true, 'Bio-data and customization settings saved successfully!', 200, [
        'photo_path'   => $finalPhotoPath,
        'completeness' => $completeness['percentage'],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newUploadedFullPath && is_file($newUploadedFullPath)) {
        @unlink($newUploadedFullPath);
    }
    respond_save(false, 'Failed to save bio-data to database.', 500);
}
