<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . "/../database/db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
    // ÄNDERUNG 1: Redirect auf schöne URL
    header("Location: /login");
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. Fortschritt
$stmt_total = $pdo->query("SELECT COUNT(*) FROM themen");
$total_themen = (int)$stmt_total->fetchColumn();

$stmt_done = $pdo->prepare("SELECT COUNT(*) FROM themen_geloest WHERE user_id = :uid");
$stmt_done->execute([':uid' => $user_id]);
$erledigt_anzahl = (int)$stmt_done->fetchColumn();

$fortschritt_prozent = 0;
if ($total_themen > 0) {
    $fortschritt_prozent = round(($erledigt_anzahl / $total_themen) * 100, 1);
}

// 2. Favoriten
$stmt_favs = $pdo->prepare("
    SELECT f.* FROM faecher f
    JOIN favorisierte_faecher ff ON f.id = ff.fach_id
    WHERE ff.user_id = :uid
");
$stmt_favs->execute([':uid' => $user_id]);
$favoriten = $stmt_favs->fetchAll();

// 3. Neueste Aufgaben
$stmt_recent = $pdo->prepare("
    SELECT t.*, f.name AS fach_name 
    FROM themen t
    JOIN faecher f ON t.fach_id = f.id
    ORDER BY t.bearbeitungsdatum DESC
    LIMIT 3
");
$stmt_recent->execute();
$neue_aufgaben = $stmt_recent->fetchAll();


//erfolge
$stmt = $pdo->prepare("
    SELECT e.* FROM user_erfolge ue
    JOIN erfolge e ON ue.erfolg_id = e.id
    WHERE ue.user_id = :uid
    ORDER BY ue.erhalten_am DESC
");
$stmt->execute([':uid' => $_SESSION['user_id']]);
$meine_erfolge = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schüler-Dashboard</title>

    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>

    <link rel="stylesheet" href="/src/styles/dashboard.css">
    <link rel="stylesheet" href="/src/styles/aufgaben.css">
</head>
<body>

<?php include __DIR__ . '/../components/header.php'; ?>

<main>

    <section>
        <?php if (isset($_SESSION['vorname'], $_SESSION['name'])): ?>

            <h2 style="color: #253c63">
                Angemeldet als <?= htmlspecialchars($_SESSION['vorname'] . ' ' . $_SESSION['name']) ?> ⭐
            </h2>
        <?php endif; ?>
        <div class="dashboard-grid-wrapper">

            <div class="column-left">

                <div class="horizontal">
                    <div class="big-card">
                        <h2>Erledigt</h2>
                        <h2><?= $erledigt_anzahl ?> <span style="font-size: 0.6em; color: #888;">/ <?= $total_themen ?></span></h2>
                    </div>
                    <div class="big-card">
                        <h2>Gesamt Fortschritt</h2>
                        <h2><?= $fortschritt_prozent ?>%</h2>
                    </div>
                </div>

                <div class="big-card">
                    <h3>📚 Neueste Aufgaben</h3>
                    <h4>Frisch hochgeladene Inhalte</h4>

                    <?php if (empty($neue_aufgaben)): ?>
                        <p>Zurzeit gibt es keine neuen Aufgaben.</p>
                    <?php else: ?>
                        <?php foreach ($neue_aufgaben as $aufgabe): ?>
                            <?php
                            // PDF Link sicherstellen
                            $pdf_link = !empty($aufgabe["datei_pfad"]) ? '/' . ltrim($aufgabe["datei_pfad"], '/') : '';

                            // ÄNDERUNG 3: Link zur Aufgabe generieren (/faecher/Fach/Thema)
                            $aufgaben_link = '/faecher/' . urlencode($aufgabe['fach_name']) . '/' . urlencode($aufgabe['name']);
                            ?>
                            <div class="aufgabe-box">
                                <div class="task-meta">
                                    <a href="<?= $aufgaben_link ?>" style="text-decoration: none; color: inherit;">
                                        <strong><?= htmlspecialchars($aufgabe["name"]) ?></strong>
                                    </a>
                                    <small><?= htmlspecialchars($aufgabe["fach_name"]) ?></small>
                                </div>
                                <p>
                                    <?= nl2br(htmlspecialchars($aufgabe["beschreibung"])) ?>
                                </p>

                                <?php if ($pdf_link): ?>
                                    <a href="<?= htmlspecialchars($pdf_link) ?>" target="_blank">
                                        📄 Material öffnen
                                    </a>
                                <?php endif; ?>

                                <div style="margin-top: 5px;">
                                    <a href="<?= $aufgaben_link ?>" class="mini-btn4">Zum Thema</a>
                                </div>

                                <div class="task-date">
                                    📅 <?= date("d.m.Y", strtotime($aufgabe["bearbeitungsdatum"])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="column-right">

                <div class="card">
                    <div class="sidebar-actions">
                        <h3>⭐ Favoriten </h3>

                        <?php if (empty($favoriten)): ?>
                            <p>Noch keine Favoriten markiert.</p>
                        <?php else: ?>
                            <?php foreach ($favoriten as $fach): ?>
                                <a href="/faecher/<?= urlencode($fach['name']) ?>" class="mini-btn4 sidebar-btn">
                                    <?= htmlspecialchars($fach['name']) ?>
                                </a>
                            <?php endforeach; ?>
                            <hr>
                        <?php endif; ?>

                        <a href="/faecher" class="mini-btn4 sidebar-btn">Alle Fächer</a>
                    </div>
                </div>

                <div class="card">
                    <h3>🏆 Meine Erfolge</h3>

                    <?php if(empty($meine_erfolge)): ?>
                        <p style="color: #888;">Noch keine Erfolge. Löse Aufgaben, um welche zu erhalten!</p>
                    <?php else: ?>
                        <div class="erfolge-grid">
                            <?php foreach($meine_erfolge as $erfolg): ?>
                                <div class="erfolg-badge" title="<?= htmlspecialchars($erfolg['beschreibung']) ?>">
                                    <div class="icon"><?= $erfolg['icon'] ?></div>
                                    <div class="titel"><?= htmlspecialchars($erfolg['titel']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <a href="/logout">Logout</a>
            </div>

        </div>
    </section>
</main>

<?php include __DIR__ . '/../components/small_footer.php'; ?>

</body>
</html>