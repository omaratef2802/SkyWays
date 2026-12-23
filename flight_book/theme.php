<?php
require_once "includes/functions.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") redirect("index.php");
verify_csrf();

$theme = $_POST["theme"] ?? "light";
if (!in_array($theme, ["light", "dark"], true)) $theme = "light";

$_SESSION["theme"] = $theme;
$secureCookie = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
setcookie("skyway_theme", $theme, [
    "expires" => time() + (365 * 24 * 60 * 60),
    "path" => "/",
    "secure" => $secureCookie,
    "httponly" => true,
    "samesite" => "Lax"
]);

$returnTo = $_POST["return_to"] ?? "index.php";
if (!is_string($returnTo) || $returnTo === "" || strpos($returnTo, "//") === 0 || parse_url($returnTo, PHP_URL_HOST) !== null) {
    $returnTo = "index.php";
}
redirect($returnTo);
?>
