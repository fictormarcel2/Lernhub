<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../database/db_connect.php';

if (!isset($_SESSION["user_id"]) || !($_SESSION["role"] === 1 || $_SESSION["role"] === 2)) {
    die("Zugriff verweigert!");
}

$errors = [];
$thema = [
        "name" => "",
        "beschreibung" => "",
        "datei_pfad" => "",
        "schwierigkeitsgrad" => 1
];

$editMode = false;
$fach_id = isset($_GET['fach_id']) ? (int)$_GET['fach_id'] : null;
$thema_id = isset($_GET['thema_id']) ? (int)$_GET['thema_id'] : null;

if (!$fach_id) {
    die("Kein Fach angegeben.");
}

// --- NEU: Fach-Daten laden (Wichtig für Berechtigung & Links) ---
$stmt_fach = $pdo->prepare("SELECT * FROM faecher WHERE id = ?");
$stmt_fach->execute([$fach_id]);
$fach_data = $stmt_fach->fetch();

if (!$fach_data) {
    die("Fach nicht gefunden.");
}
// -------------------------------------------------------------

/* -------------------------------------------------------
   Wenn Thema existiert → Daten + verwandte Themen laden
-------------------------------------------------------- */
$verwandte_ids = [];

if ($thema_id) {
    $editMode = true;

    // Thema laden
    $stmt = $pdo->prepare("SELECT * FROM themen WHERE id = ?");
    $stmt->execute([$thema_id]);
    $fetched = $stmt->fetch();

    if ($fetched) $thema = $fetched;

    // Verwandte Themen laden
    $stmt = $pdo->prepare("SELECT themen_id_2 FROM verwandte_themen WHERE themen_id_1 = ?");
    $stmt->execute([$thema_id]);
    $verwandte_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/* -------------------------------------------------------
   ALLE THEMEN DES FACHS HOLEN
-------------------------------------------------------- */
$stmt_all = $pdo->prepare("SELECT id, name FROM themen WHERE fach_id = ? ORDER BY name");
$stmt_all->execute([$fach_id]);
$alle_themen = $stmt_all->fetchAll(PDO::FETCH_ASSOC);


// 2. Berechtigung zum Löschen VORHER prüfen
$canDelete = false;
// ÄNDERUNG: Wir nutzen $fach_data statt $fach (da wir es oben so genannt haben)
if ($editMode && (($fach_data["angelegt_von"] ?? null) === $_SESSION["user_id"] || $_SESSION["role"] === 1)) {
    $canDelete = true;
}

/* -------------------------------------------------------
   SPEICHERN
-------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $beschreibung = trim($_POST['beschreibung']);
    $schwierigkeit = (int)$_POST['schwierigkeitsgrad'];
    $user_id = $_SESSION['user_id'];

    // Verwandte Themen aus POST
    $verwandte_themen = isset($_POST['verwandte_themen']) ? $_POST['verwandte_themen'] : [];

    // Wir behalten den alten Pfad, falls kein neuer hochgeladen wird
    $datei_pfad = $editMode ? $thema['datei_pfad'] : null;

    /* ----------------------- PDF Upload ----------------------- */
    if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
        // ÄNDERUNG: Absoluter Upload Ordner
        $upload_dir = __DIR__ . '/pdf/'; // Stelle sicher, dass dieser Ordner existiert (ggf. ../public/pdf)
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $filename = uniqid() . '-' . basename($_FILES['pdf']['name']);
        $ziel = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['pdf']['tmp_name'], $ziel)) {
            // ÄNDERUNG: Pfad mit Slash am Anfang speichern!
            $datei_pfad = '/pdf/' . $filename;
        } else {
            $errors[] = "Fehler beim Hochladen der PDF.";
        }
    }

    if (empty($name)) $errors[] = "Bitte einen Titel eingeben.";

    /* ----------------------- Wenn alles ok ----------------------- */
    if (empty($errors)) {

        /* ----------------------- UPDATE ----------------------- */
        if ($editMode) {
            $sql = "UPDATE themen SET name=?, beschreibung=?, schwierigkeitsgrad=?, bearbeitungsdatum=CURDATE()";
            $params = [$name, $beschreibung, $schwierigkeit];

            // Nur updaten, wenn eine neue Datei hochgeladen wurde oder wir den Pfad explizit ändern wollen
            // (Hier vereinfacht: Wenn $datei_pfad gesetzt ist, überschreiben wir es)
            if ($datei_pfad) {
                $sql .= ", datei_pfad=?";
                $params[] = $datei_pfad;
            }

            $sql .= " WHERE id=?";
            $params[] = $thema_id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

        } else {

            /* ----------------------- INSERT ----------------------- */
            $sql = "INSERT INTO themen (name, beschreibung, schwierigkeitsgrad, bearbeitungsdatum, fach_id, angelegt_von, datei_pfad)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                    $name, $beschreibung, $schwierigkeit,
                    date('Y-m-d'), $fach_id, $user_id, $datei_pfad
            ]);

            $thema_id = $pdo->lastInsertId();
        }

        /* -------------------------------------------------------
           VERWANDTE THEMEN AKTUALISIEREN
        -------------------------------------------------------- */
        $stmt = $pdo->prepare("DELETE FROM verwandte_themen WHERE themen_id_1 = ?");
        $stmt->execute([$thema_id]);

        if (!empty($verwandte_themen)) {
            $stmt = $pdo->prepare("INSERT INTO verwandte_themen (themen_id_1, themen_id_2) VALUES (?, ?)");
            foreach ($verwandte_themen as $vt) {
                $stmt->execute([$thema_id, $vt]);
            }
        }

        // ÄNDERUNG: Redirect auf die schöne URL (/faecher/ID)
        header("Location: /faecher/" . $fach_id);
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title><?= $editMode ? 'Thema bearbeiten' : 'Neues Thema' ?></title>
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>

    <link rel="stylesheet" href="/src/styles/thema_bearbeiten.css">
