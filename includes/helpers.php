<?php
/**
 * BioCraft Studio - Shared Helper Functions
 */

declare(strict_types=1);

if (!function_exists('e')) {
    /**
     * HTML-escape a string safely.
     */
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('allowed_templates')) {
    function allowed_templates(): array
    {
        return [
            'classic' => [
                'label' => 'Classic Formal',
                'description' => 'Traditional single-column academic & corporate bio-data with structured header.',
            ],
            'modern' => [
                'label' => 'Modern Two-Column',
                'description' => 'Split sidebar layout highlighting contact details, skills, and portrait.',
            ],
            'minimal' => [
                'label' => 'Minimalist Print',
                'description' => 'Clean editorial typography with balanced whitespace and subtle dividers.',
            ],
        ];
    }
}

if (!function_exists('allowed_font_families')) {
    function allowed_font_families(): array
    {
        return [
            'Inter, Arial, sans-serif' => [
                'label' => 'Inter / Arial (Clean Sans)',
                'pdf_font' => 'DejaVu Sans, Helvetica, Arial, sans-serif',
            ],
            'Georgia, "Times New Roman", serif' => [
                'label' => 'Georgia / Serif (Classic)',
                'pdf_font' => 'DejaVu Serif, Georgia, "Times New Roman", serif',
            ],
            'Roboto, "Segoe UI", sans-serif' => [
                'label' => 'Roboto / Modern Sans',
                'pdf_font' => 'DejaVu Sans, Helvetica, Arial, sans-serif',
            ],
            '"Courier New", Courier, monospace' => [
                'label' => 'Courier / Monospace',
                'pdf_font' => 'DejaVu Sans Mono, Courier, monospace',
            ],
        ];
    }
}

if (!function_exists('allowed_heading_styles')) {
    function allowed_heading_styles(): array
    {
        return [
            'underline'      => 'Underline',
            'accent-bar'     => 'Accent Bar',
            'uppercase-bold' => 'Uppercase Bold',
            'minimal'        => 'Minimal',
        ];
    }
}

if (!function_exists('allowed_text_alignments')) {
    function allowed_text_alignments(): array
    {
        return [
            'left'    => 'Left',
            'center'  => 'Center',
            'justify' => 'Justify',
        ];
    }
}

if (!function_exists('default_biodata_styles')) {
    function default_biodata_styles(): array
    {
        return [
            'template_name' => 'classic',
            'font_family'   => 'Inter, Arial, sans-serif',
            'font_size'     => 13,
            'font_color'    => '#1e293b',
            'bg_color'      => '#ffffff',
            'heading_style' => 'underline',
            'text_align'    => 'left',
        ];
    }
}

if (!function_exists('default_biodata')) {
    function default_biodata(array $user = []): array
    {
        return [
            'full_name'     => (string) ($user['name'] ?? ''),
            'dob'           => '',
            'gender'        => '',
            'phone'         => '',
            'contact_email' => (string) ($user['email'] ?? ''),
            'address'       => '',
            'objective'     => '',
            'skills'          => '',
            'hobbies'         => '',
            'languages_known' => '',
            'portfolio_url'   => '',
            'other_info'      => '',
            'achievements'    => '',
            'education'     => [],
            'projects'      => [],
            'photo_path'    => '',
            'updated_at'    => null,
        ];
    }
}

