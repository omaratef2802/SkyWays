<?php
require_once __DIR__ . "/../includes/functions.php";
require_admin();

$pageTitle = "Admin dashboard";
$basePrefix = "../";

function table_count($conn, $table) {
    $allowed = ["users", "flights", "airports", "airlines", "bookings"];
    if (!in_array($table, $allowed, true)) return 0;
    $result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM " . $table);
    $row = mysqli_fetch_assoc($result);
    return (int)$row["total"];
}

$users = table_count($conn, "users");
$flights = table_count($conn, "flights");
$airports = table_count($conn, "airports");
$airlines = table_count($conn, "airlines");
$bookings = table_count($conn, "bookings");

$revenueResult = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) AS revenue FROM payments WHERE payment_status = 'Completed'");
$revenue = (float)mysqli_fetch_assoc($revenueResult)["revenue"];

$upcomingResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM flights WHERE status = 'Scheduled' AND departure_at > NOW()");
$upcomingFlights = (int)mysqli_fetch_assoc($upcomingResult)["total"];

$recentSql = "SELECT b.booking_reference, b.passenger_name, b.passengers, b.total_price, b.booking_status, b.payment_status,
                     b.created_at, f.flight_number, dep.code AS departure_code, arr.code AS arrival_code
              FROM bookings b
              INNER JOIN flights f ON f.id = b.flight_id
              INNER JOIN airports dep ON dep.id = f.departure_airport_id
              INNER JOIN airports arr ON arr.id = f.arrival_airport_id
              ORDER BY b.created_at DESC
              LIMIT 6";
$recentResult = mysqli_query($conn, $recentSql);

include __DIR__ . "/../includes/header.php";
?>
<section class="page-banner"><div class="container"><span class="eyebrow">Control centre</span><h1>Admin dashboard</h1><p>Manage the SkyWay schedule, directory and customer bookings.</p></div></section>
<section class="page-content"><div class="container admin-layout">
    <aside class="admin-menu"><a href="dashboard.php">Dashboard</a><a href="flights.php">Flights</a><a href="airports.php">Airports</a><a href="airlines.php">Airlines</a><a href="bookings.php">Bookings</a><a href="../index.php">View website</a></aside>
    <div>
        <div class="stats-grid">
            <div class="stat-card"><span>Total users</span><strong><?= $users ?></strong><small>Registered accounts</small></div>
            <div class="stat-card"><span>All flights</span><strong><?= $flights ?></strong><small><?= $upcomingFlights ?> upcoming</small></div>
            <div class="stat-card"><span>Bookings</span><strong><?= $bookings ?></strong><small>All booking statuses</small></div>
            <div class="stat-card"><span>Completed payments</span><strong><?= money($revenue) ?></strong><small>Demo payment records</small></div>
        </div>
        <div class="admin-quick-grid">
            <a class="admin-quick-card" href="flights.php"><span>✈</span><strong>Manage flights</strong><small>Create and update schedules</small></a>
            <a class="admin-quick-card" href="airports.php"><span>⌖</span><strong>Manage airports</strong><small>Maintain route locations</small></a>
            <a class="admin-quick-card" href="airlines.php"><span>◇</span><strong>Manage airlines</strong><small>Maintain carrier records</small></a>
            <a class="admin-quick-card" href="bookings.php"><span>▤</span><strong>Review bookings</strong><small>Check customer reservations</small></a>
        </div>
        <div class="panel recent-panel">
            <div class="section-head"><div><h2>Recent bookings</h2><p>Latest customer activity in the system.</p></div><a class="text-link" href="bookings.php">View all →</a></div>
            <?php if ($recentResult && mysqli_num_rows($recentResult) > 0): ?>
            <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Customer</th><th>Flight</th><th>Passengers</th><th>Amount</th><th>Status</th></tr></thead><tbody>
            <?php while ($booking = mysqli_fetch_assoc($recentResult)): ?>
                <tr><td><strong><?= e($booking["booking_reference"]) ?></strong></td><td><?= e($booking["passenger_name"]) ?></td><td><?= e($booking["flight_number"]) ?> <span class="muted"><?= e($booking["departure_code"]) ?> → <?= e($booking["arrival_code"]) ?></span></td><td><?= (int)$booking["passengers"] ?></td><td><?= money($booking["total_price"]) ?></td><td><span class="badge <?= $booking["booking_status"] === "Confirmed" ? "badge-success" : ($booking["booking_status"] === "Cancelled" ? "badge-danger" : "badge-warning") ?>"><?= e($booking["booking_status"]) ?></span></td></tr>
            <?php endwhile; ?>
            </tbody></table></div>
            <?php else: ?><div class="empty-state"><p class="muted">No bookings have been created yet.</p></div><?php endif; ?>
        </div>
        <p class="muted admin-data-note">Revenue is calculated from completed demo payments. It is not real airline revenue.</p>
    </div>
</div></section>
<?php include __DIR__ . "/../includes/footer.php"; ?>
