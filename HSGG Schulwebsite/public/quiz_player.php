<?php
/** @var PDO $pdo */
include __DIR__ . '/../database/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// POST: Ergebnis speichern
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Bitte erst einloggen.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $thema_id_save = $input['thema_id'] ?? null;
    $user_id = $_SESSION['user_id'];

    if (!$thema_id_save) {
        echo json_encode(['success' => false, 'message' => 'Fehler: Keine Themen-ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO themen_geloest (themen_id, user_id) VALUES (?, ?)");
        $stmt->execute([$thema_id_save, $user_id]);

        $stmtFindQuestion = $pdo->prepare("SELECT id FROM quiz_fragen WHERE themen_id = ? LIMIT 1");
        $stmtFindQuestion->execute([$thema_id_save]);
        $questionId = $stmtFindQuestion->fetchColumn();

        if ($questionId) {
            $stmtQuiz = $pdo->prepare("INSERT IGNORE INTO quiz_geloest (quiz_id, user_id) VALUES (?, ?)");
            $stmtQuiz->execute([$questionId, $user_id]);
        }

        require_once __DIR__ . '/../functions/check_achievements.php';
        $neue_erfolge = checkAchievements($pdo, $user_id);

        echo json_encode([
                'success' => true,
                'message' => 'Gespeichert!',
                'new_achievements' => $neue_erfolge
        ]);

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'DB Fehler: ' . $e->getMessage()]);
    }
    exit;
}

// ---------------------------------------------------------
// GET: Quiz anzeigen
// ---------------------------------------------------------

// 1. Wir prüfen, ob eine ID oder ein Name übergeben wurde (vom Router)
$thema_id_in   = isset($_GET['thema_id']) ? (int)$_GET['thema_id'] : null;
$fach_name_in  = isset($_GET['fach_name']) ? $_GET['fach_name'] : null;
$thema_name_in = isset($_GET['thema_name']) ? $_GET['thema_name'] : null;

// Fallback für alte Links: Nur Themenname (aus dem vorherigen Schritt)
if (!$thema_name_in && isset($_GET['thema_name'])) {
    $thema_name_in = $_GET['thema_name'];
}

$is_preview = isset($_GET['preview']) && $_GET['preview'] == '1';

if (!$thema_id_in && !$thema_name_in) {
    die("Fehler: Kein Thema angegeben.");
}

$quiz_data = [];
$thema_titel = "Quiz";
$thema_fach = "Allgemein";
$fach_id = null;
$zeit_limit = null;
$thema_id = 0;

