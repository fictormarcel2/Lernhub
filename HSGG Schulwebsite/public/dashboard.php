<?php
// dashboard.php
session_start();

// Wenn nicht eingeloggt -> Ab zum Login
if (!isset($_SESSION['user_id'])) {
    header("Location: /login");
    exit;
}

$role = $_SESSION['role'] ?? 0;

// Hier ist die Weiche:
if ($role == 1 || $role == 2) {
    // Es ist ein Lehrer oder Admin
    // Du kannst die Datei direkt einbinden:
    include 'dashboard_lehrer.php';
    // ODER wenn du keine extra Datei hast, hier den HTML-Code für Lehrer schreiben
} elseif ($role == 3) {
    // Es ist ein Schüler
    include 'dashboard_schueler.php';
} else {
    echo "Unbekannte Rolle.";
}
?>