<?php
require_once "includes/functions.php";
if (!logged_in()) {
    set_flash("Please log in before booking.", "warning");
    redirect("account.php?action=login");
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") redirect("index.php");
verify_csrf();

$flightId = (int)($_POST["flight_id"] ?? 0);
$passengers = (int)($_POST["passengers"] ?? 1);
if ($flightId < 1 || $passengers < 1 || $passengers > 6) {
    set_flash("Invalid booking details.", "danger");
    redirect("index.php");
}

$sql = "SELECT f.id, f.flight_number, f.departure_at, f.arrival_at, f.price, f.seats_available, f.status,
               al.name AS airline_name, al.code AS airline_code,
               dep.city AS departure_city, dep.code AS departure_code,
               arr.city AS arrival_city, arr.code AS arrival_code
        FROM flights f
        INNER JOIN airlines al ON al.id = f.airline_id
        INNER JOIN airports dep ON dep.id = f.departure_airport_id
        INNER JOIN airports arr ON arr.id = f.arrival_airport_id
        WHERE f.id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $flightId);
mysqli_stmt_execute($stmt);
$flight = stmt_row($stmt);
mysqli_stmt_close($stmt);

if (!$flight || $flight["status"] !== "Scheduled" || (int)$flight["seats_available"] < $passengers || strtotime($flight["departure_at"]) <= time()) {
    set_flash("This flight is no longer available for the selected passenger count.", "warning");
    redirect("index.php");
}

$pageTitle = "Passenger details";
include "includes/header.php";
?>
<section class="page-banner">
    <div class="container">
        <h1>Passenger details</h1>
        <p>Enter the details exactly as they appear on each travel document.</p>
    </div>
</section>
<section class="page-content">
    <div class="container content-grid">
        <div class="panel">
            <h2>Traveler information</h2>
            <form action="confirm-booking.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="flight_id" value="<?= (int)$flight["id"] ?>">
                <input type="hidden" name="passengers" value="<?= $passengers ?>">
                <?php for ($i = 0; $i < $passengers; $i++): ?>
                    <div class="passenger-block">
                        <h3>Passenger <?= $i + 1 ?></h3>
                        <div class="field">
                            <label>Passenger type</label>
                            <select name="passenger_type[]" required>
                                <option value="Adult">Adult</option>
                                <option value="Child">Child</option>
                                <option value="Infant">Infant</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>First name</label>
                            <input name="first_name[]" maxlength="80" required>
                        </div>
                        <div class="field">
                            <label>Last name</label>
                            <input name="last_name[]" maxlength="80" required>
                        </div>
                        <div class="field">
                            <label>Date of birth</label>
                            <input type="date" name="date_of_birth[]" max="<?= date("Y-m-d") ?>" required>
                        </div>
                        <div class="field">
                            <label>Nationality</label>
                            <input name="nationality[]" maxlength="80" required>
                        </div>
                        <div class="field">
                            <label>Passport number (optional for demo)</label>
                            <input name="passport_number[]" maxlength="40">
                        </div>
                    </div>
                <?php endfor; ?>
                <div class="note">Your booking contact email and phone number will be taken from your account profile.</div>
                <p><button class="btn btn-block" type="submit">Review and continue to payment</button></p>
            </form>
        </div>
        <aside class="panel">
            <h2>Trip summary</h2>
            <div class="airline">
                <div class="airline-mark"><?= e($flight["airline_code"]) ?></div>
                <div><strong><?= e($flight["airline_name"]) ?></strong><span class="muted"><?= e($flight["flight_number"]) ?></span></div>
            </div>
            <div class="ticket-route">
                <div><strong><?= e($flight["departure_code"]) ?></strong><span><?= e($flight["departure_city"]) ?></span><span class="muted"><?= date("d M Y · H:i", strtotime($flight["departure_at"])) ?></span></div>
                <div>✈</div>
                <div><strong><?= e($flight["arrival_code"]) ?></strong><span><?= e($flight["arrival_city"]) ?></span><span class="muted"><?= date("d M Y · H:i", strtotime($flight["arrival_at"])) ?></span></div>
            </div>
            <div class="summary-row"><span>Passengers</span><strong><?= $passengers ?></strong></div>
            <div class="summary-row"><span>Price each</span><strong><?= money($flight["price"]) ?></strong></div>
            <div class="summary-row"><strong>Total</strong><strong><?= money($flight["price"] * $passengers) ?></strong></div>
        </aside>
    </div>
</section>
<?php include "includes/footer.php"; ?>