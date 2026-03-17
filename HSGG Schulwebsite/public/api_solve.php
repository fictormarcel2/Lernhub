<?php
// public/api_solve.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
session_start();

// Debug Funktion: Schreibt in eine Textdatei, damit wir sehen, was ankommt
function debugLog($msg) {
    file_put_contents(__DIR__ . '/ai_debug.txt', date('[H:i:s] ') . $msg . PHP_EOL, FILE_APPEND);
}

if (!isset($_SESSION['role']) || ($_SESSION['role'] != 1 && $_SESSION['role'] != 2)) {
    http_response_code(403);
    echo json_encode(['error' => 'Nicht autorisiert']);
    exit;
}

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

$frage = $input['frage'] ?? '';
$typ   = $input['type'] ?? 'text';

// DEBUGGING: Hier sehen wir gleich in der Datei 'ai_debug.txt', ob "true_false" ankommt!
debugLog("Neue Anfrage. Frage: '$frage' | Typ: '$typ'");

if (!$frage) {
    echo json_encode(['error' => 'Keine Frage übergeben']);
    exit;
}

// Find the .env file located one folder above the public folder
$envPath = __DIR__ . '/../.env';

// Check if the file actually exists before trying to read it
if (file_exists($envPath)) {
    // Read the file and grab the GEMINI_API_KEY value
    $env = parse_ini_file($envPath);
    $apiKey = $env['GEMINI_API_KEY'];
} else {
    // Stop the script if the security file is missing
    echo json_encode(['error' => 'Security configuration missing']);
    exit;
}
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

// STRENGERES PROMPT ENGINEERING
$constraint = "";

if ($typ === 'true_false') {
    // Sehr strikte Anweisung für Wahr/Falsch
    $constraint = "REGEL: Dies ist eine logische Wahr/Falsch-Frage. \n" .
        "Das Feld \"loesung\" darf NUR das Wort 'wahr' ODER das Wort 'falsch' enthalten. \n" .
        "Verboten: 'Ja', 'Nein', 'Stimmt', Satzzeichen.";
} elseif ($typ === 'multiple_choice') {
    $constraint = "REGEL: Dies ist Multiple Choice. Gib im Feld \"loesung\" exakt den Text der richtigen Antwortoption zurück.";
} else {
    $constraint = "Fasse dich kurz.";
}

$promptText = "Du bist ein Lehrer-Assistent.
Frage: \"$frage\"

$constraint

Gib mir die Lösung und eine kurze Erklärung für ein 10-jähriges Kind.
Antworte NUR mit reinem JSON:
{ \"loesung\": \"...\", \"erklaerung\": \"...\" }";

$data = [
    "contents" => [
        [ "parts" => [ ["text" => $promptText] ] ]
    ]
];

// cURL Setup
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$response = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    debugLog("CURL Fehler: " . $curlError);
    echo json_encode(['error' => 'Verbindungsproblem: ' . $curlError]);
    exit;
}

$json = json_decode($response, true);

if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
    $text = $json['candidates'][0]['content']['parts'][0]['text'];
    $text = str_replace(['```json', '```'], '', $text);

    // Debug: Was hat die KI geantwortet?
    debugLog("KI Antwort Roh: " . substr($text, 0, 100) . "...");

    if (preg_match('/\{.*?\}/s', $text, $matches)) {
        echo $matches[0];
    } else {
        echo json_encode([
            'loesung' => 'Siehe Erklärung',
            'erklaerung' => substr(strip_tags($text), 0, 250)
        ]);
    }
} else {
    $msg = $json['error']['message'] ?? 'Unbekannter Fehler';
    debugLog("API Fehler: " . $msg);
    echo json_encode(['error' => 'Google API Fehler: ' . $msg]);
}