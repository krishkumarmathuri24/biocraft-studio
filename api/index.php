<?php
/**
 * BioCraft Studio - Vercel Serverless PHP Router
 * Dispatches incoming HTTP requests to the root PHP pages safely.
 */

declare(strict_types=1);

$rootDir = dirname(__DIR__);
chdir($rootDir);

$uriPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$uriPath = trim($uriPath, '/');

$routeMap = [
    ''                  => 'index.php',
    'index.php'         => 'index.php',
    'register'          => 'register.php',
    'register.php'      => 'register.php',
    'login'             => 'login.php',
    'login.php'         => 'login.php',
    'logout'            => 'logout.php',
    'logout.php'        => 'logout.php',
    'dashboard'         => 'dashboard.php',
    'dashboard.php'     => 'dashboard.php',
    'builder'           => 'builder.php',
    'builder.php'       => 'builder.php',
    'save_biodata.php'  => 'save_biodata.php',
    'preview'           => 'preview.php',
    'preview.php'       => 'preview.php',
    'download_pdf.php'  => 'download_pdf.php',
    'change_password'   => 'change_password.php',
    'change_password.php' => 'change_password.php',
];

if (!isset($routeMap[$uriPath])) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>404 Not Found</title></head><body><h1>404 - Page Not Found</h1><p><a href="index.php">Go to Home</a></p></body></html>';
    exit;
}

$targetFile = $routeMap[$uriPath];
$_SERVER['PHP_SELF']    = '/' . $targetFile;
$_SERVER['SCRIPT_NAME'] = '/' . $targetFile;

require $rootDir . DIRECTORY_SEPARATOR . $targetFile;