if (!function_exists('decode_json_rows')) {
    function decode_json_rows(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('fetch_user_biodata_bundle')) {
    /**
     * Fetches the authenticated user's profile, bio-data, and style preferences.
     * Strictly scoped to $userId.
     */
    function fetch_user_biodata_bundle(PDO $pdo, int $userId): array
    {
        $stmtUser = $pdo->prepare(
            'SELECT id, name, email, last_login, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmtUser->execute([':id' => $userId]);
        $user = $stmtUser->fetch();

        if (!$user) {
            return ['user' => null, 'biodata' => default_biodata(), 'styles' => default_biodata_styles()];
        }

        $stmtBio = $pdo->prepare(
            'SELECT full_name, dob, gender, phone, contact_email, address, objective,
                    skills, hobbies, languages_known, portfolio_url, other_info,
                    achievements, education_json, projects_json, photo_path, updated_at
             FROM biodata
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmtBio->execute([':user_id' => $userId]);
        $bioRow = $stmtBio->fetch();

        $biodata = default_biodata($user);
        if ($bioRow) {
            $biodata = [
                'full_name'       => trim((string) ($bioRow['full_name'] ?? '')) !== '' ? (string) $bioRow['full_name'] : (string) $user['name'],
                'dob'             => (string) ($bioRow['dob'] ?? ''),
                'gender'          => (string) ($bioRow['gender'] ?? ''),
                'phone'           => (string) ($bioRow['phone'] ?? ''),
                'contact_email'   => trim((string) ($bioRow['contact_email'] ?? '')) !== '' ? (string) $bioRow['contact_email'] : (string) $user['email'],
                'address'         => (string) ($bioRow['address'] ?? ''),
                'objective'       => (string) ($bioRow['objective'] ?? ''),
                'skills'          => (string) ($bioRow['skills'] ?? ''),
                'hobbies'         => (string) ($bioRow['hobbies'] ?? ''),
                'languages_known' => (string) ($bioRow['languages_known'] ?? ''),
                'portfolio_url'   => (string) ($bioRow['portfolio_url'] ?? ''),
                'other_info'      => (string) ($bioRow['other_info'] ?? ''),
                'achievements'    => (string) ($bioRow['achievements'] ?? ''),
                'education'     => decode_json_rows($bioRow['education_json'] ?? null),
                'projects'      => decode_json_rows($bioRow['projects_json'] ?? null),
                'photo_path'    => (string) ($bioRow['photo_path'] ?? ''),
                'updated_at'    => $bioRow['updated_at'] ?? null,
            ];
        }

        $stmtStyle = $pdo->prepare(
            'SELECT template_name, font_family, font_size, font_color, bg_color, heading_style, text_align
             FROM biodata_styles
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmtStyle->execute([':user_id' => $userId]);
        $styleRow = $stmtStyle->fetch();

        $styles = default_biodata_styles();
        if ($styleRow) {
            $templates = allowed_templates();
            $fonts     = allowed_font_families();
            $headings  = allowed_heading_styles();
            $aligns    = allowed_text_alignments();

            $styles['template_name'] = isset($templates[$styleRow['template_name']]) ? $styleRow['template_name'] : 'classic';
            $styles['font_family']   = isset($fonts[$styleRow['font_family']]) ? $styleRow['font_family'] : 'Inter, Arial, sans-serif';
            $styles['font_size']     = max(11, min(16, (int) ($styleRow['font_size'] ?? 13)));
            $styles['font_color']    = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($styleRow['font_color'] ?? '')) ? $styleRow['font_color'] : '#1e293b';
            $styles['bg_color']      = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($styleRow['bg_color'] ?? '')) ? $styleRow['bg_color'] : '#ffffff';
            $styles['heading_style'] = isset($headings[$styleRow['heading_style']]) ? $styleRow['heading_style'] : 'underline';
            $styles['text_align']    = isset($aligns[$styleRow['text_align']]) ? $styleRow['text_align'] : 'left';
        }

        return [
            'user'    => $user,
            'biodata' => $biodata,
            'styles'  => $styles,
        ];
    }
}

if (!function_exists('calculate_biodata_completeness')) {
    /**
     * Weighted completeness calculator (100% total) synchronized with assets/js/builder.js.
     */
    function calculate_biodata_completeness(array $biodata): array
    {
        $hasEducation = false;
        foreach (($biodata['education'] ?? []) as $edu) {
            if (trim((string) ($edu['degree'] ?? '')) !== '' && trim((string) ($edu['institution'] ?? '')) !== '') {
                $hasEducation = true;
                break;
            }
        }

        $hasProject = false;
        foreach (($biodata['projects'] ?? []) as $proj) {
            if (trim((string) ($proj['title'] ?? '')) !== '') {
                $hasProject = true;
                break;
            }
        }

        $checks = [
            ['label' => 'Full Name',        'weight' => 8,  'done' => trim((string) ($biodata['full_name'] ?? '')) !== ''],
            ['label' => 'Date of Birth',    'weight' => 6,  'done' => trim((string) ($biodata['dob'] ?? '')) !== ''],
            ['label' => 'Gender',           'weight' => 4,  'done' => trim((string) ($biodata['gender'] ?? '')) !== ''],
            ['label' => 'Phone Number',     'weight' => 8,  'done' => preg_match('/^\d{10}$/', preg_replace('/\D+/', '', (string) ($biodata['phone'] ?? ''))) === 1],
            ['label' => 'Contact Email',    'weight' => 8,  'done' => filter_var((string) ($biodata['contact_email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false],
            ['label' => 'Address',          'weight' => 6,  'done' => trim((string) ($biodata['address'] ?? '')) !== ''],
            ['label' => 'Career Objective', 'weight' => 10, 'done' => trim((string) ($biodata['objective'] ?? '')) !== ''],
            ['label' => 'Photograph',       'weight' => 10, 'done' => trim((string) ($biodata['photo_path'] ?? '')) !== ''],
            ['label' => 'Education',        'weight' => 15, 'done' => $hasEducation],
            ['label' => 'Technical Skills', 'weight' => 10, 'done' => trim((string) ($biodata['skills'] ?? '')) !== ''],
            ['label' => 'Hobbies',          'weight' => 5,  'done' => trim((string) ($biodata['hobbies'] ?? '')) !== ''],
            ['label' => 'Projects',         'weight' => 6,  'done' => $hasProject],
            ['label' => 'Achievements',     'weight' => 4,  'done' => trim((string) ($biodata['achievements'] ?? '')) !== ''],
        ];

        $score = 0;
        $completed = [];
        $missing = [];

        foreach ($checks as $item) {
            if ($item['done']) {
                $score += $item['weight'];
                $completed[] = $item['label'];
            } else {
                $missing[] = $item['label'];
            }
        }

        return [
            'percentage' => min(100, $score),
            'completed'  => $completed,
            'missing'    => $missing,
        ];
    }
}

if (!function_exists('analyze_biodata_quality')) {
    /**
     * Evaluates overall bio-data quality, depth, and readiness.
     * Returns score (0-100), verdict label, badge tier, summary, strengths, and recommendations.
     */
    function analyze_biodata_quality(array $biodata): array
    {
        $score = 0;
        $strengths = [];
        $recommendations = [];

        $fullName   = trim((string) ($biodata['full_name'] ?? ''));
        $phoneDigits = preg_replace('/\D+/', '', (string) ($biodata['phone'] ?? '')) ?? '';
        $email      = trim((string) ($biodata['contact_email'] ?? ''));
        $dob        = trim((string) ($biodata['dob'] ?? ''));
        $gender     = trim((string) ($biodata['gender'] ?? ''));
        $address    = trim((string) ($biodata['address'] ?? ''));
        $languages  = trim((string) ($biodata['languages_known'] ?? ''));
        $portfolio  = trim((string) ($biodata['portfolio_url'] ?? ''));
        $objective  = trim((string) ($biodata['objective'] ?? ''));
        $photoPath  = trim((string) ($biodata['photo_path'] ?? ''));
        $skillsRaw  = trim((string) ($biodata['skills'] ?? ''));
        $hobbies    = trim((string) ($biodata['hobbies'] ?? ''));
        $otherInfo  = trim((string) ($biodata['other_info'] ?? ''));
        $achRaw     = trim((string) ($biodata['achievements'] ?? ''));

        // 1. Contact & Personal Essentials (22 pts)
        if ($fullName !== '' && mb_strlen($fullName) >= 2) {
            $score += 6;
        } else {
            $recommendations[] = 'Add your full name in Personal Details.';
        }

        if (preg_match('/^\d{10}$/', $phoneDigits) === 1 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $score += 10;
            $strengths[] = 'Valid phone number and contact email provided.';
        } else {
            $recommendations[] = 'Provide a valid 10-digit phone number and email address.';
        }

        if ($dob !== '' && $gender !== '' && $address !== '') {
            $score += 6;
            $strengths[] = 'Complete personal particulars (DOB, Gender, Address).';
        } else {
            $recommendations[] = 'Fill in Date of Birth, Gender, and Address for formal completeness.';
        }

        // 2. Career Objective Quality (14 pts)
        $objLen = mb_strlen($objective);
        if ($objLen >= 60) {
            $score += 14;
            $strengths[] = 'Clear, well-detailed Career Objective.';
        } elseif ($objLen > 0) {
            $score += 7;
            $recommendations[] = 'Expand your Career Objective to at least 60+ characters (1-2 strong sentences).';
        } else {
            $recommendations[] = 'Write a Career Objective summarizing your goals and key strengths.';
        }

        // 3. Education Depth (18 pts)
        $validEdu = 0;
        $hasEduScores = true;
        foreach (($biodata['education'] ?? []) as $edu) {
            $deg  = trim((string) ($edu['degree'] ?? ''));
            $inst = trim((string) ($edu['institution'] ?? ''));
            $scr  = trim((string) ($edu['score'] ?? ''));
            if ($deg !== '' && $inst !== '') {
                $validEdu++;
                if ($scr === '') {
                    $hasEduScores = false;
                }
            }
        }
        if ($validEdu >= 2 && $hasEduScores) {
            $score += 18;
            $strengths[] = "Strong academic history ($validEdu qualifications with scores).";
        } elseif ($validEdu >= 1) {
            $score += 12;
            if (!$hasEduScores) {
                $recommendations[] = 'Include percentage or CGPA scores for all listed educational qualifications.';
            } else {
                $recommendations[] = 'Consider adding earlier qualifications (e.g., 12th / Diploma / 10th) for academic completeness.';
            }
        } else {
            $recommendations[] = 'Add at least one educational qualification (Degree, Institution, Year, Score).';
        }

        // 4. Technical Skills Breadth (14 pts)
        $skillsArr = array_values(array_filter(array_map('trim', explode(',', $skillsRaw)), fn($s) => $s !== ''));
        $skillCount = count($skillsArr);
        if ($skillCount >= 4) {
            $score += 14;
            $strengths[] = "Strong technical skill set ($skillCount skills listed).";
        } elseif ($skillCount >= 1) {
            $score += 7;
            $recommendations[] = "Only $skillCount technical skill(s) listed — add at least 4 relevant skills.";
        } else {
            $recommendations[] = 'Add comma-separated Technical Skills (e.g., PHP, MySQL, JavaScript, Git).';
        }

        // 5. Projects & Impact (14 pts)
        $validProj = 0;
        $describedProj = 0;
        foreach (($biodata['projects'] ?? []) as $proj) {
            $title = trim((string) ($proj['title'] ?? ''));
            $desc  = trim((string) ($proj['description'] ?? ''));
            if ($title !== '') {
                $validProj++;
                if (mb_strlen($desc) >= 25) {
                    $describedProj++;
                }
            }
        }
        if ($validProj >= 1 && $describedProj >= 1) {
            $score += 14;
            $strengths[] = 'Projects include clear descriptions of what you built.';
        } elseif ($validProj >= 1) {
            $score += 7;
            $recommendations[] = 'Add a 1-2 line description explaining the impact/features of your project(s).';
        } else {
            $recommendations[] = 'Add at least one academic or personal project with its tech stack.';
        }

        // 6. Photograph & Profile Polish (18 pts)
        if ($photoPath !== '') {
            $score += 8;
            $strengths[] = 'Profile photograph attached.';
        } else {
            $recommendations[] = 'Upload a formal photograph (JPG/PNG/WEBP) for a complete bio-data.';
        }

        if ($achRaw !== '') {
            $score += 5;
            $strengths[] = 'Achievements & certifications highlighted.';
        } else {
            $recommendations[] = 'Add Achievements, awards, or certifications to stand out.';
        }

        if ($hobbies !== '' || $languages !== '' || $portfolio !== '' || $otherInfo !== '') {
            $score += 5;
        } else {
            $recommendations[] = 'Include Hobbies, Languages Known, or Portfolio URL for a well-rounded profile.';
        }

        $score = max(0, min(100, $score));

        if ($score >= 85) {
            $verdict = 'Excellent Bio-data';
            $tier    = 'excellent';
            $summary = 'Your bio-data is thorough, well-structured, and ready to print or download as PDF.';
        } elseif ($score >= 65) {
            $verdict = 'Good Bio-data';
            $tier    = 'good';
            $summary = 'Your bio-data covers core sections well. A few refinements will make it stand out even more.';
        } elseif ($score >= 40) {
            $verdict = 'More Data Required';
            $tier    = 'warning';
            $summary = 'Several important sections are missing or too brief. Add more details before sharing.';
        } else {
            $verdict = 'Poor / Incomplete Bio-data';
            $tier    = 'bad';
            $summary = 'Critical information is missing. Complete your personal, education, skills, and project details.';
        }

        return [
            'score'           => $score,
            'verdict'         => $verdict,
            'tier'            => $tier,
            'summary'         => $summary,
            'strengths'       => $strengths,
            'recommendations' => $recommendations,
        ];
    }
}

if (!function_exists('format_display_date')) {
    function format_display_date(?string $dateStr, string $format = 'd M Y'): string
    {
        if (!$dateStr || trim($dateStr) === '') {
            return '';
        }
        try {
            $dt = new DateTime($dateStr);
            return $dt->format($format);
        } catch (Exception $e) {
            return $dateStr;
        }
    }
}

if (!function_exists('encode_image_base64')) {
    /**
     * Safely loads an image from uploads/ and returns a Base64 data URI for Dompdf.
     */
    function encode_image_base64(?string $relativePath): ?string
    {
        if (!$relativePath || trim($relativePath) === '') {
            return null;
        }

        if (preg_match('/^data:image\/(?:jpeg|png|webp);base64,/i', $relativePath) === 1) {
            return $relativePath;
        }

        $rootDir = dirname(__DIR__);
        $uploadsDir = realpath($rootDir . DIRECTORY_SEPARATOR . 'uploads');
        if ($uploadsDir === false) {
            return null;
        }

        $safeName = basename($relativePath);
        $fullPath = realpath($uploadsDir . DIRECTORY_SEPARATOR . $safeName);
        if ($fullPath === false || !str_starts_with($fullPath, $uploadsDir) || !is_file($fullPath)) {
            return null;
        }

        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $fullPath) ?: null;
                finfo_close($finfo);
            }
        }
        if (!$mime) {
            $info = @getimagesize($fullPath);
            $mime = $info['mime'] ?? 'image/jpeg';
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowed, true)) {
            return null;
        }

        $data = @file_get_contents($fullPath);
        if ($data === false) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }
}

if (!function_exists('sanitize_filename_part')) {
    function sanitize_filename_part(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_-]+/', '_', trim($name));
        $clean = trim((string) $clean, '_');
        return $clean !== '' ? $clean : 'User';
    }
}
