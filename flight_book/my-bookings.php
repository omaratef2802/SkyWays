<?php
require_once "includes/functions.php";
if(!logged_in()){set_flash("Please log in to view your bookings.","warning");redirect("account.php?action=login");}
$pageTitle="My bookings";$uid=user_id();
$sql="SELECT b.*,f.flight_number,f.departure_at,dep.code dep_code,arr.code arr_code FROM bookings b JOIN flights f ON f.id=b.flight_id JOIN airports dep ON dep.id=f.departure_airport_id JOIN airports arr ON arr.id=f.arrival_airport_id WHERE b.user_id=? ORDER BY b.created_at DESC";
$s=mysqli_prepare($conn,$sql);mysqli_stmt_bind_param($s,"i",$uid);mysqli_stmt_execute($s);$items=stmt_rows($s);mysqli_stmt_close($s);
include "includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>My bookings</h1><p>View your trips, payment status and tickets.</p></div></section>
<section class="page-content"><div class="container">
<?php if(!$items): ?><div class="empty-state"><div class="empty-icon">▤</div><h2>No bookings yet</h2><p class="muted">Your booked flights will appear here.</p><a class="btn" href="index.php">Find a flight</a></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Flight</th><th>Route</th><th>Departure</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($items as $b): ?><tr><td><strong><?= e($b["booking_reference"]) ?></strong></td><td><?= e($b["flight_number"]) ?></td><td><?= e($b["dep_code"]) ?> → <?= e($b["arr_code"]) ?></td><td><?= date("d M Y · H:i",strtotime($b["departure_at"])) ?></td><td><?= money($b["total_price"]) ?></td><td><span class="badge <?= $b["booking_status"]==="Confirmed"?"badge-success":($b["booking_status"]==="Cancelled"?"badge-danger":"badge-warning") ?>"><?= e($b["booking_status"]) ?></span></td><td>
<div class="actions"><?php if($b["booking_status"]==="Pending"): ?><a class="btn" href="payment.php?booking_id=<?= (int)$b["id"] ?>">Pay</a><form method="post" action="cancel-booking.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$b["id"] ?>"><button class="btn btn-danger" type="submit">Cancel</button></form><?php elseif($b["booking_status"]==="Confirmed"): ?><a class="btn btn-secondary" href="ticket.php?booking_id=<?= (int)$b["id"] ?>">Ticket</a><?php else: ?>—<?php endif; ?></div>
</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div></section><?php include "includes/footer.php"; ?>