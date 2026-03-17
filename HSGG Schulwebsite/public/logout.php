<?php
session_start();
session_destroy();  // alle Session-Daten löschen
header("Location: /login"); // zurück zum Login
exit;
