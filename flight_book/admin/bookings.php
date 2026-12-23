<?php
require_once __DIR__ . "/../includes/functions.php";
require_admin();$pageTitle="All bookings";$basePrefix="../";
$sql="SELECT b.*,f.flight_number,dep.code dep_code,arr.code arr_code,u.full_name FROM bookings b JOIN flights f ON f.id=b.flight_id JOIN airports dep ON dep.id=f.departure_airport_id JOIN airports arr ON arr.id=f.arrival_airport_id JOIN users u ON u.id=b.user_id ORDER BY b.created_at DESC";
$results=mysqli_query($conn,$sql);include __DIR__ . "/../includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>Bookings</h1><p>Review customer reservations and payment states.</p></div></section>
<section class="page-content"><div class="container admin-layout"><aside class="admin-menu"><a href="dashboard.php">Dashboard</a><a href="flights.php">Flights</a><a href="airports.php">Airports</a><a href="airlines.php">Airlines</a><a href="bookings.php">Bookings</a></aside>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Customer</th><th>Flight</th><th>Route</th><th>Passengers</th><th>Total</th><th>Booking</th><th>Payment</th></tr></thead><tbody>
<?php while($b=mysqli_fetch_assoc($results)): ?><tr><td><strong><?= e($b["booking_reference"]) ?></strong></td><td><?= e($b["full_name"]) ?></td><td><?= e($b["flight_number"]) ?></td><td><?= e($b["dep_code"]) ?> → <?= e($b["arr_code"]) ?></td><td><?= (int)$b["passengers"] ?></td><td><?= money($b["total_price"]) ?></td><td><?= e($b["booking_status"]) ?></td><td><?= e($b["payment_status"]) ?></td></tr><?php endwhile; ?>
</tbody></table></div>
</div></section><?php include __DIR__ . "/../includes/footer.php"; ?>