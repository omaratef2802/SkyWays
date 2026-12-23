<?php
require_once "includes/functions.php";

$pageTitle = "Find your next flight";
$airports = [];
$airportResult = mysqli_query($conn, "SELECT code, city, country, image_path FROM airports ORDER BY city");
while ($airport = mysqli_fetch_assoc($airportResult)) $airports[] = $airport;

$destinations = [];
$destinationSql = "SELECT arr.code, arr.city, arr.country, arr.image_path, MIN(f.price) AS starting_price, COUNT(*) AS flight_count
                   FROM flights f
                   INNER JOIN airports arr ON arr.id = f.arrival_airport_id
                   WHERE f.status = 'Scheduled' AND f.departure_at > NOW() AND f.seats_available > 0
                   GROUP BY arr.id, arr.code, arr.city, arr.country, arr.image_path
                   ORDER BY flight_count DESC, starting_price ASC
                   LIMIT 4";
$destinationResult = mysqli_query($conn, $destinationSql);
if ($destinationResult) while ($destination = mysqli_fetch_assoc($destinationResult)) $destinations[] = $destination;

$upcomingSql = "SELECT f.id, f.flight_number, f.departure_at, f.arrival_at, f.price, al.name AS airline_name, al.code AS airline_code,
                       dep.city AS departure_city, dep.code AS departure_code, arr.city AS arrival_city, arr.code AS arrival_code
                FROM flights f
                INNER JOIN airlines al ON al.id = f.airline_id
                INNER JOIN airports dep ON dep.id = f.departure_airport_id
                INNER JOIN airports arr ON arr.id = f.arrival_airport_id
                WHERE f.status = 'Scheduled' AND f.departure_at > NOW() AND f.seats_available > 0
                ORDER BY f.departure_at ASC
                LIMIT 3";
$upcomingResult = mysqli_query($conn, $upcomingSql);
$upcomingFlights = [];
if ($upcomingResult) while ($flight = mysqli_fetch_assoc($upcomingResult)) $upcomingFlights[] = $flight;

include "includes/header.php";
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">A better way to fly</span>
            <h1>Make your next journey <em>feel effortless.</em></h1>
            <p>Discover destinations, compare upcoming flights and keep every trip detail in one simple place.</p>
            <div class="hero-points"><span>✓ Clear fares</span><span>✓ Easy booking</span><span>✓ Your trips, together</span></div>
        </div>
        <div class="hero-art">
            <img src="assets/images/hero-airplane.jpg" alt="Airplane wing above the clouds" fetchpriority="high">
            <div class="hero-image-caption"><span class="caption-dot"></span> The world is closer than you think</div>
        </div>
    </div>
</section>

<section class="container search-shell">
    <div class="search-card">
        <div class="search-card-heading"><div><span class="eyebrow eyebrow-dark">Start exploring</span><h2 class="search-heading">Where would you like to go?</h2></div><span class="search-plane">✈</span></div>
        <form action="flights.php" method="get">
            <div class="search-grid">
                <div class="field"><label for="origin">From</label><select id="origin" name="origin" required><option value="">Departure airport</option><?php foreach ($airports as $airport): ?><option value="<?= e($airport["code"]) ?>"><?= e($airport["city"]) ?> (<?= e($airport["code"]) ?>)</option><?php endforeach; ?></select></div>
                <div class="field"><label for="destination">To</label><select id="destination" name="destination" required><option value="">Destination airport</option><?php foreach ($airports as $airport): ?><option value="<?= e($airport["code"]) ?>"><?= e($airport["city"]) ?> (<?= e($airport["code"]) ?>)</option><?php endforeach; ?></select></div>
                <div class="field"><label for="departure_date">Departure date</label><input id="departure_date" type="date" name="departure_date" min="<?= date("Y-m-d") ?>" required></div>
                <div class="field"><label for="passengers">Passengers</label><select id="passengers" name="passengers"><?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select></div>
                <button class="btn search-submit" type="submit">Search flights <span>→</span></button>
            </div>
        </form>
    </div>
</section>

<section class="section section-destinations" id="popular">
    <div class="container">
        <div class="section-head"><div><span class="eyebrow eyebrow-dark">A little inspiration</span><h2>Popular destinations</h2><p>Real destinations from the upcoming flights in our schedule.</p></div><a class="text-link" href="flights.php">Explore flights <span>→</span></a></div>
        <?php if ($destinations): ?>
        <div class="destination-grid">
            <?php foreach ($destinations as $destination): $image = $destination["image_path"] ?: "assets/images/destination-default.jpg"; ?>
            <a class="destination-card" href="destination.php?code=<?= e($destination["code"]) ?>">
                <img src="<?= e($image) ?>" alt="<?= e($destination["city"]) ?> destination" loading="lazy">
                <span class="destination-shade"></span>
                <span class="destination-info"><strong><?= e($destination["city"]) ?></strong><small><?= e($destination["country"]) ?> · <?= e($destination["code"]) ?></small><span class="destination-meta"><?= (int)$destination["flight_count"] ?> upcoming flight(s) <b>·</b> from <?= money($destination["starting_price"]) ?></span></span>
                <span class="destination-arrow">↗</span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty-state"><h3>New routes are on the way</h3><p class="muted">Upcoming destinations will appear here when flight schedules are available.</p></div><?php endif; ?>
    </div>
</section>

<section class="section section-upcoming">
    <div class="container">
        <div class="section-head"><div><span class="eyebrow eyebrow-dark">Take off soon</span><h2>Upcoming flights</h2><p>A quick look at the next scheduled departures.</p></div></div>
        <?php if ($upcomingFlights): ?><div class="upcoming-grid">
            <?php foreach ($upcomingFlights as $flight): ?>
            <article class="upcoming-card">
                <div class="upcoming-top"><span class="airline-pill"><?= e($flight["airline_code"]) ?></span><span class="muted"><?= e($flight["flight_number"]) ?></span></div>
                <div class="route"><div><strong><?= e($flight["departure_code"]) ?></strong><span class="muted"><?= e($flight["departure_city"]) ?></span></div><div class="route-line"></div><div><strong><?= e($flight["arrival_code"]) ?></strong><span class="muted"><?= e($flight["arrival_city"]) ?></span></div></div>
                <div class="upcoming-bottom"><div><span class="muted"><?= date("d M Y · H:i", strtotime($flight["departure_at"])) ?></span><strong><?= money($flight["price"]) ?></strong></div><a class="btn btn-secondary" href="flight-details.php?id=<?= (int)$flight["id"] ?>">View flight</a></div>
            </article>
            <?php endforeach; ?>
        </div><?php else: ?><div class="empty-state"><p class="muted">There are no upcoming departures in the schedule yet.</p></div><?php endif; ?>
    </div>
</section>

<section class="section section-why">
    <div class="container why-grid">
        <div><span class="eyebrow eyebrow-light">Travel, made clearer</span><h2>A smoother way to plan the details.</h2><p>SkyWay brings flight discovery, passenger details and booking follow-up into one easy-to-understand experience.</p><a class="btn btn-light" href="about.php">Get to know SkyWay <span>→</span></a></div>
        <div class="why-items">
            <article><span>01</span><div><h3>Compare with confidence</h3><p>Review airline, route, departure time, available seats and fare before you continue.</p></div></article>
            <article><span>02</span><div><h3>Keep trips together</h3><p>Find your booking history, payment status and confirmed ticket in one account.</p></div></article>
            <article><span>03</span><div><h3>Help is one message away</h3><p>Send the team a question through the contact form and email channel.</p></div></article>
        </div>
    </div>
</section>
<?php include "includes/footer.php"; ?>
