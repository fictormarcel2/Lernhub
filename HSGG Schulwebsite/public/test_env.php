<?php
$envPath = __DIR__ . '/../.env';

if (file_exists($envPath)) {
    $env = parse_ini_file($envPath);
    // We only show the first 5 characters to keep it secure!
    echo "Success! Key loaded: " . substr($env['GEMINI_API_KEY'], 0, 5) . "...";
} else {
    echo "Error: Could not find the .env file.";
}