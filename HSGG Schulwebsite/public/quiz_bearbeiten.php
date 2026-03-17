<?php
/** @var PDO $pdo */
/** @var array $thema */
/** @var bool $is_teacher */
/** @var int $fach_id */
/** @var string $highlight_class */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../database/db_connect.php';

if (!isset($_SESSION["user_id"]) || !($_SESSION["role"] === 1 || $_SESSION["role"] === 2)) {
    die("Zugriff verweigert!");
}

$errors = [];
$success_message = "";

$thema_id = isset($_GET['thema_id']) ? (int)$_GET['thema_id'] : null;

if (!$thema_id) {
    die("Fehler: Keine Themen-ID angegeben.");
}

$stmt = $pdo->prepare("
    SELECT t.*, f.name as fach_name, f.id as fach_id 
    FROM themen t 
    JOIN faecher f ON t.fach_id = f.id 
    WHERE t.id = ?
");
$stmt->execute([$thema_id]);
$thema = $stmt->fetch();

if (!$thema) {
    die("Fehler: Thema nicht gefunden.");
}

$fach_id = $thema['fach_id'];

$stmt = $pdo->prepare("SELECT * FROM quiz_fragen WHERE themen_id = ? ORDER BY id ASC");
$stmt->execute([$thema_id]);
$quiz_fragen = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Save timer setting
    if ($action === 'save_timer') {
        $zeit_limit = !empty($_POST['quiz_zeit_limit']) ? (int)$_POST['quiz_zeit_limit'] : null;
        $stmt = $pdo->prepare("UPDATE themen SET quiz_zeit_limit = ? WHERE id = ?");
        $stmt->execute([$zeit_limit, $thema_id]);
        $thema['quiz_zeit_limit'] = $zeit_limit;
        $success_message = "Timer-Einstellung gespeichert!";
    }

    if ($action === 'delete' && isset($_POST['delete_id'])) {
        $delete_id = (int)$_POST['delete_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM quiz_fragen WHERE id = ? AND themen_id = ?");
            $stmt->execute([$delete_id, $thema_id]);
            $success_message = "Frage erfolgreich gelöscht.";
        } catch (PDOException $e) {
            $errors[] = "Fehler beim Löschen: " . $e->getMessage();
        }

        $stmt = $pdo->prepare("SELECT * FROM quiz_fragen WHERE themen_id = ? ORDER BY id ASC");
        $stmt->execute([$thema_id]);
        $quiz_fragen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($action === 'save_all') {
        $fragen_ids = $_POST['frage_id'] ?? [];
        $fragen_texte = $_POST['frage_text'] ?? [];
        // ACHTUNG: Antworttexte und Optionen kommen jetzt evtl. aus den Hidden Fields
        $antworten = $_POST['antwort_text'] ?? [];
        $frage_typen = $_POST['frage_typ'] ?? [];
        $punkte_array = $_POST['punkte'] ?? [];
        $optionen_array = $_POST['optionen'] ?? [];

        try {
            $pdo->beginTransaction();

            for ($i = 0; $i < count($fragen_texte); $i++) {
                $frage_text = trim($fragen_texte[$i]);
                $antwort_text = trim($antworten[$i]);
                $frage_id = isset($fragen_ids[$i]) ? (int)$fragen_ids[$i] : 0;
                $frage_typ = $frage_typen[$i] ?? 'text';
                $punkte = isset($punkte_array[$i]) ? (int)$punkte_array[$i] : 1;
                $optionen = isset($optionen_array[$i]) ? trim($optionen_array[$i]) : null;

                if (empty($frage_text) && empty($antwort_text)) {
                    continue;
                }

                // Erlauben wir leere Antworten temporär beim Speichern, falls JS sie füllt?
                // Deine Original Logik prüft auf empty. Wir lassen das so.

                if ($frage_id > 0) {
                    $stmt = $pdo->prepare("UPDATE quiz_fragen SET frage_text = ?, antwort_text = ?, frage_typ = ?, punkte = ?, optionen = ? WHERE id = ? AND themen_id = ?");
                    $stmt->execute([$frage_text, $antwort_text, $frage_typ, $punkte, $optionen, $frage_id, $thema_id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO quiz_fragen (themen_id, frage_text, antwort_text, frage_typ, punkte, optionen) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$thema_id, $frage_text, $antwort_text, $frage_typ, $punkte, $optionen]);
                }
            }

            if (empty($errors)) {
                $pdo->commit();
                $success_message = "Alle Änderungen wurden gespeichert!";

                $stmt = $pdo->prepare("SELECT * FROM quiz_fragen WHERE themen_id = ? ORDER BY id ASC");
                $stmt->execute([$thema_id]);
                $quiz_fragen = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $pdo->rollBack();
            }

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Datenbankfehler: " . $e->getMessage();
        }
    }
}

$total_punkte = 0;
foreach ($quiz_fragen as $frage) {
    $total_punkte += $frage['punkte'] ?? 1;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz bearbeiten: <?= htmlspecialchars($thema['name']) ?></title>
    <link rel="stylesheet" href="/src/styles/global.css">
    <link rel="stylesheet" href="/src/styles/variable.css">
    <link rel="stylesheet" href="/src/styles/thema_bearbeiten.css">
    <link rel="stylesheet" href="/src/styles/quiz_bearbeiten.css">
</head>
<body>

<div class="form-container" style="max-width: 900px;">
    <a href="/faecher/<?= $fach_id ?>" class="back">← Zurück zur Übersicht</a>

    <h1>Quiz bearbeiten</h1>
    <p class="page-subtitle">
        Thema: <strong><?= htmlspecialchars($thema['name']) ?></strong>
        (<?= htmlspecialchars($thema['fach_name']) ?>)
    </p>

    <?php if (!empty($success_message)): ?>
        <div class="success-box"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="error-box">
            <?php foreach ($errors as $err): ?>
                <p style="margin: 0.3rem 0;"><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="stats-bar">
        <div class="stat-item">
            <span class="stat-label">Anzahl Fragen:</span>
            <span class="stat-value" id="question-count"><?= count($quiz_fragen) ?></span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Gesamtpunkte:</span>
            <span class="stat-value" id="total-points"><?= $total_punkte ?></span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Zeitlimit:</span>
            <span class="stat-value"><?= $thema['quiz_zeit_limit'] ? $thema['quiz_zeit_limit'] . ' Min.' : 'Keins' ?></span>
        </div>
    </div>

    <form method="POST" class="timer-form">
        <input type="hidden" name="action" value="save_timer">
        <fieldset>
            <legend>⏱️ Timer-Einstellungen</legend>
            <div class="form-group" style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <label style="margin: 0;">Zeitlimit (Minuten):</label>
                <input type="number" name="quiz_zeit_limit" value="<?= $thema['quiz_zeit_limit'] ?? '' ?>" min="1" max="180" placeholder="z.B. 10" style="width: 100px;">
                <button type="submit" class="save-button" >Speichern</button>
                <span class="hint-text" style="margin: 0;">Leer lassen = kein Zeitlimit</span>
            </div>
        </fieldset>
    </form>

    <form method="POST" id="quiz-form">
        <input type="hidden" name="action" value="save_all">

        <fieldset>
            <legend>Quiz-Fragen</legend>

            <div style="margin-bottom: 20px; text-align: right;">
                <button type="button" class="mini-btn4" onclick="solveAllWithAI_Neu()">
                    ✨ Alle leeren Antworten mit KI füllen
                </button>
            </div>

            <div class="quiz-list" id="quiz-list">
                <?php foreach ($quiz_fragen as $index => $frage): ?>
                    <div class="quiz-item" data-index="<?= $index ?>">
                        <div class="quiz-item-header">
                            <span class="quiz-item-number">Frage <?= $index + 1 ?></span>
                            <div class="quiz-item-actions">
                                <button type="button" class="mini-btn3" onclick="solveSingleWithAI_Neu(this)" title="KI-Lösung vorschlagen">✨ KI</button>
                                <span class="punkte-badge"><?= $frage['punkte'] ?? 1 ?> Pkt.</span>
                                <button type="button" class="delete-btn" onclick="deleteQuestion(<?= $frage['id'] ?>, this)">Löschen</button>
                            </div>
                        </div>

                        <input type="hidden" name="frage_id[]" value="<?= $frage['id'] ?>">

                        <div class="form-row">
                            <div class="form-group" style="flex: 1;">
                                <label>Fragetyp:</label>
                                <select name="frage_typ[]" class="frage-typ-select" onchange="updateInterface(this)">
                                    <option value="text" <?= ($frage['frage_typ'] ?? 'text') === 'text' ? 'selected' : '' ?>>Texteingabe</option>
                                    <option value="multiple_choice" <?= ($frage['frage_typ'] ?? '') === 'multiple_choice' ? 'selected' : '' ?>>Multiple Choice</option>
                                    <option value="true_false" <?= ($frage['frage_typ'] ?? '') === 'true_false' ? 'selected' : '' ?>>Wahr/Falsch</option>
                                </select>
                            </div>
                            <div class="form-group" style="width: 120px;">
                                <label>Punkte:</label>
                                <input type="number" name="punkte[]" value="<?= $frage['punkte'] ?? 1 ?>" min="1" max="10">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Fragetext:</label>
                            <textarea name="frage_text[]" required><?= htmlspecialchars($frage['frage_text']) ?></textarea>
                        </div>

                        <input type="hidden" class="real-optionen-input" name="optionen[]" value="<?= htmlspecialchars($frage['optionen'] ?? '') ?>">
                        <input type="hidden" class="real-antwort-input" name="antwort_text[]" value="<?= htmlspecialchars($frage['antwort_text'] ?? '') ?>">

                        <div class="form-group mc-editor-container" style="display:none;">
                            <label>Antwortmöglichkeiten:</label>
                            <p class="hint-text" style="margin-bottom:10px;">Setze den Haken ☑️ bei den richtigen Antworten.</p>

                            <div class="mc-options-list">
                            </div>
                            <button type="button" class="add-opt-btn" onclick="addMCOption(this)">+ Option hinzufügen</button>
                        </div>

                        <div class="form-group text-answer-container">
                            <label class="answer-label">Richtige Antwort:</label>
                            <input type="text" class="dummy-text-answer"
                                   value="<?= htmlspecialchars($frage['antwort_text']) ?>"
                                   oninput="syncTextAnswer(this)"
                                   placeholder="Antwort eingeben">
                            <p class="hint-text answer-hint">Mehrere Antworten mit # trennen</p>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="add-question-btn" onclick="addNewQuestion()">
                + Neue Frage hinzufügen
            </button>
        </fieldset>

        <div class="form-actions">
            <a href="/faecher/<?= $fach_id ?>" class="cancel-link">Abbrechen</a>
            <button type="submit" class="save-button">Alle Änderungen speichern</button>
        </div>
    </form>
</div>

<form id="delete-form" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="delete_id" id="delete-id">
</form>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Initiale Ansicht für alle Fragen setzen
        document.querySelectorAll('.quiz-item').forEach(item => {
            const select = item.querySelector('.frage-typ-select');
            updateInterface(select, true); // true = initial load
        });
        updateQuestionCount();
    });

    // --- 1. UI LOGIK: Interface umschalten (Text vs MC) ---
    function updateInterface(select, isInit = false) {
        const item = select.closest('.quiz-item');
        const type = select.value;
        const mcContainer = item.querySelector('.mc-editor-container');
        const textContainer = item.querySelector('.text-answer-container');
        const dummyInput = item.querySelector('.dummy-text-answer');
        const hint = item.querySelector('.answer-hint');

        // Reset display
        mcContainer.style.display = 'none';
        textContainer.style.display = 'block';
        dummyInput.disabled = false;

        if (type === 'multiple_choice') {
            mcContainer.style.display = 'block';
            textContainer.style.display = 'none';

            // Wenn MC aktiv wird und Liste leer ist, fülle sie aus dem Hidden Field
            if (isInit || mcContainer.querySelector('.mc-options-list').children.length === 0) {
                renderMCOptions(item);
            }
        } else if (type === 'true_false') {
            hint.textContent = 'Trage "wahr" oder "falsch" ein.';
            dummyInput.placeholder = 'wahr / falsch';
        } else {
            hint.textContent = 'Mehrere richtige Antworten mit # trennen (z.B. 2,5#2.5)';
            dummyInput.placeholder = 'Lösung...';
        }
    }

    // --- 2. LOGIK: Multiple Choice Editor rendern ---
    function renderMCOptions(item) {
        const realOptionenVal = item.querySelector('.real-optionen-input').value;
        const realAntwortVal = item.querySelector('.real-antwort-input').value;
        const list = item.querySelector('.mc-options-list');
        list.innerHTML = '';

        const opts = realOptionenVal ? realOptionenVal.split('#') : [];
        const answers = realAntwortVal ? realAntwortVal.split('#') : [];

        // Mindestens 2 Felder anzeigen, wenn leer
        if (opts.length === 0) {
            addMCOptionRow(list, '', false);
            addMCOptionRow(list, '', false);
        } else {
            opts.forEach(opt => {
                const isCorrect = answers.includes(opt.trim());
                addMCOptionRow(list, opt, isCorrect);
            });
        }
    }

    // --- 3. LOGIK: Zeilen Hinzufügen/Löschen ---
    function addMCOption(btn) {
        const list = btn.previousElementSibling;
        addMCOptionRow(list, '', false);
        syncMCHiddenFields(list.closest('.quiz-item'));
    }

    function addMCOptionRow(container, text, isChecked) {
        const div = document.createElement('div');
        div.className = 'mc-editor-row';
        div.innerHTML = `
            <input type="checkbox" title="Ist diese Antwort richtig?" ${isChecked ? 'checked' : ''} onchange="syncMCHiddenFieldsFromRow(this)">
            <input type="text" placeholder="Antwortmöglichkeit" value="${text}" oninput="syncMCHiddenFieldsFromRow(this)">
            <button type="button" class="remove-opt-btn" onclick="removeMCOption(this)">✕</button>
        `;
        container.appendChild(div);
    }

    function removeMCOption(btn) {
        const row = btn.parentElement;
        const list = row.parentElement;
        const item = list.closest('.quiz-item');
        row.remove();
        syncMCHiddenFields(item);
    }

    // --- 4. LOGIK: Synchronisation zu Hidden Fields ---

    // Fall A: Text Input
    function syncTextAnswer(input) {
        input.closest('.quiz-item').querySelector('.real-antwort-input').value = input.value;
    }

    // Fall B: MC Input (Ausgelöst durch Zeile)
    function syncMCHiddenFieldsFromRow(el) {
        syncMCHiddenFields(el.closest('.quiz-item'));
    }

    // Haupt Sync Funktion für MC
    function syncMCHiddenFields(item) {
        const list = item.querySelector('.mc-options-list');
        const rows = list.querySelectorAll('.mc-editor-row');

        let allOptions = [];
        let correctOptions = [];

        rows.forEach(row => {
            const txt = row.querySelector('input[type="text"]').value.trim();
            const chk = row.querySelector('input[type="checkbox"]').checked;

            if (txt) {
                allOptions.push(txt);
                if (chk) correctOptions.push(txt);
            }
        });

        // Speichert z.B. "A#B#C" in optionen und "A#C" in antwort_text
        item.querySelector('.real-optionen-input').value = allOptions.join('#');
        item.querySelector('.real-antwort-input').value = correctOptions.join('#');
    }

    // --- 5. LOGIK: Neue Frage hinzufügen ---
    function addNewQuestion() {
        const list = document.getElementById('quiz-list');
        const count = list.querySelectorAll('.quiz-item').length + 1;

        const div = document.createElement('div');
        div.className = 'quiz-item';
        div.innerHTML = `
            <div class="quiz-item-header">
                <span class="quiz-item-number">Frage ${count} (Neu)</span>
                <div class="quiz-item-actions">
                    <button type="button" class="mini-btn3" onclick="solveSingleWithAI_Neu(this)" title="KI-Lösung vorschlagen">✨ KI</button>
                    <span class="punkte-badge">1 Pkt.</span>
                    <button type="button" class="delete-btn" onclick="removeNewQuestion(this)">Löschen</button>
                </div>
            </div>
            <input type="hidden" name="frage_id[]" value="0">

            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label>Fragetyp:</label>
                    <select name="frage_typ[]" class="frage-typ-select" onchange="updateInterface(this)">
                        <option value="text">Texteingabe</option>
                        <option value="multiple_choice">Multiple Choice</option>
                        <option value="true_false">Wahr/Falsch</option>
                    </select>
                </div>
                <div class="form-group" style="width: 120px;">
                    <label>Punkte:</label>
                    <input type="number" name="punkte[]" value="1" min="1" max="10">
                </div>
            </div>

            <div class="form-group">
                <label>Fragetext:</label>
                <textarea name="frage_text[]" required></textarea>
            </div>

            <input type="hidden" class="real-optionen-input" name="optionen[]" value="">
            <input type="hidden" class="real-antwort-input" name="antwort_text[]" value="">

            <div class="form-group mc-editor-container" style="display:none;">
                <label>Antwortmöglichkeiten:</label>
                <div class="mc-options-list"></div>
                <button type="button" class="add-opt-btn" onclick="addMCOption(this)">+ Option hinzufügen</button>
            </div>

            <div class="form-group text-answer-container">
                <label class="answer-label">Richtige Antwort:</label>
                <input type="text" class="dummy-text-answer" oninput="syncTextAnswer(this)" placeholder="Antwort eingeben">
            </div>
        `;
        list.appendChild(div);

        // Entferne Empty State falls vorhanden
        const emptyState = document.getElementById('empty-state');
        if (emptyState) emptyState.remove();

        updateInterface(div.querySelector('.frage-typ-select'), true);
        updateQuestionCount();
    }

    function removeNewQuestion(button) {
        button.closest('.quiz-item').remove();
        updateQuestionNumbers();
        updateQuestionCount();
    }

    function updateQuestionNumbers() {
        const items = document.querySelectorAll('.quiz-item');
        items.forEach((item, index) => {
            const numberSpan = item.querySelector('.quiz-item-number');
            const isNew = numberSpan.textContent.includes('(Neu)');
            numberSpan.textContent = `Frage ${index + 1}${isNew ? ' (Neu)' : ''}`;
        });
    }

    function updateQuestionCount() {
        const count = document.querySelectorAll('.quiz-item').length;
        document.getElementById('question-count').textContent = count;
    }

    function deleteQuestion(id, button) {
        if (confirm('Möchtest du diese Frage wirklich löschen?')) {
            document.getElementById('delete-id').value = id;
            document.getElementById('delete-form').submit();
        }
    }

    // --- KI FUNKTIONEN (Aktualisiert) ---
    async function solveSingleWithAI_Neu(btn) {
        const quizItem = btn.closest('.quiz-item');
        const frageTextarea = quizItem.querySelector('textarea');
        // WICHTIG: Wir schreiben in das Dummy-Feld (für User sichtbar) UND das Hidden Field
        const dummyInput = quizItem.querySelector('.dummy-text-answer');
        const hiddenInput = quizItem.querySelector('.real-antwort-input');

        const typeSelect = quizItem.querySelector('.frage-typ-select');
        const type = typeSelect ? typeSelect.value : 'text';
        const frage = frageTextarea.value.trim();

        if (!frage) {
            alert("Bitte gib erst eine Frage ein!");
            frageTextarea.focus();
            return;
        }

        const originalText = btn.innerText;
        btn.innerText = "⏳...";
        btn.disabled = true;

        try {
            const result = await fetchAISolution(frage, type);
            if (result && result.loesung) {
                // Nur bei Text/Wahr-Falsch direkt füllen
                if(type !== 'multiple_choice') {
                    dummyInput.value = result.loesung;
                    hiddenInput.value = result.loesung;
                    dummyInput.style.backgroundColor = "#e6fffa";
                    setTimeout(() => dummyInput.style.backgroundColor = "", 2000);
                } else {
                    alert("KI-Lösung für Multiple Choice erhalten: " + result.loesung + "\n(Bitte manuell in die Optionen eintragen)");
                }
            } else {
                alert("Fehler: " + (result.error || "Keine Lösung gefunden"));
            }
        } catch (e) {
            console.error(e);
            alert("Fehler bei der KI-Anfrage.");
        } finally {
            btn.innerText = originalText;
            btn.disabled = false;
        }
    }

    async function solveAllWithAI_Neu() {
        const items = document.querySelectorAll('.quiz-item');
        let count = 0;
        const allBtn = document.querySelector('button[onclick="solveAllWithAI_Neu()"]');

        if(allBtn) {
            allBtn.innerText = "⏳ Arbeite...";
            allBtn.disabled = true;
        }

        for (const item of items) {
            const frageTextarea = item.querySelector('textarea');
            const dummyInput = item.querySelector('.dummy-text-answer');
            const hiddenInput = item.querySelector('.real-antwort-input');
            const typeSelect = item.querySelector('.frage-typ-select');
            const type = typeSelect ? typeSelect.value : 'text';

            // Nur füllen wenn Textfeld leer und nicht MC
            if (frageTextarea.value.trim() !== "" && dummyInput.value.trim() === "" && type !== 'multiple_choice') {
                dummyInput.placeholder = "KI denkt nach...";
                try {
                    const result = await fetchAISolution(frageTextarea.value, type);
                    if (result && result.loesung) {
                        dummyInput.value = result.loesung;
                        hiddenInput.value = result.loesung;
                        dummyInput.style.backgroundColor = "#e6fffa";
                        setTimeout(() => dummyInput.style.backgroundColor = "", 1500);
                        count++;
                    }
                } catch (e) {
                    console.error("Fehler bei Frage:", frageTextarea.value, e);
                }
            }
        }

        if(allBtn) {
            allBtn.innerText = "✨ Alle leeren Antworten mit KI füllen";
            allBtn.disabled = false;
        }
        if (count > 0) alert(count + " Antworten ausgefüllt!");
        else alert("Fertig.");
    }

    async function fetchAISolution(frage, type) {
        const response = await fetch('/api_solve.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ frage: frage, type: type })
        });
        const data = await response.json();
        if (data.error) throw new Error(data.error);
        return data;
    }
</script>

</body>
</html>