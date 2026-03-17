<?php
session_start();
require __DIR__ . '/../database/db_connect.php';

// Nur Lehrer (Rolle 2) oder Admin (Rolle 1)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 1 && $_SESSION['role'] != 2)) {
    header("Location: /login");
    exit;
}

$message = '';
$user_id = $_SESSION['user_id'];

// 1. Fächer des aktuellen Lehrers laden (für das Dropdown)
$stmt = $pdo->prepare("SELECT id, name FROM faecher WHERE angelegt_von = ?");
$stmt->execute([$user_id]);
$meine_faecher = $stmt->fetchAll();

// WURDE DAS FORMULAR ABGESCHICKT?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titel = trim($_POST['titel'] ?? '');
    $beschreibung = trim($_POST['beschreibung'] ?? '');
    $icon = trim($_POST['icon'] ?? '🏆');
    $bedingung_typ = $_POST['bedingung_typ'] ?? '';
    $bedingung_wert = (int)($_POST['bedingung_wert'] ?? 0);
    $fach_id = (int)($_POST['fach_id'] ?? 0); // Das gewählte Fach

    // Validierung: Gehört das Fach wirklich dem Lehrer? (Sicherheit)
    $fach_valid = false;
    foreach ($meine_faecher as $f) {
        if ($f['id'] == $fach_id) $fach_valid = true;
    }

    if ($titel && $beschreibung && $bedingung_typ && $bedingung_wert > 0 && $fach_valid) {
        try {
            $stmt = $pdo->prepare("INSERT INTO erfolge (titel, beschreibung, icon, bedingung_typ, bedingung_wert, fach_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titel, $beschreibung, $icon, $bedingung_typ, $bedingung_wert, $fach_id]);
            $message = '<div class="success-box">Erfolg "' . htmlspecialchars($titel) . '" wurde angelegt!</div>';
        } catch (PDOException $e) {
            $message = '<div class="error-box">Fehler: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message = '<div class="error-box">Bitte alle Felder ausfüllen und ein gültiges Fach wählen.</div>';
    }
}

// BEREITS VORHANDENE ERFOLGE LADEN (Nur die von diesem Lehrer angelegten Fächer betreffend)
// Wir joinen hier, um sicherzugehen, dass wir nur Erfolge zu Fächern dieses Lehrers anzeigen
$stmt = $pdo->prepare("
    SELECT e.*, f.name as fach_name 
    FROM erfolge e 
    JOIN faecher f ON e.fach_id = f.id 
    WHERE f.angelegt_von = ?
    ORDER BY e.id DESC
");
$stmt->execute([$user_id]);
$erfolge = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Erfolg anlegen</title>
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="src/styles/dashboard.css">
    <style>
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 8px; }
        .success-box { background: #d4edda; color: #155724; padding: 10px; border-radius: 8px; margin-bottom: 20px; }
        .error-box { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 8px; margin-bottom: 20px; }
        .erfolg-list-item { background: white; padding: 10px; margin-bottom: 5px; border-radius: 8px; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .preview-icon { font-size: 2rem; }
        .fach-badge { background: #e2e8f0; color: #4a5568; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../components/header.php'; ?>

<main class="layout" style="grid-template-columns: 1fr 1fr;">

    <div>
        <div class="big-card">
            <h2>🏆 Neuen Erfolg erstellen</h2>
            <?= $message ?>

            <?php if(empty($meine_faecher)): ?>
                <p>Du hast noch keine Fächer angelegt. Bitte erstelle erst ein Fach.</p>
            <?php else: ?>

                <form action="/erfolg_erstellen" method="POST">
                    <div class="form-group">
                        <label for="fach_id">Für welches Fach?</label>
                        <select name="fach_id" id="fach_id" required>
                            <?php foreach($meine_faecher as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="titel">Titel</label>
                        <input type="text" name="titel" id="titel" placeholder="z.B. Mathe-Genie" required>
                    </div>

                    <div class="form-group">
                        <label for="icon">Icon (Emoji)</label>
                        <input type="text" name="icon" id="icon" value="🏆" required>
                    </div>

                    <div class="form-group">
                        <label for="beschreibung">Beschreibung</label>
                        <textarea name="beschreibung" id="beschreibung" rows="2" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="bedingung_typ">Bedingung</label>
                        <select name="bedingung_typ" id="bedingung_typ" required>
                            <option value="quiz_anzahl">Anzahl bestandener Quizze</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="bedingung_wert">Benötigte Anzahl</label>
                        <input type="number" name="bedingung_wert" id="bedingung_wert" placeholder="5" min="1" required>
                    </div>

                    <button type="submit" class="mini-btn4" style="color:white; width:100%;">Speichern</button>
                </form>
            <?php endif; ?>
        </div>
        <br>
        <a href="<?= url('dashboard') ?>">← Zurück zum Dashboard</a>
    </div>

    <div>
        <div class="big-card">
            <h3>Deine Erfolge</h3>
            <?php if (empty($erfolge)): ?>
                <p>Keine Erfolge angelegt.</p>
            <?php else: ?>
                <?php foreach ($erfolge as $e): ?>
                    <div class="erfolg-list-item">
                        <span class="preview-icon"><?= htmlspecialchars($e['icon']) ?></span>
                        <div>
                            <strong><?= htmlspecialchars($e['titel']) ?></strong>
                            <span class="fach-badge"><?= htmlspecialchars($e['fach_name']) ?></span>
                            <div style="font-size: 0.85rem; color: #666;">
                                <?= htmlspecialchars($e['beschreibung']) ?>
                            </div>
                            <div style="font-size: 0.8rem; color: #888;">
                                Ziel: <?= $e['bedingung_wert'] ?>x <?= $e['bedingung_typ'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php include __DIR__ . '/../components/small_footer.php'; ?>
</body>
</html>