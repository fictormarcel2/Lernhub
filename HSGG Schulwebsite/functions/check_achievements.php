<?php

function checkAchievements($pdo, $user_id) {
    // 1. Alle Erfolge laden (und prüfen ob sie schon erreicht wurden)
    $stmt = $pdo->prepare("
        SELECT e.* FROM erfolge e
        WHERE e.id NOT IN (SELECT erfolg_id FROM user_erfolge WHERE user_id = ?)
    ");
    $stmt->execute([$user_id]);
    $potential_achievements = $stmt->fetchAll();

    $neue_erfolge = [];

    foreach ($potential_achievements as $erfolg) {
        $ziel_wert = (int)$erfolg['bedingung_wert'];
        $fach_id = $erfolg['fach_id']; // Das geforderte Fach (kann NULL sein bei globalen Erfolgen, aber hier Pflicht)

        $aktueller_wert = 0;

        if ($erfolg['bedingung_typ'] === 'themen_anzahl') {
            // Zähle gelöste Themen FÜR DIESES FACH
            // JOIN: themen_geloest -> themen -> prüfen auf fach_id
            $sql = "
                SELECT COUNT(*) 
                FROM themen_geloest tg
                JOIN themen t ON tg.themen_id = t.id
                WHERE tg.user_id = :uid
            ";

            // Wenn der Erfolg an ein Fach gebunden ist, filtern wir danach
            if ($fach_id) {
                $sql .= " AND t.fach_id = :fid";
            }

            $countStmt = $pdo->prepare($sql);
            $countStmt->bindValue(':uid', $user_id);
            if ($fach_id) $countStmt->bindValue(':fid', $fach_id);
            $countStmt->execute();
            $aktueller_wert = $countStmt->fetchColumn();

        } elseif ($erfolg['bedingung_typ'] === 'quiz_anzahl') {
            // Zähle gelöste Quizze FÜR DIESES FACH
            // JOIN: quiz_geloest -> quiz_fragen -> themen -> prüfen auf fach_id
            // Wir nutzen quiz_fragen.themen_id um zum Fach zu kommen
            $sql = "
                SELECT COUNT(DISTINCT qg.quiz_id) 
                FROM quiz_geloest qg
                JOIN quiz_fragen qf ON qg.quiz_id = qf.id
                JOIN themen t ON qf.themen_id = t.id
                WHERE qg.user_id = :uid
            ";

            if ($fach_id) {
                $sql .= " AND t.fach_id = :fid";
            }

            $countStmt = $pdo->prepare($sql);
            $countStmt->bindValue(':uid', $user_id);
            if ($fach_id) $countStmt->bindValue(':fid', $fach_id);
            $countStmt->execute();
            $aktueller_wert = $countStmt->fetchColumn();
        }

        // PRÜFUNG: Haben wir das Ziel erreicht?
        if ($aktueller_wert >= $ziel_wert) {
            // Speichern
            $insert = $pdo->prepare("INSERT INTO user_erfolge (user_id, erfolg_id) VALUES (?, ?)");
            $insert->execute([$user_id, $erfolg['id']]);
            $neue_erfolge[] = $erfolg['titel'];
        }
    }

    return $neue_erfolge;
}