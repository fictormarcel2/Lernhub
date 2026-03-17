<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


require __DIR__ . "/../database/db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 2) {
    // ÄNDERUNG: Schöner Redirect
    header("Location: /login");
    exit;
}

$lehrer_id = $_SESSION['user_id'];

// Daten für die letzten 3 hochgeladenen Aufgaben
$stmt = $pdo->prepare("
    SELECT t.*, f.name AS fach_name
    FROM themen t
    JOIN faecher f ON t.fach_id = f.id
    WHERE t.angelegt_von = :lehrer_id
    ORDER BY t.bearbeitungsdatum DESC
    LIMIT 3
");
$stmt->bindParam(':lehrer_id', $lehrer_id, PDO::PARAM_INT);
$stmt->execute();
$neue_aufgaben = $stmt->fetchAll();

// Anzahl der Schüler
$anzahl_schuler  = $pdo->query("SELECT COUNT(*) AS schueler_anzahl FROM user WHERE role = 3");
$anzahl = $anzahl_schuler->fetchColumn();

// Anzahl der Materialien des Lehrers
$stmt_materialen = $pdo->prepare("SELECT COUNT(*) FROM themen WHERE angelegt_von = :lehrer_id");
$stmt_materialen->bindParam(':lehrer_id', $lehrer_id, PDO::PARAM_INT);
$stmt_materialen->execute();
$anzahl_materialen = $stmt_materialen->fetchColumn();

// Fach-Statistiken
$stmt_faecher = $pdo->prepare("
    SELECT 
        f.id,
        f.name,
        COUNT(DISTINCT t.id) AS materialien,   
        COUNT(DISTINCT fb.user_id) AS aktive_nutzer, 
        SUM(CASE WHEN tg.themen_id IS NOT NULL THEN 1 ELSE 0 END) AS erledigte_themen_gesamt,
        COUNT(t.id) AS themen_gesamt_fach
    FROM faecher f
    LEFT JOIN themen t ON t.fach_id = f.id
    LEFT JOIN fach_besuche fb ON fb.fach_id = f.id 
    LEFT JOIN themen_geloest tg ON tg.themen_id = t.id
    WHERE f.angelegt_von = :lehrer_id
    GROUP BY f.id, f.name
    ORDER BY f.id
");
$stmt_faecher->bindParam(':lehrer_id', $lehrer_id, PDO::PARAM_INT);
$stmt_faecher->execute();
$faecher = $stmt_faecher->fetchAll();

// Gesamtzahl der Themen
$stmt_themen_gesamt = $pdo->prepare("
    SELECT COUNT(id) AS themen_gesamt
    FROM themen 
    WHERE angelegt_von = :lehrer_id
");
$stmt_themen_gesamt->bindParam(':lehrer_id', $lehrer_id, PDO::PARAM_INT);
$stmt_themen_gesamt->execute();
$themen_gesamt = (int)$stmt_themen_gesamt->fetchColumn();

// Gesamtzahl der erledigten Themen
$stmt_fortschritt = $pdo->prepare("
    SELECT
        COUNT(tg.themen_id) AS erledigt_gesamt
    FROM themen_geloest tg
    JOIN themen t ON tg.themen_id = t.id
    WHERE t.angelegt_von = :lehrer_id
");
$stmt_fortschritt->bindParam(':lehrer_id', $lehrer_id, PDO::PARAM_INT);
$stmt_fortschritt->execute();
$fortschritt_daten = $stmt_fortschritt->fetch();

$erledigt_gesamt = (int)$fortschritt_daten['erledigt_gesamt'];

$durchschnitt_fortschritt = 0;
if ($themen_gesamt > 0) {
    $durchschnitt_fortschritt = round(($erledigt_gesamt / $themen_gesamt) * 100, 1);
}

$stmt_all_topics = $pdo->prepare("
    SELECT id, name, fach_id 
    FROM themen 
    WHERE angelegt_von = :lehrer_id 
    ORDER BY name ASC
");
$stmt_all_topics->execute([':lehrer_id' => $lehrer_id]);
$alle_themen_raw = $stmt_all_topics->fetchAll(PDO::FETCH_ASSOC);

// Wir wandeln das PHP-Array in JSON um, damit JavaScript es lesen kann
$json_themen = json_encode($alle_themen_raw);

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lehrer-Dashboard</title>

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
                        <h2>Gesamt Schüler</h2>
                        <?php echo "<h2>". $anzahl ."</h2>";?>
                    </div>
                    <div class="big-card">
                        <h1>Materialen</h1>
                        <?php echo "<h2>" .$anzahl_materialen ."</h2>";?>
                    </div>
                </div>
                <div class="big-card">
                    <h3>📊 Fach-Statistiken</h3>
                    <p>Nutzung und Fortschritt nach Fächern</p>

                    <?php if (empty($faecher)): ?>
                        <p>Sie haben noch keine Fächer angelegt.</p>
                    <?php else: ?>

                        <div class="fach-tabs">
                            <?php foreach ($faecher as $index => $fach): ?>
                                <div
                                        class="fach-tab <?= $index === 0 ? 'active' : '' ?>"
                                        onclick="showFach(<?= htmlspecialchars($fach['id']) ?>, this)"
                                >
                                    <?= htmlspecialchars($fach["name"]) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php foreach ($faecher as $index => $fach): ?>
                            <?php
                            $fach_fortschritt = 0;
                            if ((int)$fach['themen_gesamt_fach'] > 0) {
                                $fach_fortschritt = round(((int)$fach['erledigte_themen_gesamt'] / (int)$fach['themen_gesamt_fach']) * 100, 1);
                            }
                            ?>
                            <div
                                    class="fach-content"
                                    id="fach-<?= htmlspecialchars($fach['id']) ?>"
                                    style="<?= $index !== 0 ? 'display:none;' : '' ?>"
                            >
                                <div class="fach-grid">
                                    <div class="fach-box">
                                        <h4>Materialien</h4>
                                        <h2><?= htmlspecialchars($fach["materialien"]) ?></h2>
                                    </div>

                                    <div class="fach-box">
                                        <h4>Aktive Schüler (Besuche)</h4>
                                        <h2><?= htmlspecialchars($fach["aktive_nutzer"]) ?></h2>
                                    </div>

                                    <div class="fach-box">
                                        <h4>Erledigt (Aktion/Thema)</h4>
                                        <h2><?= htmlspecialchars($fach_fortschritt) ?>%</h2>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <script>
                    function showFach(id, element) {

                        document.querySelectorAll(".fach-content").forEach(box => box.style.display = "none");

                        document.getElementById("fach-" + id).style.display = "block";

                        document.querySelectorAll(".fach-tab").forEach(tab => tab.classList.remove("active"));
                        element.classList.add("active");
                    }
                </script>


                <div class="big-card">
                    <h3>🕦 Aktuelle Materialien</h3>
                    <h4>Zuletzt hochgeladene Inhalte</h4>

                    <?php if (empty($neue_aufgaben)): ?>
                        <p>Sie haben noch keine Materialien hochgeladen.</p>
                    <?php else: ?>
                        <?php foreach ($neue_aufgaben as $aufgabe): ?>
                            <div class="aufgabe-box">
                                <strong><?= htmlspecialchars($aufgabe["name"]) ?></strong><br>
                                Fach: <?= htmlspecialchars($aufgabe["fach_name"]) ?><br>
                                <?= nl2br(htmlspecialchars($aufgabe["beschreibung"])) ?><br><br>

                                <?php if (!empty($aufgabe["datei_pfad"])): ?>
                                    <a href="<?= htmlspecialchars('/' . ltrim($aufgabe["datei_pfad"], '/')) ?>" target="_blank">📄 PDF öffnen</a><br>
                                <?php endif; ?>

                                <small>📅 Hochgeladen am: <?= htmlspecialchars($aufgabe["bearbeitungsdatum"]) ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="column-right">
                <div class="horizontal">
                    <div class="big-card">
                        <h2>Durchschn. Fortschritt</h2>
                        <?php echo "<h2>". htmlspecialchars($durchschnitt_fortschritt) ."%</h2>";?>
                    </div>
                </div>
                <div class="card">
                    <h3>⚡ Aktionen</h3>

                    <button onclick="openFachModal('material')" class="mini-btn4" style="color: white">Lernmaterial verwalten</button>

                    <button onclick="openFachModal('quiz')" class="mini-btn4" style="color: white">Quizzes verwalten</button>

                    <a href="/erfolg_erstellen" class="mini-btn4" style="color: white">Erfolge verwalten</a>

                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 1): ?>
                        <a href="/admin" class="mini-btn4" style="color: white; margin-top: 5px;">Konten verwalten</a>
                    <?php endif; ?>
                </div>
                <a href="/logout">Logout</a>
            </div>
        </div>
    </section>
</main>

<div id="fach-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <h3 id="modal-title">Auswahl</h3>
        <p id="modal-desc">Bitte wähle ein Fach aus.</p>

        <form id="fach-selection-form" onsubmit="return proceedToEdit(event)">

            <div class="form-group">
                <label for="selected-fach-id" style="display:block; text-align:left; font-weight:bold; margin-bottom:5px;">Fach:</label>
                <select id="selected-fach-id" class="modal-select" required onchange="handleFachChange()">
                    <option value="" disabled selected>-- Bitte wählen --</option>

                    <option id="opt-new-fach" value="NEW_SUBJECT" style="font-weight: bold; color: #007bff;">
                        + Neues Fach erstellen
                    </option>

                    <option disabled>──────────────────</option>

                    <?php foreach ($faecher as $f): ?>
                        <option value="<?= htmlspecialchars($f['id']) ?>">
                            <?= htmlspecialchars($f['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" id="topic-select-container" style="display: none;">
                <label for="selected-thema-id" style="display:block; text-align:left; font-weight:bold; margin-bottom:5px;">Aufgabe/Thema:</label>
                <select id="selected-thema-id" class="modal-select">
                    <option value="" disabled selected>-- Erst Fach wählen --</option>
                </select>
                <p id="no-topics-msg" style="color: red; display: none; font-size: 0.9rem;">
                    In diesem Fach gibt es noch keine Aufgaben. Bitte erstelle erst Material.
                </p>
            </div>

            <div class="modal-actions">
                <button type="button" onclick="closeFachModal()" class="mini-btn3" style="background:#ccc; color:#333;">Abbrechen</button>
                <button type="submit" class="mini-btn4" style="color:white;">Weiter</button>
            </div>
        </form>
    </div>
</div>

<script>
    // 1. Alle Themen aus PHP in eine JS-Konstante laden
    const allTopics = <?php echo $json_themen; ?>;
    let currentActionType = ''; // 'material' oder 'quiz'

    function openFachModal(type) {
        currentActionType = type;
        const modal = document.getElementById('fach-modal');
        const title = document.getElementById('modal-title');
        const desc = document.getElementById('modal-desc');
        const topicContainer = document.getElementById('topic-select-container');
        const newFachOption = document.getElementById('opt-new-fach');
        const fachSelect = document.getElementById('selected-fach-id');

        // Reset Selection
        fachSelect.value = "";
        document.getElementById('selected-thema-id').innerHTML = '<option value="" disabled selected>-- Erst Fach wählen --</option>';
        topicContainer.style.display = 'none';

        if (type === 'material') {
            title.innerText = 'Neues Material erstellen';
            desc.innerText = 'In welchem Fach möchtest du eine neue Aufgabe anlegen?';
            newFachOption.style.display = 'block'; // "Neues Fach" erlaubt
        } else {
            title.innerText = 'Neues Quiz erstellen';
            desc.innerText = 'Für welche Aufgabe möchtest du ein Quiz anlegen?';
            newFachOption.style.display = 'none'; // Ein Quiz braucht zwingend ein existierendes Fach
        }

        modal.style.display = 'flex';
    }

    function closeFachModal() {
        document.getElementById('fach-modal').style.display = 'none';
    }

    // Wird aufgerufen, sobald ein Fach ausgewählt wird
    function handleFachChange() {
        const fachId = document.getElementById('selected-fach-id').value;
        const topicContainer = document.getElementById('topic-select-container');
        const topicSelect = document.getElementById('selected-thema-id');
        const noTopicsMsg = document.getElementById('no-topics-msg');

        // Wenn wir Material erstellen oder "Neues Fach" gewählt wurde -> Keine Themenauswahl nötig
        if (currentActionType === 'material' || fachId === 'NEW_SUBJECT') {
            topicContainer.style.display = 'none';
            topicSelect.removeAttribute('required');
            return;
        }

        // --- NUR FÜR QUIZ: THEMEN LADEN ---
        topicContainer.style.display = 'block';
        topicSelect.innerHTML = '<option value="" disabled selected>-- Aufgabe wählen --</option>';
        noTopicsMsg.style.display = 'none';

        // Filtern: Hole nur Themen, die zu diesem Fach gehören
        const filteredTopics = allTopics.filter(t => t.fach_id == fachId);

        if (filteredTopics.length > 0) {
            filteredTopics.forEach(topic => {
                const opt = document.createElement('option');
                opt.value = topic.id;
                opt.innerText = topic.name;
                topicSelect.appendChild(opt);
            });
            topicSelect.setAttribute('required', 'required'); // Auswahl Pflicht machen
        } else {
            noTopicsMsg.style.display = 'block';
            topicSelect.removeAttribute('required');
        }
    }

    function proceedToEdit(event) {
        event.preventDefault();

        const fachId = document.getElementById('selected-fach-id').value;
        const themaId = document.getElementById('selected-thema-id').value;

        // FALL 1: Neues Fach
        if (fachId === 'NEW_SUBJECT') {
            window.location.href = '/fach_bearbeiten';
            return false;
        }

        // FALL 2: Neues Material (Aufgabe)
        if (currentActionType === 'material') {
            window.location.href = '/aufgaben_bearbeiten?fach_id=' + fachId;
        }
        // FALL 3: Neues Quiz
        else if (currentActionType === 'quiz') {
            if (!themaId) {
                alert("Bitte wähle eine Aufgabe aus, für die das Quiz erstellt werden soll.");
                return false;
            }
            window.location.href = '/thema/bearbeiten/' + themaId;
        }

        closeFachModal();
        return false;
    }

    window.onclick = function(event) {
        const modal = document.getElementById('fach-modal');
        if (event.target == modal) closeFachModal();
    }
</script>

<?php include __DIR__ . '/../components/small_footer.php'; ?>

</body>
</html>