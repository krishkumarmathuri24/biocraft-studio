<?php
/**
 * BioCraft Studio - Session & CSRF Bootstrap
 * Uses MySQL-backed sessions automatically on serverless Vercel deployments.
 */

declare(strict_types=1);

if (!class_exists('DbSessionHandler')) {
    class DbSessionHandler implements SessionHandlerInterface
    {
        private PDO $pdo;

        public function __construct(PDO $pdo)
        {
            $this->pdo = $pdo;
        }

        public function open(string $path, string $name): bool
        {
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        public function read(string $id): string|false
        {
            $stmt = $this->pdo->prepare('SELECT data FROM sessions WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            return $row ? (string) $row['data'] : '';
        }

        public function write(string $id, string $data): bool
        {
            $stmt = $this->pdo->prepare(
                'INSERT INTO sessions (id, data, last_accessed) VALUES (:id, :data, :ts)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), last_accessed = VALUES(last_accessed)'
            );
            return $stmt->execute([
                ':id'   => $id,
                ':data' => $data,
                ':ts'   => time(),
            ]);
        }

        public function destroy(string $id): bool
        {
            $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        }

        public function gc(int $max_lifetime): int|false
        {
            $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE last_accessed < :cutoff');
            $stmt->execute([':cutoff' => time() - $max_lifetime]);
            return $stmt->rowCount();
        }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $isVercel = getenv('VERCEL') !== false && getenv('VERCEL') !== '';
    if ($isVercel || getenv('USE_DB_SESSIONS') === '1') {
        require_once dirname(__DIR__) . '/config/db.php';
        $handler = new DbSessionHandler(get_db_connection());
        session_set_save_handler($handler, true);
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(?string $token): bool
    {
        if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals((string) $_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('is_ajax_request')) {
    function is_ajax_request(): bool
    {
        $xrw = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $xrw === 'xmlhttprequest' || str_contains($accept, 'application/json');
    }
}
