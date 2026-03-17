<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Startseite</title>
    <link rel="stylesheet" href="/src/styles/startseite.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>

    <script>
        /**
         * Sendet einen AJAX-Request zum Speichern des Fachbesuchs und navigiert dann weiter.
         */
        function trackAndNavigate(fachId, targetUrl) {
            // Falls kein User eingeloggt ist oder Tracking egal ist, sofort weiterleiten:
            // (Das passiert automatisch im 'finally', falls fetch fehlschlägt)

            const formData = new FormData();
            formData.append('fach_id', fachId);

            // Wir nutzen '/track_besuch.php' (Slash am Anfang wichtig!)
            fetch('/track_besuch.php', {
                method: 'POST',
                body: formData
            })
                .catch(error => {
                    console.error('Tracking-Fehler:', error);
                })
                .finally(() => {
                    // Egal ob Tracking ging oder nicht, wir leiten weiter!
                    window.location.href = targetUrl;
                });
            return false;
        }
    </script>
</head>
<body class="home">
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../database/db_connect.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['vorname'] ?? 'Nutzer';

// Rolle prüfen
$is_teacher = false;
if (isset($_SESSION["role"]) && ($_SESSION["role"] === 1 || $_SESSION["role"] === 2)) {
    $is_teacher = true;
}

// 1. Favorisierte Fächer laden
$favorisierte_faecher = [];
if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare("
            SELECT f.* FROM faecher f
            INNER JOIN favorisierte_faecher ff ON f.id = ff.fach_id
            WHERE ff.user_id = ?
            ORDER BY f.name
        ");
        $stmt->execute([$user_id]);
        $favorisierte_faecher = $stmt->fetchAll();
    } catch (\PDOException $e) {
    }
}

$erstellte_faecher = [];
if ($is_teacher) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM faecher 
            WHERE angelegt_von = ? 
            ORDER BY name ASC
        ");
        $stmt->execute([$user_id]);
        $erstellte_faecher = $stmt->fetchAll();
    } catch (\PDOException $e) {
    }
}

include __DIR__ . '/../components/header.php';
?>

<div class="container-flex">
    <div class="text-center">
        <h1 class="H1">Lernen leicht gemacht</h1>
        <p class="P">Schließe Lernlücken mit unseren strukturierten Übungen</p>

        <div class="button-group" style="margin-top: 20px;">
            <a href="/faecher">
                <button class="mein-button">Übungsblätter anzeigen</button>
            </a>

            <?php if ($is_logged_in): ?>
                <a href="/dashboard" class="mein-button-sec">
                    <i class="fa-solid fa-user"></i> Zum Dashboard
                </a>

            <?php else: ?>
                <a href="/login" class="mein-button-sec">
                    <i class="fa-solid fa-right-to-bracket"></i> Jetzt Anmelden
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<main>

    <section class="features-section">
        <div class="features-container">
            <div class="feature-box">
                <i class="fa-solid fa-graduation-cap feature-icon"></i>
                <div class="feature-title">Effektiv Lernen</div>
                <div class="feature-text">Strukturierte Aufgaben helfen dir, den Schulstoff besser zu verstehen.</div>
            </div>
            <div class="feature-box">
                <i class="fa-solid fa-mobile-screen feature-icon"></i>
                <div class="feature-title">Überall Verfügbar</div>
                <div class="feature-text">Lerne wann und wo du willst - optimiert für Desktop und Mobile.</div>
            </div>
            <div class="feature-box">
                <i class="fa-solid fa-chart-line feature-icon"></i>
                <div class="feature-title">Fortschritt</div>
                <div class="feature-text">Behalte deine Erfolge im Blick und verbessere dich stetig.</div>
            </div>
        </div>
    </section>

    <?php if ($is_teacher && !empty($erstellte_faecher)): ?>
        <section>
            <div class="text-center">
                <h2 style="margin-top: 2rem;">Meine Fächer</h2>
                <p>Verwalte deine Unterrichtsinhalte</p>
                <div class="div-grid news-scroll">
                    <div class="news-grid">
                        <?php foreach ($erstellte_faecher as $fach): ?>
                            <?php
                            $target_link = '/faecher/' . urlencode($fach['name']);

                            $is_favorited = false;
                            include __DIR__ . '/../components/faecherkarten.php';
                            ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($favorisierte_faecher)): ?>
        <section>
            <div class="text-center">
                <h2 style="margin-top: 2rem;">Deine Favoriten</h2>
                <br>
                <div class="div-grid news-scroll">
                    <div class="news-grid">
                        <?php foreach ($favorisierte_faecher as $fach): ?>
                            <?php
                            $target_link = '/faecher/' . urlencode($fach['name']);
                            $is_favorited = true;
                            include __DIR__ . '/../components/faecherkarten.php';
                            ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>
<?php include __DIR__ . '/../components/footer.php'; ?>

</body>
</html>