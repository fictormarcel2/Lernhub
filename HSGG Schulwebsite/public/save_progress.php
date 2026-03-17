<?php

session_start();
include __DIR__ . '/../database/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Nicht eingeloggt');
}

$uid = $_SESSION['user_id'];
$themen_id = $_POST['themen_id'] ?? null;
$status = $_POST['status'] ?? null;

if (!$themen_id || !in_array($status, [0, 1])) {
    http_response_code(400);
    exit('Ungültige Daten');
}

if ($status == 1) {
    // Eintrag hinzufügen
    $stmt = $pdo->prepare("INSERT IGNORE INTO themen_geloest (themen_id, user_id) VALUES (?, ?)");
    $stmt->execute([$themen_id, $uid]);
} else {
    // Eintrag löschen
    $stmt = $pdo->prepare("DELETE FROM themen_geloest WHERE themen_id = ? AND user_id = ?");
    $stmt->execute([$themen_id, $uid]);
}

http_response_code(200);