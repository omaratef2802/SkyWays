<?php
require_once "includes/functions.php";
$id = (int)($_GET["id"] ?? 0);
$passengers = (int)($_GET["passengers"] ?? 1);
if ($passengers < 1 || $passengers > 6) $passengers = 1;

$sql = "SELECT f.*, al.name airline_name, al.code airline_code,
               dep.city departure_city, dep.code departure_code,
               arr.city arrival_city, arr.code arrival_code
        FROM flights f
        JOIN airlines al ON al.id = f.airline_id
        JOIN airports dep ON dep.id = f.departure_airport_id
        JOIN airports arr ON arr.id = f.arrival_airport_id
        WHERE f.id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$flight = stmt_row($stmt);
mysqli_stmt_close($stmt);

if (!$flight) {
    set_flash("Flight not found.", "danger");
    redirect("index.php");
}

$pageTitle = "Flight details";
include "includes/header.php";
$pricePerPassenger = (float)$flight["price"];
$availableSeats = (int)$flight["seats_available"];
$flightUnavailable = $flight["status"] !== "Scheduled" || $availableSeats < $passengers || strtotime($flight["departure_at"]) <= time();
?>
<section class="page-banner">
    <div class="container">
        <h1>Flight details</h1>
        <p>Review your route and fare before booking.</p>
    </div>
</section>

<section class="page-content">
    <div class="container content-grid">
        <div class="panel">
            <div class="airline">
                <div class="airline-mark"><?= e($flight["airline_code"]) ?></div>
                <div>
                    <strong><?= e($flight["airline_name"]) ?></strong>
                    <span class="muted"><?= e($flight["flight_number"]) ?></span>
                </div>
            </div>

            <div class="ticket-route">
                <div>
                    <strong><?= e($flight["departure_code"]) ?></strong>
                    <b><?= e($flight["departure_city"]) ?></b>
                    <span class="muted"><?= date("d M Y · H:i", strtotime($flight["departure_at"])) ?></span>
                </div>
                <div>✈</div>
                <div>
                    <strong><?= e($flight["arrival_code"]) ?></strong>
                    <b><?= e($flight["arrival_city"]) ?></b>
                    <span class="muted"><?= date("d M Y · H:i", strtotime($flight["arrival_at"])) ?></span>
                </div>
            </div>

            <div class="summary-row">
                <span class="muted">Status</span>
                <strong><?= e($flight["status"]) ?></strong>
            </div>
            <div class="summary-row">
                <span class="muted">Available seats</span>
                <strong><?= $availableSeats ?></strong>
            </div>
        </div>

        <aside class="panel">
            <h2>Fare summary</h2>
            <div class="summary-row">
                <span>Price per passenger</span>
                <strong><?= money($pricePerPassenger) ?></strong>
            </div>
            <div class="summary-row">
                <span>Passengers</span>
                <strong id="passenger-count"><?= $passengers ?></strong>
            </div>
            <div class="summary-row">
                <strong>Total</strong>
                <strong id="fare-total" data-price="<?= e(number_format($pricePerPassenger, 2, ".", "")) ?>"><?= money($pricePerPassenger * $passengers) ?></strong>
            </div>

            <?php if ($flightUnavailable): ?>
                <p class="alert alert-warning">This flight is not available for the selected passenger count.</p>
            <?php else: ?>
                <form action="booking.php" method="post" id="booking-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="flight_id" value="<?= (int)$flight["id"] ?>">
                    <div class="field">
                        <label for="passengers">Passengers</label>
                        <select name="passengers" id="passengers">
                            <?php for ($i = 1; $i <= min(6, $availableSeats); $i++): ?>
                                <option value="<?= $i ?>" <?= $i === $passengers ? "selected" : "" ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button class="btn btn-block" type="submit">Continue to booking</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const passengerSelect = document.getElementById("passengers");
    const passengerCount = document.getElementById("passenger-count");
    const totalElement = document.getElementById("fare-total");

    if (!passengerSelect || !passengerCount || !totalElement) return;

    const pricePerPassenger = Number(totalElement.dataset.price);

    function updateFare() {
        const passengerNumber = Number(passengerSelect.value);
        const total = pricePerPassenger * passengerNumber;

        passengerCount.textContent = passengerNumber;
        totalElement.textContent = "EGP " + total.toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    passengerSelect.addEventListener("change", updateFare);
    updateFare();
});
</script>

<?php include "includes/footer.php"; ?>
