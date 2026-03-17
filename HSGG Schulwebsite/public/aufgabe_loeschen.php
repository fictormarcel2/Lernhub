<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../database/db_connect.php';

// Zugriffskontrolle: nur Lehrer/Admin
if (!isset($_SESSION["user_id"]) || !($_SESSION["role"] === 1 || $_SESSION["role"] === 2)) {
    die("Zugriff verweigert!");
}

$thema_id = isset($_GET['thema_id']) ? (int)$_GET['thema_id'] : null;
$fach_id  = isset($_GET['fach_id']) ? (int)$_GET['fach_id'] : null;

if (!$thema_id || !$fach_id) {
    die("Ungültige Anfrage.");
}

// Thema laden, um ggf. PDF-Datei zu löschen
$stmt = $pdo->prepare("SELECT datei_pfad FROM themen WHERE id = ?");
$stmt->execute([$thema_id]);
$thema = $stmt->fetch();

if ($thema) {
    // PDF-Datei löschen, falls vorhanden
    if (!empty($thema['datei_pfad'])) {
        $file_path = __DIR__ . 'aufgabe_loeschen.php/' . $thema['datei_pfad'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    // Thema aus der Datenbank löschen
    $delete_stmt = $pdo->prepare("DELETE FROM themen WHERE id = ?");
    $delete_stmt->execute([$thema_id]);
}

// Zurück zur Aufgabenübersicht
$stmt_name = $pdo->prepare("SELECT name FROM faecher WHERE id = ?");
$stmt_name->execute([$fach_id]);
$fach_name = $stmt_name->fetchColumn();

// 2. Weiterleiten mit Namen (urlencode macht Leerzeichen sicher)
header("Location: /faecher/" . urlencode($fach_name));
exit;
