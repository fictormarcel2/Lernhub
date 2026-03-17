<?php
// router.php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 1. Statische Dateien durchlassen (Bilder, CSS, JS)
if (file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

// 2. Startseite
if ($uri === '/' || $uri === '/index') {
    require 'index.php';
    exit;
}

// 3. FÄCHER ROUTING (/fach/5 oder /fach/Mathematik)
if (preg_match('#^/faecher/([^/]+)$#', $uri, $matches)) {
    $wert = urldecode($matches[1]);

    if (ctype_digit($wert)) {
        $_GET['fach_id'] = $wert;
    } else {
        $_GET['fach_name'] = $wert;
    }
    require 'aufgaben.php';
    exit;
}

if (preg_match('#^/faecher/([^/]+)/([^/]+)$#', $uri, $matches)) {
    $_GET['fach_name']  = urldecode($matches[1]);
    $_GET['thema_name'] = urldecode($matches[2]);

    // Prüfen auf Vorschau (?preview=1) passiert automatisch durch PHP
    require 'quiz_player.php';
    exit;
}

if ($uri === '/toggle_status') {
    require 'toggle_thema_status.php';
    exit;
}

// 4. THEMA BEARBEITEN ROUTING
if (preg_match('#^/thema/bearbeiten/(\d+)$#', $uri, $matches)) {
    $_GET['thema_id'] = $matches[1];
    require 'quiz_bearbeiten.php';
    exit;
}

// 5. DASHBOARD ROUTING (Spezialfall)
// Wir leiten einfach auf dashboard.php weiter. Die Logik passiert DORT.
if ($uri === '/dashboard') {
    require 'dashboard.php';
    exit;
}

// 6. AUTOMATISCHES MAPPING (für login, logout, register etc.)
$cleanUri = rtrim($uri, '/');
if (file_exists(__DIR__ . $cleanUri . '.php')) {
    require __DIR__ . $cleanUri . '.php';
    exit;
}

// 404
http_response_code(404);
echo "404 - Seite nicht gefunden";
?>