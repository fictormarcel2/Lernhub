<?php
// includes/config.php

// BASE_URL für Assets (CSS, JS, Bilder)
if (php_sapi_name() == 'cli-server') {
    // Built-in Server → public ist Webroot
    define('BASE_URL', '/');
} else {
    // Preview oder andere Umgebungen (PhpStorm Preview)
    define('BASE_URL', './');
}
