<?php
/**
 * BioCraft Studio - Authentication Guard
 * Include at the top of every protected page/endpoint.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
    if (is_ajax_request()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'  => false,
            'message'  => 'Your session has expired. Please log in again.',
            'redirect' => 'login.php',
        ]);
        exit;
    }

    header('Location: login.php?auth=required');
    exit;
}

// Verify the user account still exists in MySQL
$currentUserId = (int) $_SESSION['user_id'];
$stmtAuth = $pdo->prepare('SELECT id, name, email FROM users WHERE id = :id LIMIT 1');
$stmtAuth->execute([':id' => $currentUserId]);
$authUser = $stmtAuth->fetch();

if (!$authUser) {
    $_SESSION = [];
    session_destroy();
    if (is_ajax_request()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'  => false,
            'message'  => 'Account not found. Please sign in again.',
            'redirect' => 'login.php',
        ]);
        exit;
    }
    header('Location: login.php?auth=required');
    exit;
}

$_SESSION['user_name']  = (string) $authUser['name'];
$_SESSION['user_email'] = (string) $authUser['email'];
