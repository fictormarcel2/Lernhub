<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . "/../database/db_connect.php";
include __DIR__ . '/../includes/config.php';
include __DIR__ . '/../includes/head.php';

if (!isset($_SESSION["user_id"]) || !($_SESSION["role"] === 1 ||$_SESSION["role"] === 2)) {
    die("Zugriff verweigert!");
}

$editMode = false;
$error = "";
// Standardwerte, damit kein "Undefined array key" Fehler kommt
$fach = [
        "name" => "",
        "beschreibung" => "",
        "bildpfad" => "",
        "angelegt_von" => null // Wichtig für die Berechtigungsprüfung unten
];

// 1. Daten abrufen (falls Bearbeiten)
if (isset($_GET["fach_id"])) {
    $editMode = true;
    $stmt = $pdo->prepare("SELECT * FROM faecher WHERE id = ?");
    $stmt->execute([$_GET["fach_id"]]);
    $fetchedFach = $stmt->fetch();

    if (!$fetchedFach) die("Fach nicht gefunden");
    $fach = $fetchedFach;
}

// 2. Berechtigung zum Löschen VORHER prüfen (damit wir es im POST nutzen können)
$canDelete = false;
// Wir nutzen ?? null, falls der Key noch nicht existiert (bei neuem Fach)
if ($editMode && (($fach["angelegt_von"] ?? null) === $_SESSION["user_id"] || $_SESSION["role"] === 1)) {
    $canDelete = true;
}

// 3. Formular abgeschickt (Speichern ODER Löschen)
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // A) LÖSCHEN LOGIK
    if (isset($_POST["delete_fach"])) {
        if ($canDelete) {
            // Erst abhängige Daten löschen? (Optional, falls Foreign Keys existieren, sonst macht MySQL das oft selbst oder wirft Fehler)
            // Hier einfaches Löschen:
            try {
                $stmt = $pdo->prepare("DELETE FROM faecher WHERE id = ?");
                $stmt->execute([$_GET["fach_id"]]);

                // Optional: Auch das Bild vom Server löschen, um Speicher zu sparen
                if (!empty($fach["bildpfad"]) && file_exists(__DIR__ . $fach["bildpfad"])) {
                    unlink(__DIR__ . $fach["bildpfad"]);
                }

                header("Location: /faecher");
                exit;
            } catch (\PDOException $e) {
                $error = "Fehler beim Löschen: " . $e->getMessage();
            }
        } else {
            $error = "Du hast keine Berechtigung, dieses Fach zu löschen.";
        }
    }

    // B) SPEICHERN LOGIK (Nur ausführen, wenn NICHT gelöscht wurde)
    else {
        $name = trim($_POST["name"]);
        $beschreibung = trim($_POST["beschreibung"]);
        $user_id = $_SESSION["user_id"];

        // Bild hochladen
        $bildpfad = $fach["bildpfad"] ?? "";
        if (!empty($_FILES["bild"]["name"])) {
            $targetDir = __DIR__ . "/images/";
            $dateiname = time() . "_" . basename($_FILES["bild"]["name"]);
            $bildpfad = "/images/" . $dateiname;
            move_uploaded_file($_FILES["bild"]["tmp_name"], $targetDir . $dateiname);
        }

        try {
            if ($editMode) {
                $stmt = $pdo->prepare("UPDATE faecher SET name=?, beschreibung=?, bildpfad=? WHERE id=?");
                $stmt->execute([$name, $beschreibung, $bildpfad, $_GET["fach_id"]]);
                header("Location: /faecher");
                exit;
            } else {
                $stmt = $pdo->prepare("INSERT INTO faecher (name, beschreibung, angelegt_von, bildpfad) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $beschreibung, $user_id, $bildpfad]);

                $neue_fach_id = $pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO favorisierte_faecher (user_id, fach_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $neue_fach_id]);

                header("Location: /faecher");
                exit;
            }
        } catch (\PDOException $e) {
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title><?= $editMode ? "Fach bearbeiten" : "Neues Fach erstellen" ?></title>
    <link rel="stylesheet" href="src/styles/global.css">
    <link rel="stylesheet" href="src/styles/variable.css">
    <link rel="stylesheet" href="src/styles/thema_bearbeiten.css">
</head>
<body>

<div class="form-container">
    <a href="/faecher" class="back"> Abbrechen & Zurück zur Übersicht</a>

    <h1><?= $editMode ? "Fach bearbeiten" : "Neues Fach erstellen" ?></h1>

    <?php if (!empty($error)): ?>
        <div class="error-box">
            <p style='margin:0'><?= htmlspecialchars($error) ?></p>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <fieldset>
            <legend>Basisdaten</legend>

            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" placeholder="Name" value="<?= htmlspecialchars($fach["name"]) ?>" required>
            </div>

            <div class="form-group">
                <label>Beschreibung</label>
                <textarea name="beschreibung" placeholder="Beschreibung"><?= htmlspecialchars($fach["beschreibung"]) ?></textarea>
            </div>

            <div class="form-group">
                <label>Vorschaubild</label>
                <input type="file" name="bild">
                <?php if (!empty($fach["bildpfad"])): ?>
                    <br><img src="<?= htmlspecialchars($fach["bildpfad"]) ?>" width="150" style="margin-top:10px; border-radius:5px;">
                <?php endif; ?>
            </div>
        </fieldset>

        <div class="form-actions">
            <?php if ($canDelete): ?>
                <button type="submit"
                        name="delete_fach"
                        value="1"
                        class="delete-button"
                        onclick="return confirm('Möchtest du dieses Fach wirklich unwiderruflich löschen?');">
                    &times; Löschen
                </button>
            <?php endif; ?>

            <a href="/faecher" class="cancel-link">Abbrechen</a>
            <button type="submit" class="save-button"><?= $editMode ? "Speichern" : "Erstellen" ?></button>
        </div>
    </form>
</div>
</body>
</html>