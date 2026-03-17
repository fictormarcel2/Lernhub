<?php
// includes/functions.php

/**
 * Generiert einen absoluten Pfad für CSS, JS und Bilder.
 * Verhindert Probleme, wenn man sich in Unterordnern wie /fach/mathe befindet.
 */
function asset($path) {
    // Entfernt führenden Slash, falls vorhanden, und fügt ihn wieder hinzu
    return '/' . ltrim($path, '/');
}

/**
 * Generiert einen normalen Link (z.B. für Login, Logout).
 */
function url($path) {
    return '/' . ltrim($path, '/');
}

/**
 * Der Spezialfall: Generiert die URL für ein Fach.
 * Entscheidet automatisch, ob ID oder Name genutzt wird.
 */
function route_fach($identifier) {
    if (is_numeric($identifier)) {
        // Es ist eine ID -> /fach/5
        return "/faecher/" . $identifier;
    } else {
        // Es ist ein Name -> /fach/Mathematik (urlencode macht Leerzeichen sicher)
        return "/faecher/" . urlencode($identifier);
    }
}

/**
 * Generiert die URL für die Themenbearbeitung (Lehrer).
 */
function route_thema_bearbeiten($id) {
    return "/thema/bearbeiten/" . $id;
}
?>