<?php
// speichern_thema.php

include __DIR__ . '/../database/db_connect.php';

// WICHTIG: Fach-ID aus dem Formular holen! (Muss im HTML als <input type="hidden" name="fach_id" ...> existieren)
$fach_id = filter_input(INPUT_POST, 'fach_id', FILTER_VALIDATE_INT);
$thema_id = filter_input(INPUT_POST, 'thema-id', FILTER_VALIDATE_INT);

// Sicherheitscheck: Ohne Fach-ID können wir kein neues Thema anlegen
if (!$thema_id && !$fach_id) {
    die("Fehler: Keine Fach-ID übergeben.");
}

$pdf_speicherpfad = null;
$old_pdf_path = null;

// 1. PDF-Handling
// Pfad prüfen: Wir gehen davon aus, dass 'pdf' im 'public' Ordner liegt.
// Passe __DIR__ . '/pdf/' ggf. an (z.B. __DIR__ . '/../public/pdf/')
if (isset($_FILES['thema-pdf']) && $_FILES['thema-pdf']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__ . '/pdf/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $pdf_dateiname = uniqid() . '-' . basename($_FILES['thema-pdf']['name']);
    $ziel_pfad = $upload_dir . $pdf_dateiname;

    if (move_uploaded_file($_FILES['thema-pdf']['tmp_name'], $ziel_pfad)) {
        // Pfad für die Datenbank (mit Slash am Anfang für absolute Verlinkung)
        $pdf_speicherpfad = '/pdf/' . $pdf_dateiname;

        // Wenn es ein Update ist, lade den alten Pfad, um die alte Datei zu löschen
        if ($thema_id) {
            // ÄNDERUNG: Tabellenname und Spalte angepasst (datei_pfad)
            $stmt_old_pdf = $pdo->prepare("SELECT datei_pfad FROM themen WHERE id = ?");
            $stmt_old_pdf->execute([$thema_id]);
            $old_pdf_path = $stmt_old_pdf->fetchColumn();
        }
    }
}

try {
    // ÄNDERUNG: Variablennamen passend zum Formular
    $titel = $_POST['thema-titel'];
    $beschreibung = $_POST['thema-beschreibung'];
    $schwierigkeit = $_POST['thema-schwierigkeit']; // Muss 1, 2 oder 3 sein

    // 2. Thema speichern/aktualisieren
    if ($thema_id) {
        // UPDATE Modus
        // ÄNDERUNG: Spaltennamen angepasst (name, beschreibung, schwierigkeitsgrad, datei_pfad)
        $sql_update = "UPDATE themen SET name = ?, beschreibung = ?, schwierigkeitsgrad = ?"
            . ($pdf_speicherpfad !== null ? ", datei_pfad = ?" : "")
            . " WHERE id = ?";

        $params = [$titel, $beschreibung, $schwierigkeit];
        if ($pdf_speicherpfad !== null) {
            $params[] = $pdf_speicherpfad;

            // Löschen der alten PDF-Datei
            // Wir müssen '/pdf/...' in den echten Pfad umwandeln
            if ($old_pdf_path) {
                $full_old_path = __DIR__ . $old_pdf_path; // Hier ggf. Pfad anpassen
                if (file_exists($full_old_path)) {
                    unlink($full_old_path);
                }
            }
        }
        $params[] = $thema_id;

        $stmt_thema = $pdo->prepare($sql_update);
        $stmt_thema->execute($params);
        $neues_thema_id = $thema_id;

        // Fach-ID für Redirect holen, falls nicht im POST (bei Update oft vergessen)
        if(!$fach_id) {
            $stmt_fid = $pdo->prepare("SELECT fach_id FROM themen WHERE id = ?");
            $stmt_fid->execute([$thema_id]);
            $fach_id = $stmt_fid->fetchColumn();
        }

    } else {
        // INSERT Modus
        // ÄNDERUNG: fach_id hinzugefügt! Spaltennamen angepasst.
        $sql_insert = "INSERT INTO themen (name, beschreibung, schwierigkeitsgrad, datei_pfad, fach_id, bearbeitungsdatum) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt_thema = $pdo->prepare($sql_insert);
        $stmt_thema->execute([$titel, $beschreibung, $schwierigkeit, $pdf_speicherpfad, $fach_id]);
        $neues_thema_id = $pdo->lastInsertId();
    }


    // 3. Quizfragen verwalten
    $deleted_quiz_ids = $_POST['deleted_quiz_ids'] ?? '';
    if (!empty($deleted_quiz_ids)) {
        $ids_to_delete = explode(',', $deleted_quiz_ids);
        // Validierung: Nur Integers erlauben
        $ids_to_delete = array_map('intval', $ids_to_delete);

        $placeholders = str_repeat('?,', count($ids_to_delete) - 1) . '?';
        // ÄNDERUNG: Tabellenname quiz_fragen
        $sql_delete = "DELETE FROM quiz_fragen WHERE id IN ($placeholders)";
        $stmt_delete = $pdo->prepare($sql_delete);
        $stmt_delete->execute($ids_to_delete);
    }

    if (isset($_POST['quiz_questions']) && is_array($_POST['quiz_questions'])) {
        $fragen = $_POST['quiz_questions'];
        $antworten = $_POST['quiz_answers'];
        $quiz_ids = $_POST['quiz_ids'];

        // ÄNDERUNG: Spaltennamen (frage_text, antwort_text)
        $sql_update_quiz = "UPDATE quiz_fragen SET frage_text = ?, antwort_text = ? WHERE id = ?";
        $stmt_update_quiz = $pdo->prepare($sql_update_quiz);

        $sql_insert_quiz = "INSERT INTO quiz_fragen (themen_id, frage_text, antwort_text, frage_typ, punkte) VALUES (?, ?, ?, 'text', 1)";
        $stmt_insert_quiz = $pdo->prepare($sql_insert_quiz);

        for ($i = 0; $i < count($fragen); $i++) {
            $frage = trim($fragen[$i]);
            $antwort = trim($antworten[$i]);
            $quiz_id = (int) $quiz_ids[$i];

            if(empty($frage) || empty($antwort)) continue; // Leere Einträge überspringen

            if ($quiz_id > 0) {
                // Update
                $stmt_update_quiz->execute([$frage, $antwort, $quiz_id]);
            } else {
                // Insert
                $stmt_insert_quiz->execute([$neues_thema_id, $frage, $antwort]);
            }
        }
    }

    // 4. WEITERLEITUNG (Redirect)
    // Wir leiten zurück zur Fächer-Seite (Schöne URL)
    if ($fach_id) {
        header('Location: /faecher/' . $fach_id); // Alternativ den Namen nutzen, wenn du ihn hättest
    } else {
        header('Location: /faecher'); // Fallback
    }
    exit;

} catch (\PDOException $e) {
    die("Fehler beim Speichern in der Datenbank: " . $e->getMessage());
}
?>