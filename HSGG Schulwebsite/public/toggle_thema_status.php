<?php
// public/toggle_thema_status.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/../database/db_connect.php';

header('Content-Type: application/json');

// 1. Login prüfen
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Nicht eingeloggt']);
    exit;
}

// 2. Daten empfangen
$input = json_decode(file_get_contents('php://input'), true);
$thema_id = isset($input['thema_id']) ? (int)$input['thema_id'] : 0;
$user_id = $_SESSION['user_id'];

if (!$thema_id) {
    echo json_encode(['success' => false, 'message' => 'Keine ID']);
    exit;
}

try {
    // 3. Sicherheitscheck: Gibt es ein Quiz für dieses Thema?
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_fragen WHERE themen_id = ?");
    $stmt->execute([$thema_id]);
    $quiz_count = $stmt->fetchColumn();

    // WENN ein Quiz existiert, darf man NICHT manuell abhaken!
    if ($quiz_count > 0) {
        echo json_encode(['success' => false, 'message' => 'Bitte löse das Quiz, um dieses Thema abzuschließen!']);
        exit;
    }

    // 4. Status Toggeln (Wenn erledigt -> löschen, wenn nicht -> einfügen)
    // Erst prüfen, ob schon erledigt
    $check = $pdo->prepare("SELECT 1 FROM themen_geloest WHERE user_id = ? AND themen_id = ?");
    $check->execute([$user_id, $thema_id]);
    $is_done = $check->fetchColumn();

    if ($is_done) {
        // Entfernen (Uncheck)
        $delete = $pdo->prepare("DELETE FROM themen_geloest WHERE user_id = ? AND themen_id = ?");
        $delete->execute([$user_id, $thema_id]);
        $new_status = false;
    } else {
        // Hinzufügen (Check)
        $insert = $pdo->prepare("INSERT INTO themen_geloest (user_id, themen_id) VALUES (?, ?)");
        $insert->execute([$user_id, $thema_id]);
        $new_status = true;
    }

    // Optional: Erfolge prüfen (falls "Erste Aufgabe erledigt" o.ä.)
    require_once __DIR__ . '/../functions/check_achievements.php';
    checkAchievements($pdo, $user_id);

    echo json_encode(['success' => true, 'is_done' => $new_status]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB Fehler: ' . $e->getMessage()]);
}