<?php
/** @var PDO $pdo */
/** @var array $thema */
/** @var bool $is_teacher */
/** @var int $fach_id */
/** @var string $highlight_class */

global $highlight_class;

// --- FIX START: $aktuelles_fach verfügbar machen ---
// Wir versuchen erst, die globale Variable zu nutzen.
global $aktuelles_fach;

// Falls sie immer noch leer ist (Sicherheitsnetz), holen wir den Namen kurz aus der DB.
if (empty($aktuelles_fach) && isset($fach_id)) {
    $stmt_af = $pdo->prepare("SELECT name FROM faecher WHERE id = ?");
    $stmt_af->execute([$fach_id]);
    $aktuelles_fach = $stmt_af->fetchColumn();
}
// Falls gar nichts geht, Fallback Name
if (empty($aktuelles_fach)) {
    $aktuelles_fach = "Fach";
}
// --- FIX ENDE ---


// Quiz Check
$quiz_check_stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_fragen WHERE themen_id = ?");
$quiz_check_stmt->execute([$thema['id']]);
$quiz_count = $quiz_check_stmt->fetchColumn();

// Hilfsfunktion für PDF Pfade (falls nicht global verfügbar)
$pdf_path = '/' . ltrim($thema['datei_pfad'], '/');
?>

<div class="topic-card <?= htmlspecialchars($highlight_class ?? '') ?>" id="topic-<?php echo $thema['id']; ?>" data-id="<?php echo $thema['id']; ?>">

    <?php if (!$is_teacher): ?>
        <?php
        $has_quiz = ($quiz_count > 0);
        $is_done = ($thema['done'] ?? 0);
        ?>
        <div class="checkbox-wrapper"
             title="<?= $has_quiz ? 'Löse das Quiz, um dieses Thema abzuschließen.' : 'Klicken zum Abhaken' ?>">
            <input type="checkbox"
                   class="topic-checkbox"
                   id="check-thema-<?php echo $thema['id']; ?>"
                   data-id="<?php echo $thema['id']; ?>"
                    <?php echo $is_done ? 'checked' : ''; ?>
                    <?php echo $has_quiz ? 'disabled' : 'onchange="toggleThemaStatus(this, ' . $thema['id'] . ')"'; ?>>
        </div>
    <?php endif; ?>

    <div class="topic-content">
        <div class="topic-header">
            <div class="topic-header-left">
                <h2><?php echo htmlspecialchars($thema['name']); ?></h2>
            </div>

            <div class="topic-header-right">
                <span class="difficulty-tag <?php schwierigkeit($thema['schwierigkeitsgrad']); ?>">
                    <?php schwierigkeit($thema['schwierigkeitsgrad']); ?>
                </span>

                <?php if ($is_teacher): ?>
                    <a href="/aufgaben_bearbeiten?fach_id=<?= $fach_id ?>&thema_id=<?= $thema['id']; ?>" class="edit-btn" title="Bearbeiten">✏️</a>
                <?php endif; ?>
            </div>
        </div>

        <p class="topic-description"><?php echo htmlspecialchars($thema['beschreibung']); ?></p>
        <div class="topic-meta">
            <span class="datum">📅 <?php echo htmlspecialchars($thema['bearbeitungsdatum']); ?></span>
            <span class="task-count">📝 <?php echo $quiz_count; ?> Fragen</span>
        </div>

        <?php
        // Verwandte Themen Logik ...
        $current_id = $thema['id'];
        $stmt_rel = $pdo->prepare("
            SELECT DISTINCT t.id, t.name, t.fach_id
            FROM themen t
            JOIN verwandte_themen vt ON (t.id = vt.themen_id_1 OR t.id = vt.themen_id_2)
            WHERE (vt.themen_id_1 = :id1 OR vt.themen_id_2 = :id2)
            AND t.id != :id3
        ");
        $stmt_rel->execute([':id1' => $current_id, ':id2' => $current_id, ':id3' => $current_id]);
        $verwandte_list = $stmt_rel->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($verwandte_list)) {
            ?>
            <div class="related-topics">
                <h4>Verwandte Themen:</h4>
                <div class="related-list">
                    <?php foreach ($verwandte_list as $rel): ?>
                        <?php
                        $link_url = "/fach/" . $rel['fach_id'] . "?highlight_id=" . $rel['id'] . "#topic-" . $rel['id'];
                        ?>

                        <a href="<?= $link_url ?>" class="related-link clickable-badge">
                            🔗 <?= htmlspecialchars($rel['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php } ?>

        <span class="inner-buttons">
            <?php if (!empty($thema['datei_pfad'])): ?>
                <a class="mini-btn" href="<?php echo htmlspecialchars($pdf_path); ?>" download>PDF herunterladen</a>
            <?php endif; ?>

            <?php if (!empty($thema['datei_pfad'])): ?>
                <button type="button" class="mini-btn2 preview-toggle-btn" data-pdf-src="<?php echo htmlspecialchars($pdf_path); ?>">
                    👁️ Vorschau anzeigen
                </button>
            <?php endif; ?>

            <?php if ($is_teacher): ?>

                <?php if ($quiz_count > 0): ?>
                    <a class="mini-btn2" href="/thema/bearbeiten/<?php echo $thema['id']; ?>">✏️ Quiz bearbeiten (<?php echo $quiz_count; ?>)</a>
                <?php else: ?>
                    <a class="mini-btn2" href="/thema/bearbeiten/<?php echo $thema['id']; ?>">+ Quiz hinzufügen</a>
                <?php endif; ?>

                <a class="mini-btn2" href="/thema/<?php echo $thema['id']; ?>?preview=1">👁️ Quiz Vorschau</a>

                <a class="mini-btn3 ganzrechts"
                   href="/aufgabe_loeschen?thema_id=<?= $thema['id']; ?>&fach_id=<?= $fach_id ?>"
                   onclick="return confirm('Wirklich löschen?');">
                    Löschen
                </a>
            <?php else: ?>
                <?php if ($quiz_count > 0): ?>
                    <a class="mini-btn2" href="/faecher/<?= urlencode($aktuelles_fach) ?>/<?= urlencode($thema['name']) ?>">🎮 Quiz starten</a>
                <?php endif; ?>
            <?php endif; ?>
        </span>

        <?php if (!empty($thema['datei_pfad'])): ?>
            <div class="pdf-preview-container" style="display: none;">
                <div style="text-align: right; margin-bottom: 5px;">
                    <button type="button" class="mini-btn2"
                            style="padding: 2px 8px; font-size: 0.8rem;"
                            title="Vollbildmodus"
                            onclick="const iframe = this.closest('.pdf-preview-container').querySelector('iframe'); if(iframe.requestFullscreen){iframe.requestFullscreen()}else if(iframe.webkitRequestFullscreen){iframe.webkitRequestFullscreen()}">
                        ⛶ Vergrößern
                    </button>
                </div>
                <iframe class="pdf-iframe" src="" width="100%" height="500px" style="border:none;"></iframe>
            </div>
        <?php endif; ?>
    </div>
</div>