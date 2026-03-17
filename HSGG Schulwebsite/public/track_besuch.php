<?php
session_start();
include __DIR__ . '/../database/db_connect.php';

header('Content-Type: application/json');

// Stellen Sie sicher, dass ein Benutzer eingeloggt ist (Rolle 3 = Schüler)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Nicht autorisiert.']);
    exit;
}

// Stellen Sie sicher, dass die fach_id übergeben wurde
$fach_id = $_POST['fach_id'] ?? null;
$user_id = $_SESSION['user_id'];

if (empty($fach_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Fach-ID fehlt.']);
    exit;
}

try {
    // SQL-Befehl zum Speichern des Besuchs in fach_besuche
    $sql = "INSERT INTO fach_besuche (user_id, fach_id) VALUES (:user_id, :fach_id)";

    $stmt = $pdo->prepare($sql);

    // Parameter binden
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':fach_id', $fach_id, PDO::PARAM_INT);

    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'Besuch erfolgreich getrackt.']);

} catch (\PDOException $e) {
    // Fehlerbehandlung
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Datenbankfehler: ' . $e->getMessage()]);
}
?>