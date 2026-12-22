<?php
/**
 * Vercel Serverless Function Entry Point for Hospital Management System
 */
$demoAssets = [
    '/demo/index.html' => ['index.html', 'text/html; charset=utf-8'],
    '/demo/demo.css' => ['demo.css', 'text/css; charset=utf-8'],
    '/demo/demo.js' => ['demo.js', 'text/javascript; charset=utf-8'],
];
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/hospital') {
    header('Location: /hospital/');
    exit;
}
if (in_array($path,['/hospital/desk.css','/hospital/desk.js','/hospital/qrcode.min.js'],true)) {
    header('Content-Type: ' . ($path === '/hospital/desk.css' ? 'text/css' : 'text/javascript') . '; charset=utf-8');
    readfile(__DIR__ . '/../lan/public/' . basename($path));
    exit;
}
if ($path === '/hospital/') {
    define('HOSTED_DESK', true);
    require_once __DIR__ . '/../config/app.php';
    require __DIR__ . '/../lan/public/index.php';
    exit;
}

if ($path === '/demo' || $path === '/demo/') {
    header('Location: /demo/index.html');
    exit;
}

if (isset($demoAssets[$path])) {
    [$file, $type] = $demoAssets[$path];
    header('Content-Type: ' . $type);
    header('X-Content-Type-Options: nosniff');
    readfile(__DIR__ . '/../demo/' . $file);
    exit;
}

require __DIR__ . '/../index.php';
