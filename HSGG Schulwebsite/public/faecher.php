<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../database/db_connect.php';

// Falls du functions.php nutzt, ist es gut, es hier oder in config.php zu haben
// include_once __DIR__ . '/../includes/functions.php';

$lehrer_id = $_SESSION['user_id'] ?? null;

try {
    $stmt = $pdo->prepare("SELECT * FROM faecher");
    $stmt->execute();
    $faecher = $stmt->fetchAll();

    $favoriten = [];
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT fach_id FROM favorisierte_faecher WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $favoriten = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

} catch (\PDOException $e) {
    error_log("Fehler beim Abrufen der Themen: " . $e->getMessage());
    die("Ein technischer Fehler ist aufgetreten.");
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
    <title>Fächer</title>

    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>

    <link rel="stylesheet" href="/src/styles/aufgaben.css">

    <script>
        /**
         * Sendet einen AJAX-Request zum Speichern des Fachbesuchs und navigiert dann weiter.
         */
        function trackAndNavigate(fachId, targetUrl) {

            const formData = new FormData();
            formData.append('fach_id', fachId);

            // WICHTIG: Slash vor track_besuch.php hinzugefügt
            // Damit der Browser nicht versucht, es relativ zu /fach/ zu laden
            fetch('/track_besuch.php', {
                method: 'POST',
                body: formData
            })
                .then(response => {
                })
                .catch(error => {
                    console.error('Tracking-Fehler:', error);
                })
                .finally(() => {
                    window.location.href = targetUrl;
                });
            return false;
        }
    </script>
</head>

<body>
<?php include __DIR__ . '/../components/header.php';
?>

<main>
    <section>
        <div class="text-center">
            <h2>Wähle dein Fach</h2>
            <p>
                Entdecke unsere Übungen und Erklärungen. Klicke auf ein Fach,
                um alle verfügbaren Themen zu sehen.
            </p>
            <?php
            if($is_teacher) {
                echo '<a href="/fach_bearbeiten" class="mini-btn4">+ Neues Thema hinzufügen</a>';
            }
            ?>
        </div>

        <div class="div-grid news-scroll">
            <div class="news-grid">
                <?php foreach ($faecher as $fach): ?>
                    <?php
                    $target_link = '/faecher/' . urlencode($fach['name']);

                    $is_favorited = in_array($fach['id'], $favoriten);
                    $highlight_class = '';
                    $highlight_class = (isset($highlightId) && $highlightId == $fach['id']) ? 'is-highlighted' : '';

                    // Der Link wird an JS übergeben -> JS leitet dann auf /fach/5 weiter
                    $onclick_tracking = "return trackAndNavigate(" . htmlspecialchars($fach['id']) . ", '" . $target_link . "')";

                    $progress = 0;
                    $completed = 0;
                    $total = 0;

                    if (isset($_SESSION['user_id'])) {
                        $uid = $_SESSION['user_id'];

                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM themen WHERE fach_id = ?");
                        $stmt->execute([$fach['id']]);
                        $total = (int)$stmt->fetchColumn();

                        $stmt = $pdo->prepare("
                            SELECT COUNT(*) 
                            FROM themen_geloest t
                            JOIN themen th ON t.themen_id = th.id
                            WHERE t.user_id = ? AND th.fach_id = ?
                        ");
                        $stmt->execute([$uid, $fach['id']]);
                        $completed = (int)$stmt->fetchColumn();

                        $progress = $total > 0 ? round(($completed / $total) * 100) : 0;
                    }

                    ?>
                    <?php
                    include __DIR__ . '/../components/faecherkarten.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../components/small_footer.php'; ?>
</body>
</html>