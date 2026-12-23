<?php
require_once "includes/functions.php";

$pageTitle = "Available flights";
$origin = strtoupper(trim($_GET["origin"] ?? ""));
$destination = strtoupper(trim($_GET["destination"] ?? ""));
$date = trim($_GET["departure_date"] ?? "");
$passengers = (int)($_GET["passengers"] ?? 1);
$airlineId = max(0, (int)($_GET["airline"] ?? 0));
$sort = $_GET["sort"] ?? "earliest";
$sortOptions = [
    "earliest" => "f.departure_at ASC",
    "cheapest" => "f.price ASC, f.departure_at ASC",
    "latest" => "f.departure_at DESC"
];
if (!isset($sortOptions[$sort])) $sort = "earliest";
if ($passengers < 1 || $passengers > 6) $passengers = 1;

$airlines = [];
$airlineResult = mysqli_query($conn, "SELECT id, name FROM airlines ORDER BY name");
while ($airline = mysqli_fetch_assoc($airlineResult)) $airlines[] = $airline;

$flights = [];
$error = "";
$dateObject = DateTime::createFromFormat("!Y-m-d", $date);
if (!$origin || !$destination || !$date) {
    $error = "Choose a departure airport, destination and travel date.";
} elseif (!preg_match("/^[A-Z]{3}$/", $origin) || !preg_match("/^[A-Z]{3}$/", $destination) ||
          !$dateObject || $dateObject->format("Y-m-d") !== $date) {
    $error = "The airport code or travel date is not valid. Please search again.";
} elseif ($origin === $destination) {
    $error = "Departure and destination airports must be different.";
} else {
    $sql = "SELECT f.*, al.name AS airline_name, al.code AS airline_code,
                   dep.city AS departure_city, dep.code AS departure_code,
                   arr.city AS arrival_city, arr.code AS arrival_code
            FROM flights f
            INNER JOIN airlines al ON al.id = f.airline_id
            INNER JOIN airports dep ON dep.id = f.departure_airport_id
            INNER JOIN airports arr ON arr.id = f.arrival_airport_id
            WHERE f.status = 'Scheduled' AND DATE(f.departure_at) = ? AND dep.code = ? AND arr.code = ?
              AND f.seats_available >= ? AND f.departure_at > NOW()
              AND (? = 0 OR al.id = ?)
            ORDER BY " . $sortOptions[$sort];
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssiii", $date, $origin, $destination, $passengers, $airlineId, $airlineId);
    mysqli_stmt_execute($stmt);
    $flights = stmt_rows($stmt);
    mysqli_stmt_close($stmt);
}

$lowestPrice = null;
$highestPrice = null;
foreach ($flights as $flight) {
    $price = (float)$flight["price"];
    $lowestPrice = $lowestPrice === null ? $price : min($lowestPrice, $price);
    $highestPrice = $highestPrice === null ? $price : max($highestPrice, $price);
}

include "includes/header.php";
?>
<section class="page-banner"><div class="container"><span class="eyebrow">Your journey, your choice</span><h1>Available flights</h1><p><?= e($origin) ?> to <?= e($destination) ?> · <?= e($date) ?> · <?= $passengers ?> passenger(s)</p></div></section>
<section class="page-content"><div class="container">
    <?php if ($error): ?><div class="alert alert-warning"><?= e($error) ?></div><a class="btn btn-secondary" href="index.php">Back to search</a>
    <?php else: ?>
        <div class="flight-toolbar">
            <div><h2><?= count($flights) ?> flight(s) found</h2><p class="muted">Filter by airline or sort the results to find the flight that suits you.</p></div>
            <a class="text-link" href="index.php">Edit search</a>
        </div>
        <form class="filter-panel" method="get" action="flights.php">
            <input type="hidden" name="origin" value="<?= e($origin) ?>">
            <input type="hidden" name="destination" value="<?= e($destination) ?>">
            <input type="hidden" name="departure_date" value="<?= e($date) ?>">
            <input type="hidden" name="passengers" value="<?= $passengers ?>">
            <div class="field"><label for="airline_filter">Airline</label><select id="airline_filter" name="airline"><option value="0">All airlines</option><?php foreach ($airlines as $airline): ?><option value="<?= (int)$airline["id"] ?>" <?= $airlineId === (int)$airline["id"] ? "selected" : "" ?>><?= e($airline["name"]) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="sort_filter">Sort by</label><select id="sort_filter" name="sort"><option value="earliest" <?= $sort === "earliest" ? "selected" : "" ?>>Earliest departure</option><option value="cheapest" <?= $sort === "cheapest" ? "selected" : "" ?>>Lowest price</option><option value="latest" <?= $sort === "latest" ? "selected" : "" ?>>Latest departure</option></select></div>
            <button class="btn" type="submit">Apply filters</button>
        </form>
        <?php if ($flights): ?>
            <div class="result-summary"><span><strong><?= count($flights) ?></strong> matching option(s)</span><span>Lowest fare <strong><?= money($lowestPrice) ?></strong></span><span>Highest fare <strong><?= money($highestPrice) ?></strong></span></div>
            <div class="flight-list">
            <?php foreach ($flights as $flight): ?>
                <article class="flight-card">
                    <div class="airline"><div class="airline-mark"><?= e($flight["airline_code"]) ?></div><div><strong><?= e($flight["airline_name"]) ?></strong><span class="muted"><?= e($flight["flight_number"]) ?></span></div></div>
                    <div class="route"><div><strong><?= date("H:i", strtotime($flight["departure_at"])) ?></strong><span class="muted"><?= e($flight["departure_code"]) ?></span></div><div class="route-line"></div><div><strong><?= date("H:i", strtotime($flight["arrival_at"])) ?></strong><span class="muted"><?= e($flight["arrival_code"]) ?></span></div></div>
                    <div class="flight-price"><div><strong><?= money($flight["price"]) ?></strong><span class="muted"><?= (int)$flight["seats_available"] ?> seats available</span></div><a class="btn" href="flight-details.php?id=<?= (int)$flight["id"] ?>&passengers=<?= $passengers ?>">View flight</a></div>
                </article>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><div class="empty-icon">✈</div><h2>No flights found</h2><p class="muted">No scheduled flights match these filters. Try another airline, date or route.</p><a class="btn" href="index.php">Search again</a></div>
        <?php endif; ?>
    <?php endif; ?>
</div></section>
<?php include "includes/footer.php"; ?>
