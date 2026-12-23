<?php
$projectRoot = rtrim(dirname($_SERVER["SCRIPT_NAME"] ?? ""), "/\\");
if (substr($projectRoot, -6) === "/admin") {
    $projectRoot = dirname($projectRoot);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database setup required | SkyWay</title>
<style>
body{margin:0;padding:40px 18px;background:#f3f6fc;color:#192642;font-family:Arial,sans-serif}
main{max-width:720px;margin:7vh auto;padding:32px;background:#fff;border:1px solid #e1e8f2;border-radius:18px;box-shadow:0 16px 40px #19315b12}
h1{margin-top:0}.muted{color:#68758d;line-height:1.6}code{padding:3px 6px;border-radius:5px;background:#edf2fb}
li{margin:9px 0}.button{display:inline-block;margin-top:14px;padding:12px 18px;border-radius:9px;background:#2656d8;color:#fff;text-decoration:none;font-weight:bold}
</style>
</head>
<body>
<main>
<h1>One setup step is still required</h1>
<p class="muted">PHP and MySQL are responding, but the Flight Booking tables have not been imported into <strong>flight_booking_v2</strong> yet.</p>
<ol>
<li>Open <a href="http://localhost/phpmyadmin" target="_blank" rel="noopener">phpMyAdmin</a>.</li>
<li>Select the <code>flight_booking_v2</code> database. The project creates it automatically.</li>
<li>Choose <strong>Import</strong> and select <code>database/flight_booking.sql</code>.</li>
<li>After the import finishes, reload the project.</li>
</ol>
<p class="muted">This uses a separate database name so it will not overwrite your older Flight Booking database.</p>
<a class="button" href="<?= htmlspecialchars($projectRoot . "/system-check.php", ENT_QUOTES, "UTF-8") ?>">Open system check</a>
</main>
</body>
</html>