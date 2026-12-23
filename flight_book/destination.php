<?php
require_once "includes/functions.php";

$code = strtoupper(trim($_GET["code"] ?? ""));
if (!preg_match("/^[A-Z]{3}$/", $code)) {
    set_flash("Choose a valid destination.", "warning");
    redirect("index.php#popular");
}

$airportStmt = mysqli_prepare($conn, "SELECT id, code, name, city, country, image_path FROM airports WHERE code = ? LIMIT 1");
mysqli_stmt_bind_param($airportStmt, "s", $code);
mysqli_stmt_execute($airportStmt);
$destination = stmt_row($airportStmt);
mysqli_stmt_close($airportStmt);

if (!$destination) {
    set_flash("Destination not found.", "warning");
    redirect("index.php#popular");
}

$sql = "SELECT f.id, f.flight_number, f.departure_at, f.arrival_at, f.price, f.seats_available,
               al.name AS airline_name, al.code AS airline_code,
               dep.city AS departure_city, dep.code AS departure_code
        FROM flights f
        INNER JOIN airlines al ON al.id = f.airline_id
        INNER JOIN airports dep ON dep.id = f.departure_airport_id
        WHERE f.arrival_airport_id = ? AND f.status = 'Scheduled' AND f.departure_at > NOW() AND f.seats_available > 0
        ORDER BY f.departure_at ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $destination["id"]);
mysqli_stmt_execute($stmt);
$flights = stmt_rows($stmt);
mysqli_stmt_close($stmt);

$pageTitle = "Flights to " . $destination["city"];
include "includes/header.php";
?>
<section class="page-banner page-banner-image destination-banner">
    <div class="banner-image"><img src="<?= e($destination["image_path"] ?: "assets/images/destination-default.jpg") ?>" alt="A bright coastal travel destination"></div>
    <div class="container banner-content"><span class="eyebrow">Explore your next stop</span><h1><?= e($destination["city"]) ?></h1><p><?= e($destination["country"]) ?> · <?= e($destination["code"]) ?> · <?= count($flights) ?> upcoming flight(s)</p></div>
</section>
<section class="page-content"><div class="container">
    <div class="section-head"><div><h2>Upcoming flights to <?= e($destination["city"]) ?></h2><p>These are scheduled sample flights with seats currently available.</p></div><a class="text-link" href="index.php">← Back to home</a></div>
    <?php if (!$flights): ?>
        <div class="empty-state"><div class="empty-icon">✈</div><h2>No upcoming flights</h2><p class="muted">There are no scheduled flights to this destination right now. Check back after the schedule is updated.</p><a class="btn" href="index.php">Search another destination</a></div>
    <?php else: ?>
        <div class="flight-list">
        <?php foreach ($flights as $flight): ?>
            <article class="flight-card">
                <div class="airline"><div class="airline-mark"><?= e($flight["airline_code"]) ?></div><div><strong><?= e($flight["airline_name"]) ?></strong><span class="muted"><?= e($flight["flight_number"]) ?></span></div></div>
                <div class="route"><div><strong><?= date("H:i", strtotime($flight["departure_at"])) ?></strong><span class="muted"><?= e($flight["departure_code"]) ?></span></div><div class="route-line"></div><div><strong><?= date("H:i", strtotime($flight["arrival_at"])) ?></strong><span class="muted"><?= e($destination["code"]) ?></span></div></div>
                <div class="flight-price"><div><strong><?= money($flight["price"]) ?></strong><span class="muted"><?= (int)$flight["seats_available"] ?> seats available</span></div><a class="btn" href="flight-details.php?id=<?= (int)$flight["id"] ?>">View flight</a></div>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
<?php include "includes/footer.php"; ?>
