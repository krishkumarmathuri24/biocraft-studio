<?php
/**
 * BioCraft Studio - Database Configuration (PDO)
 *
 * Uses environment variables (for cloud/Vercel deployments) and falls back
 * to standard local XAMPP credentials (127.0.0.1, root, empty password).
 */

declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'biocraft_studio');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

if (!function_exists('get_db_connection')) {
    /**
     * Returns a shared PDO instance configured with prepared statements and exceptions.
     */
    function get_db_connection(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $sslCa = getenv('DB_SSL_CA');
        $useSsl = getenv('DB_SSL');
        if ($sslCa && is_file($sslCa)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        } elseif ($useSsl === '1' || strtolower((string) $useSsl) === 'true') {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            $isAjax = (
                (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
            );

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Database connection failed. Ensure MySQL is running and database.sql is imported.',
                ]);
                exit;
            }

            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error - BioCraft Studio</title>';
            echo '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;padding:40px;} .box{max-width:600px;margin:40px auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;box-shadow:0 4px 20px rgba(15,23,42,.06);} h1{margin-top:0;color:#b91c1c;font-size:20px;} code{background:#f1f5f9;padding:2px 6px;border-radius:4px;}</style></head><body>';
            echo '<div class="box"><h1>Database Connection Error</h1>';
            echo '<p>Unable to connect to MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>';
            echo '<p>Local XAMPP: verify Apache &amp; MySQL are started and <code>database.sql</code> is imported.<br>';
            echo 'Cloud / Vercel: verify <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code>, and <code>DB_PASS</code> environment variables.</p>';
            echo '</div></body></html>';
            exit;
        }

        return $pdo;
    }
}

$pdo = get_db_connection();
