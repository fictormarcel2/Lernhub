<?php
session_start();
require_once __DIR__ . "/../database/db_connect.php";

if (!isset($_SESSION["user_id"])) {
    die("Zugriff verweigert!");
}

$editMode = false;
$error = "";

$user_id = $_SESSION['user_id'];
$fach_id = intval($_GET['fach_id']);
if (isset($_GET["fach_id"])) {
    try {
        // Prüfen ob bereits favorisiert
        $stmt = $pdo->prepare("SELECT user_id FROM favorisierte_faecher WHERE user_id = ? AND fach_id = ?");
        $stmt->execute([$user_id, $fach_id]);

        if ($stmt->rowCount() > 0) {
            // Bereits favorisiert - entfernen (Toggle-Funktion)
            $stmt = $pdo->prepare("DELETE FROM favorisierte_faecher WHERE user_id = ? AND fach_id = ?");
            $stmt->execute([$user_id, $fach_id]);
            $message = "Fach aus Favoriten entfernt";
        } else {
            // Noch nicht favorisiert - hinzufügen
            $stmt = $pdo->prepare("INSERT INTO favorisierte_faecher (user_id, fach_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $fach_id]);
            $message = "Fach zu Favoriten hinzugefügt";
        }

        // Zurück zur vorherigen Seite
        if (isset($_SERVER['HTTP_REFERER'])) {
            header('Location: ' . $_SERVER['HTTP_REFERER']);
        } else {
            header('Location: /index');
        }
        exit;

    } catch (PDOException $e) {
        die("Fehler beim Favorisieren: " . $e->getMessage());
    }
} else {
    die("Keine Fach-ID angegeben!");
}