try {
    $stmt_thema = null;

    // A: Wir haben Fach-Name UND Thema-Name (Die neue URL)
    if ($fach_name_in && $thema_name_in) {
        $stmt_thema = $pdo->prepare("
            SELECT t.*, t.name as thema_name, f.name as fach_name, f.id as fach_id, t.quiz_zeit_limit
            FROM themen t 
            JOIN faecher f ON t.fach_id = f.id 
            WHERE t.name = ? AND f.name = ?
        ");
        $stmt_thema->execute([$thema_name_in, $fach_name_in]);

        // B: Wir haben nur den Themen-Namen (Fallback)
    } elseif ($thema_name_in) {
        $stmt_thema = $pdo->prepare("
            SELECT t.*, t.name as thema_name, f.name as fach_name, f.id as fach_id, t.quiz_zeit_limit
            FROM themen t 
            JOIN faecher f ON t.fach_id = f.id 
            WHERE t.name = ?
        ");
        $stmt_thema->execute([$thema_name_in]);

        // C: Wir haben die ID (Admin-Bereich / Alte Links)
    } elseif ($thema_id_in) {
        $stmt_thema = $pdo->prepare("
            SELECT t.*, t.name as thema_name, f.name as fach_name, f.id as fach_id, t.quiz_zeit_limit
            FROM themen t 
            JOIN faecher f ON t.fach_id = f.id 
            WHERE t.id = ?
        ");
        $stmt_thema->execute([$thema_id_in]);
    }

    $thema = $stmt_thema->fetch();

    if ($thema) {
        // Daten für die Anzeige setzen
        $thema_id = (int)$thema['id']; // WICHTIG: Die echte ID für JS und DB-Speicherung
        $thema_titel = $thema['thema_name'];
        $thema_fach = $thema['fach_name']; // Das brauchen wir für den Link!
        $fach_id = $thema['fach_id'];
        $zeit_limit = $thema['quiz_zeit_limit'];
    } else {
        die("Thema nicht gefunden.");
    }

    // 3. Fragen laden
    $stmt_quiz = $pdo->prepare("SELECT id, frage_text, antwort_text, frage_typ, punkte, optionen FROM quiz_fragen WHERE themen_id = ?");
    $stmt_quiz->execute([$thema_id]);
    $fragen = $stmt_quiz->fetchAll();

    foreach ($fragen as $frage) {
        $quiz_data[] = [
                "id" => $frage['id'],
                "question" => $frage['frage_text'],
                "answers" => $frage['antwort_text'],
                "type" => $frage['frage_typ'] ?? 'text',
                "points" => (int)($frage['punkte'] ?? 1),
                "options" => $frage['optionen'] ?? ''
        ];
    }

} catch (\PDOException $e) {
    die("Datenbank-Fehler: " . $e->getMessage());
}

$quiz_data_json = json_encode($quiz_data);
$total_points = array_sum(array_column($quiz_data, 'points'));
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz: <?php echo htmlspecialchars($thema_titel); ?></title>

    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>

    <link rel="stylesheet" href="/src/styles/quiz_player.css">
</head>
<body>

<?php include __DIR__ . '/../components/header.php'; ?>

<main>
    <div class="quiz-container" id="quiz-container">
        <a href="/faecher/<?php echo urlencode($thema_fach); ?>" class="back">← Zurück zur Übersicht</a>

        <h1>Quiz: <?php echo htmlspecialchars($thema_titel); ?></h1>

        <div class="quiz-info-bar">
            <?php if ($zeit_limit): ?>
                <div class="timer-display" id="timer-display">
                    <span class="timer-icon">⏱️</span>
                    <span id="timer-text"><?= $zeit_limit ?>:00</span>
                </div>
            <?php endif; ?>
            <div class="score-display">
                <span class="score-icon">⭐</span>
                <span id="current-score">0</span> / <span id="total-score"><?= $total_points ?></span> Punkte
            </div>
        </div>

        <div id="quiz-content"></div>

        <div id="quiz-footer" class="quiz-footer" style="display: none;">
            <button id="finish-quiz-btn" class="finish-btn">🏁 Quiz beenden & Ergebnis prüfen</button>
        </div>

        <div id="result-container" class="result-container" style="display: none;">
            <h2>Dein Ergebnis</h2>
            <p id="score-text"></p>
            <a href="/faecher/<?php echo urlencode($thema_fach); ?>" class="quiz-btn">Zurück zu den Aufgaben</a>
        </div>
    </div>

    <div id="achievement-modal" class="achievement-modal" style="display: none;">
        <div class="achievement-content">
            <div style="font-size: 3rem;">🏆</div>
            <h2>Glückwunsch!</h2>
            <p>Du hast neue Erfolge freigeschaltet:</p>
            <ul id="achievement-list"></ul>
            <button onclick="document.getElementById('achievement-modal').style.display='none'" class="quiz-btn">Klasse!</button>
        </div>
    </div>

    <div id="timeout-modal" class="achievement-modal" style="display: none;">
        <div class="achievement-content" style="border-color: #dc3545;">
            <div style="font-size: 3rem;">⏰</div>
            <h2>Zeit abgelaufen!</h2>
            <p>Das Quiz wird jetzt automatisch ausgewertet.</p>
            <button onclick="document.getElementById('timeout-modal').style.display='none'; showFinalResults();" class="quiz-btn">Ergebnis anzeigen</button>
        </div>
    </div>

</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
    window.quizData = <?php echo $quiz_data_json; ?>;
    window.themaId = <?php echo $thema_id; ?>;
    window.zeitLimit = <?php echo $zeit_limit ? $zeit_limit : 'null'; ?>;
    window.totalPoints = <?php echo $total_points; ?>;
    window.isPreview = <?php echo $is_preview ? 'true' : 'false'; ?>;
</script>

<script src="/src/script/quiz_player.js"></script>

</body>
</html>