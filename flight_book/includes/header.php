<?php
require_once __DIR__ . "/functions.php";
$basePrefix = $basePrefix ?? "";
$pageTitle = $pageTitle ?? "Flight Booking";
$theme = $_COOKIE["skyway_theme"] ?? ($_SESSION["theme"] ?? "light");
if (!in_array($theme, ["light", "dark"], true)) $theme = "light";
$currentPath = $_SERVER["REQUEST_URI"] ?? ($basePrefix . "index.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="<?= $theme === "dark" ? "#0b1424" : "#f5f7fc" ?>">
<title><?= e($pageTitle) ?> | SkyWay</title>
<link rel="stylesheet" href="<?= e($basePrefix) ?>assets/css/style.css">
</head>
<body class="theme-<?= e($theme) ?>">
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= e($basePrefix) ?>index.php"><span class="brand-mark">✈</span><span>SkyWay</span></a>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="<?= e($basePrefix) ?>index.php">Home</a>
            <a href="<?= e($basePrefix) ?>about.php">About</a>
            <a href="<?= e($basePrefix) ?>contact.php">Contact</a>
            <form class="theme-form" method="post" action="<?= e($basePrefix) ?>theme.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="return_to" value="<?= e($currentPath) ?>">
                <input type="hidden" name="theme" value="<?= $theme === "dark" ? "light" : "dark" ?>">
                <button class="theme-toggle" type="submit" aria-label="Switch to <?= $theme === "dark" ? "light" : "dark" ?> mode"><?= $theme === "dark" ? "☀ Light" : "☾ Dark" ?></button>
            </form>
            <?php if (logged_in()): ?>
                <?php
                    $navUserName = trim((string)($_SESSION["user_name"] ?? "Traveler"));
                    $navUserEmail = trim((string)($_SESSION["user_email"] ?? ""));
                    $navUserImage = trim((string)($_SESSION["user_image"] ?? ""));
                    if ($navUserImage === "") $navUserImage = "assets/images/users/default-avatar.svg";
                    $navDashboardUrl = admin_user() ? $basePrefix . "admin/dashboard.php" : $basePrefix . "dashboard.php";
                ?>
                <div class="nav-account">
                    <button class="nav-account-trigger" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="account-dropdown" aria-label="Open account menu">
                        <img class="nav-account-avatar" src="<?= e($basePrefix . $navUserImage) ?>" alt="" onerror="this.onerror=null;this.src='<?= e($basePrefix) ?>assets/images/users/default-avatar.svg'">
                        <span class="nav-account-caret" aria-hidden="true">⌄</span>
                    </button>
                    <div class="nav-account-dropdown" id="account-dropdown">
                        <div class="nav-account-dropdown-card">
                            <div class="nav-account-summary">
                                <img src="<?= e($basePrefix . $navUserImage) ?>" alt="" onerror="this.onerror=null;this.src='<?= e($basePrefix) ?>assets/images/users/default-avatar.svg'">
                                <div class="nav-account-identity">
                                    <strong><?= e($navUserName !== "" ? $navUserName : "Traveler") ?></strong>
                                    <?php if ($navUserEmail !== ""): ?><span><?= e($navUserEmail) ?></span><?php endif; ?>
                                </div>
                            </div>
                            <div class="nav-account-divider"></div>
                            <a class="nav-account-link" href="<?= e($navDashboardUrl) ?>"><span aria-hidden="true">▦</span> View dashboard</a>
                            <?php if (!admin_user()): ?>
                                <a class="nav-account-link" href="<?= e($basePrefix) ?>profile.php"><span aria-hidden="true">✎</span> Edit profile</a>
                                <a class="nav-account-link" href="<?= e($basePrefix) ?>my-bookings.php"><span aria-hidden="true">▤</span> My bookings</a>
                            <?php endif; ?>
                            <div class="nav-account-divider"></div>
                            <a class="nav-account-link nav-account-logout" href="<?= e($basePrefix) ?>account.php?action=logout"><span aria-hidden="true">↪</span> Log out</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e($basePrefix) ?>account.php?action=login">Log in</a>
                <a class="nav-cta" href="<?= e($basePrefix) ?>account.php?action=register">Create account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php if (logged_in()): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const accountMenu = document.querySelector(".nav-account");
    if (!accountMenu) return;

    const trigger = accountMenu.querySelector(".nav-account-trigger");
    const setMenuOpen = function (isOpen) {
        accountMenu.classList.toggle("is-open", isOpen);
        trigger.setAttribute("aria-expanded", isOpen ? "true" : "false");
    };

    trigger.addEventListener("click", function (event) {
        event.stopPropagation();
        setMenuOpen(!accountMenu.classList.contains("is-open"));
    });

    document.addEventListener("click", function (event) {
        if (!accountMenu.contains(event.target)) setMenuOpen(false);
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            setMenuOpen(false);
            trigger.blur();
        }
    });

    if (window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
        accountMenu.addEventListener("mouseenter", function () { setMenuOpen(true); });
        accountMenu.addEventListener("mouseleave", function () { setMenuOpen(false); });
    }
});
</script>
<?php endif; ?>
<main>
<?php $flash = get_flash(); if ($flash): ?>
<div class="container flash-wrap"><div class="alert alert-<?= e($flash["type"]) ?>"><?= e($flash["message"]) ?></div></div>
<?php endif; ?>
