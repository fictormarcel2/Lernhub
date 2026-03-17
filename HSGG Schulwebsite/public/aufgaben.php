<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../database/db_connect.php';

// Initialisierung
$fach = null;

// 1. Fall: Wir haben eine ID (z.B. aus /fach/1)
if (isset($_GET['fach_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM faecher WHERE id = ?");
    $stmt->execute([$_GET['fach_id']]);
    $fach = $stmt->fetch();

// 2. Fall: Wir haben einen Namen (z.B. aus /fach/Mathematik)
} elseif (isset($_GET['fach_name'])) {
    $stmt = $pdo->prepare("SELECT * FROM faecher WHERE name = ?");
    $stmt->execute([$_GET['fach_name']]);
    $fach = $stmt->fetch();
} else {
    die("Fehler: Kein Fach angegeben.");
}

// Sicherheitscheck: Wurde das Fach gefunden?
if (!$fach) {
    die("Fach nicht gefunden.");
}

// WICHTIG: Jetzt aktualisieren wir die Variablen mit den echten Daten aus der DB
$fach_id = (int)$fach['id'];
$aktuelles_fach = $fach['name'];

// Link für Lehrer definieren (jetzt wo wir die ID sicher haben)
$destLink = '/aufgaben_bearbeiten?fach_id=' . $fach_id;


// Themen laden (jetzt ist $fach_id garantiert gesetzt)
$themen = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM themen WHERE fach_id = ? ORDER BY id ASC");
    $stmt->execute([$fach_id]);
    $themen = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
    die("Fehler beim Abrufen der Themen: " . $e->getMessage());
}


// Fortschritt prüfen (User Login)
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];

    foreach ($themen as &$t) {
        $stmt2 = $pdo->prepare("
            SELECT 1 FROM themen_geloest 
            WHERE user_id = ? AND themen_id = ?
        ");
        $stmt2->execute([$uid, $t['id']]);
        $t['done'] = $stmt2->fetchColumn() ? 1 : 0;
    }
    unset($t);
}

function schwierigkeit($schwierigkeit){
    if ($schwierigkeit === 1) echo 'Einfach';
    elseif ($schwierigkeit === 2) echo 'Mittel';
    elseif ($schwierigkeit === 3) echo 'Schwierig';
    else echo 'Unbekannt';
}

$is_teacher = false;
if (isset($_SESSION["role"]) && ($_SESSION["role"] === 1 || $_SESSION["role"] === 2)) { $is_teacher = true; }

$highlightId = $_GET['highlight_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Themenwahl: <?php echo htmlspecialchars($aktuelles_fach); ?></title>
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>

    <link rel="stylesheet" href="/src/styles/aufgaben.css">
</head>
<body>

<?php include __DIR__ . '/../components/header.php'; ?>

<main>
    <section>
        <a href="/faecher" class="back">← Zurück zur Fächerübersicht</a>

        <div class="page-header">
            <div>
                <h1><?php echo htmlspecialchars($aktuelles_fach); ?></h1>
                <p class="page-subtitle">Wähle ein Thema aus und lade dir Übungsblätter herunter</p>
            </div>
            <?php if(!$is_teacher):?>
                <div class="ausblenden">
                    <a id="hide-completed-link">Abgeschlossene Themen ausblenden</a>
                </div>
            <?php endif;?>
            <?php if($is_teacher):?>
                <div class="flex-right">
                    <a href= "<?= $destLink ?>" class="mini-btn4">+ Neues Thema hinzufügen</a>
                </div>
            <?php endif;?>
        </div>

        <div class="subject">
            <div class="topics">
                <?php if(!$is_teacher):?>
                    <div class="fortschritt-box">
                        <div class="fortschritt-header">
                            <h2>Dein Fortschritt</h2>
                            <div class="fortschritt" id="progress-percent">0%</div>
                        </div>

                        <div class="progress">
                            <div class="progress-info" id="progress-subtitle">
                                <p>0 von <?php echo count($themen); ?> Themen abgeschlossen</p>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>
                <?php endif;?>

                <?php if (empty($themen)): ?>
                    <p>Es sind noch keine Themen verfügbar. Bitte schau später noch einmal vorbei!</p>
                <?php else: ?>
                    <?php foreach ($themen as $thema): ?>

                        <?php
                        // Verwandte Themen abrufen
                        $stmt_rel = $pdo->prepare("SELECT themen_id_2 FROM verwandte_themen WHERE themen_id_1 = ?");
                        $stmt_rel->execute([$thema['id']]);
                        $verwandte = $stmt_rel->fetchAll(PDO::FETCH_COLUMN);

                        $thema['verwandte_themen'] = $verwandte;
                        $highlight_class = (isset($highlightId) && $highlightId == $thema['id']) ? 'is-highlighted' : '';

                        include __DIR__ . '/../components/aufgabenkarten.php';
                        ?>

                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../components/small_footer.php'; ?>

<script src="/src/script/aufgaben.js"></script>

</body>
</html>