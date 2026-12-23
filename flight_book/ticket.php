<?php
require_once "includes/functions.php";
if(!logged_in()){set_flash("Please log in to view your ticket.","warning");redirect("account.php?action=login");}
$id=(int)($_GET["booking_id"]??0);$uid=user_id();
$sql="SELECT b.*,f.flight_number,f.departure_at,f.arrival_at,al.name airline_name,dep.code dep_code,dep.city dep_city,arr.code arr_code,arr.city arr_city
FROM bookings b JOIN flights f ON f.id=b.flight_id JOIN airlines al ON al.id=f.airline_id
JOIN airports dep ON dep.id=f.departure_airport_id JOIN airports arr ON arr.id=f.arrival_airport_id
WHERE b.id=? AND b.user_id=? AND b.booking_status='Confirmed' AND b.payment_status='Completed' LIMIT 1";
$s=mysqli_prepare($conn,$sql);mysqli_stmt_bind_param($s,"ii",$id,$uid);mysqli_stmt_execute($s);$t=stmt_row($s);mysqli_stmt_close($s);
if(!$t){set_flash("Confirmed ticket not found.","danger");redirect("my-bookings.php");}
$passengerStmt=mysqli_prepare($conn,"SELECT first_name,last_name,date_of_birth,nationality,passenger_type FROM booking_passengers WHERE booking_id=? ORDER BY id");
mysqli_stmt_bind_param($passengerStmt,"i",$id);mysqli_stmt_execute($passengerStmt);$ticketPassengers=stmt_rows($passengerStmt);mysqli_stmt_close($passengerStmt);
$pageTitle="E-ticket";include "includes/header.php";
?>
<section class="page-content"><div class="container">
<div class="ticket-card">
<div class="ticket-top"><div><a class="brand" href="index.php"><span class="brand-mark">✈</span> SkyWay</a><p class="muted">Electronic flight ticket</p></div><div style="text-align:right"><span class="badge badge-success">CONFIRMED</span><p><strong><?= e($t["booking_reference"]) ?></strong></p></div></div>
<div class="ticket-route"><div><strong><?= e($t["dep_code"]) ?></strong><b><?= e($t["dep_city"]) ?></b><span class="muted"><?= date("d M Y · H:i",strtotime($t["departure_at"])) ?></span></div><div>✈</div><div><strong><?= e($t["arr_code"]) ?></strong><b><?= e($t["arr_city"]) ?></b><span class="muted"><?= date("d M Y · H:i",strtotime($t["arrival_at"])) ?></span></div></div>
<div class="ticket-meta">
<div><span>Contact account</span><strong><?= e($t["passenger_name"]) ?></strong></div><div><span>Airline</span><strong><?= e($t["airline_name"]) ?></strong></div><div><span>Flight</span><strong><?= e($t["flight_number"]) ?></strong></div>
<div><span>Passengers</span><strong><?= (int)$t["passengers"] ?></strong></div><div><span>Booking reference</span><strong><?= e($t["booking_reference"]) ?></strong></div><div><span>Total paid</span><strong><?= money($t["total_price"]) ?></strong></div>
</div>
<h3>Travelers on this booking</h3>
<div class="table-wrap"><table><thead><tr><th>Passenger</th><th>Type</th><th>Date of birth</th><th>Nationality</th></tr></thead><tbody>
<?php foreach($ticketPassengers as $p): ?><tr><td><?= e($p["first_name"] . " " . $p["last_name"]) ?></td><td><?= e($p["passenger_type"]) ?></td><td><?= e($p["date_of_birth"]) ?></td><td><?= e($p["nationality"]) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="note">Keep this booking reference with you and carry all travel documents required for your destination.</p>
</div><p style="text-align:center"><a class="btn btn-secondary" href="my-bookings.php">Back to my bookings</a></p>
</div></section>
<?php include "includes/footer.php"; ?>