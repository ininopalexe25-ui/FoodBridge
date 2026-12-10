<?php
declare(strict_types=1);

/**
 * Front controller untuk deployment Vercel (vercel-php).
 * Hanya meneruskan request ke daftar halaman publik yang diizinkan
 * agar file internal (config/, includes/, structures/, database.sql, .env)
 * tidak pernah dapat diakses langsung dari browser.
 */

$rootDir = dirname(__DIR__);
$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$normalized = '/' . ltrim($uriPath, '/');

if ($normalized === '/favicon.ico') {
    http_response_code(204);
    exit;
}

$routes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/debug.php' => 'debug.php',
    '/auth/login.php' => 'auth/login.php',
    '/auth/register.php' => 'auth/register.php',
    '/auth/logout.php' => 'auth/logout.php',
    '/pages/dashboard_donatur.php' => 'pages/dashboard_donatur.php',
    '/pages/dashboard_panti.php' => 'pages/dashboard_panti.php',
    '/pages/dashboard_relawan.php' => 'pages/dashboard_relawan.php',
    '/pages/linked_list.php' => 'pages/linked_list.php',
    '/pages/stack.php' => 'pages/stack.php',
    '/pages/uji_performa.php' => 'pages/uji_performa.php',
];

if (!isset($routes[$normalized])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

$targetRel = $routes[$normalized];
$targetFile = $rootDir . '/' . $targetRel;

if (!is_file($targetFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

// Sinkronkan PHP_SELF & SCRIPT_NAME agar highlight navbar aktif tetap akurat.
$_SERVER['PHP_SELF'] = '/' . $targetRel;
$_SERVER['SCRIPT_NAME'] = '/' . $targetRel;

chdir(dirname($targetFile));
require $targetFile;
