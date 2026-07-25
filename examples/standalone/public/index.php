<?php
declare(strict_types=1);

require __DIR__ . "/../vendor/autoload.php";

use DevinciIT\CerberusWeb\Gateway;

// Gate the whole app. Unauthenticated visitors get the login page and this
// call exits; authenticated visitors fall through and the app runs.
Gateway::protect(__DIR__ . "/../config/gateway.php");

// ---- Everything below is your normal application ----
$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

header("Content-Type: text/html; charset=UTF-8");
echo "<!doctype html><meta charset=utf-8><title>Demo</title>";
echo "<h1>Secret application</h1>";
echo "<p>You are through the gate. Requested path: <code>" .
     htmlspecialchars($path, ENT_QUOTES) . "</code></p>";
echo "<p><a href=\"/gateway/logout\">Log out</a></p>";