</head>
<body>

<div class="form-container">
    <a href="/faecher/<?= $fach_id ?>" class="back"> Abbrechen & Zurück</a>

    <h1><?= $editMode ? 'Thema bearbeiten' : 'Neues Thema erstellen' ?></h1>

    <?php if (!empty($errors)): ?>
        <div class="error-box"> <?php foreach ($errors as $err) echo "<p style='margin:0'>$err</p>"; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <fieldset>
            <legend>Allgemeine Daten</legend>

            <div class="form-group">
                <label>Titel:</label>
                <input type="text" name="name" value="<?= htmlspecialchars($thema['name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Beschreibung:</label>
                <textarea name="beschreibung"><?= htmlspecialchars($thema['beschreibung']) ?></textarea>
            </div>

            <div class="form-group">
                <label>Schwierigkeitsgrad:</label>
                <select name="schwierigkeitsgrad">
                    <option value="1" <?= $thema['schwierigkeitsgrad']==1 ? 'selected':'' ?>>Einfach</option>
                    <option value="2" <?= $thema['schwierigkeitsgrad']==2 ? 'selected':'' ?>>Mittel</option>
                    <option value="3" <?= $thema['schwierigkeitsgrad']==3 ? 'selected':'' ?>>Schwer</option>
                </select>
            </div>
        </fieldset>

        <fieldset>
            <legend>Material & Verknüpfungen</legend>

            <div class="form-group">
                <label for="verwandte_themen">Verwandte Themen:</label>
                <select name="verwandte_themen[]" id="verwandte_themen" multiple size="6">
                    <?php foreach ($alle_themen as $t): ?>
                        <?php if ($editMode && $t['id'] == $thema_id) continue; ?>

                        <option value="<?= $t['id'] ?>"
                                <?= in_array($t['id'], $verwandte_ids) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['name']) ?>
                        </option>

                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>PDF:</label>
                <input type="file" name="pdf" id="pdfInput">

                <button type="button" id="togglePreviewBtn" class="mini-btn4">
                    PDF-Vorschau anzeigen
                </button>

                <div id="pdfPreviewContainer" style="margin-top:15px; display:none;">
                    <?php
                    // Sicherstellen, dass der Pfad absolut ist
                    $previewPath = '';
                    if($editMode && !empty($thema['datei_pfad'])) {
                        // Slash am Anfang erzwingen, falls in DB noch alt gespeichert
                        $previewPath = '/' . ltrim($thema['datei_pfad'], '/');
                    }
                    ?>
                    <embed
                            id="pdfPreview"
                            src="<?= htmlspecialchars($previewPath) ?>"
                            data-old-pdf="<?= htmlspecialchars($previewPath) ?>"
                            type="application/pdf"
                            width="100%"
                            height="420px"
                    />
                </div>
            </div>

        </fieldset>

        <div class="form-actions">
            <a href="/faecher/<?= $fach_id ?>" class="cancel-link">Abbrechen</a>
            <button type="submit" class="save-button">Speichern</button>
        </div>
    </form>
</div>
<script src="/src/script/aufgaben.js"></script>


</body>
</html>