<?php
require_once __DIR__ . "/../includes/functions.php";
require_admin();

$pageTitle = "Manage flights";
$basePrefix = "../";
$error = "";

$flightForm = [
    "id" => 0,
    "flight_number" => "",
    "airline_id" => 0,
    "departure_airport_id" => 0,
    "arrival_airport_id" => 0,
    "departure_at" => "",
    "arrival_at" => "",
    "price" => "",
    "total_seats" => 180,
    "status" => "Scheduled"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $action = $_POST["action"] ?? "";

    if ($action === "cancel") {
        $flightId = (int)($_POST["flight_id"] ?? 0);
        $countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM bookings WHERE flight_id = ? AND booking_status IN ('Pending','Confirmed')");
        mysqli_stmt_bind_param($countStmt, "i", $flightId);
        mysqli_stmt_execute($countStmt);
        $countRow = stmt_row($countStmt);
        mysqli_stmt_close($countStmt);

        if ($countRow && (int)$countRow["total"] > 0) {
            $error = "This flight has active bookings. Resolve those bookings before cancelling the flight.";
        } else {
            $cancelStmt = mysqli_prepare($conn, "UPDATE flights SET status = 'Cancelled' WHERE id = ?");
            mysqli_stmt_bind_param($cancelStmt, "i", $flightId);
            mysqli_stmt_execute($cancelStmt);
            mysqli_stmt_close($cancelStmt);
            set_flash("Flight cancelled successfully.");
            redirect("flights.php");
        }
    }

    if ($action === "save") {
        $flightForm["id"] = (int)($_POST["flight_id"] ?? 0);
        $flightForm["flight_number"] = strtoupper(trim($_POST["flight_number"] ?? ""));
        $flightForm["airline_id"] = (int)($_POST["airline_id"] ?? 0);
        $flightForm["departure_airport_id"] = (int)($_POST["departure_airport_id"] ?? 0);
        $flightForm["arrival_airport_id"] = (int)($_POST["arrival_airport_id"] ?? 0);
        $flightForm["departure_at"] = trim($_POST["departure_at"] ?? "");
        $flightForm["arrival_at"] = trim($_POST["arrival_at"] ?? "");
        $flightForm["price"] = (float)($_POST["price"] ?? 0);
        $flightForm["total_seats"] = (int)($_POST["total_seats"] ?? 0);
        $flightForm["status"] = $_POST["status"] ?? "Scheduled";

        if ($flightForm["flight_number"] === "" || $flightForm["airline_id"] < 1 ||
            $flightForm["departure_airport_id"] < 1 || $flightForm["arrival_airport_id"] < 1 ||
            $flightForm["departure_airport_id"] === $flightForm["arrival_airport_id"] ||
            !$flightForm["departure_at"] || !$flightForm["arrival_at"] ||
            strtotime($flightForm["arrival_at"]) <= strtotime($flightForm["departure_at"]) ||
            $flightForm["price"] <= 0 || $flightForm["total_seats"] < 1 ||
            !in_array($flightForm["status"], ["Scheduled", "Delayed", "Cancelled"], true)) {
            $error = "Check all flight fields. Arrival must be after departure and the two airports must be different.";
        } else {
            $reservedSeats = 0;
            if ($flightForm["id"] > 0) {
                $reservedStmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(passengers),0) AS total FROM bookings WHERE flight_id = ? AND booking_status IN ('Pending','Confirmed')");
                mysqli_stmt_bind_param($reservedStmt, "i", $flightForm["id"]);
                mysqli_stmt_execute($reservedStmt);
                $reservedRow = stmt_row($reservedStmt);
                mysqli_stmt_close($reservedStmt);
                $reservedSeats = (int)($reservedRow["total"] ?? 0);
            }

            if ($flightForm["total_seats"] < $reservedSeats) {
                $error = "Total seats cannot be lower than the number of seats already reserved.";
            } else {
                $departureAt = date("Y-m-d H:i:s", strtotime($flightForm["departure_at"]));
                $arrivalAt = date("Y-m-d H:i:s", strtotime($flightForm["arrival_at"]));
                $availableSeats = $flightForm["total_seats"] - $reservedSeats;

                if ($flightForm["id"] > 0) {
                    $saveStmt = mysqli_prepare($conn, "UPDATE flights SET flight_number=?, airline_id=?, departure_airport_id=?, arrival_airport_id=?, departure_at=?, arrival_at=?, price=?, total_seats=?, seats_available=?, status=? WHERE id=?");
                    mysqli_stmt_bind_param($saveStmt, "siiissdiisi", $flightForm["flight_number"], $flightForm["airline_id"], $flightForm["departure_airport_id"], $flightForm["arrival_airport_id"], $departureAt, $arrivalAt, $flightForm["price"], $flightForm["total_seats"], $availableSeats, $flightForm["status"], $flightForm["id"]);
                } else {
                    $saveStmt = mysqli_prepare($conn, "INSERT INTO flights (flight_number, airline_id, departure_airport_id, arrival_airport_id, departure_at, arrival_at, price, total_seats, seats_available, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($saveStmt, "siiissdiis", $flightForm["flight_number"], $flightForm["airline_id"], $flightForm["departure_airport_id"], $flightForm["arrival_airport_id"], $departureAt, $arrivalAt, $flightForm["price"], $flightForm["total_seats"], $availableSeats, $flightForm["status"]);
                }

                if (mysqli_stmt_execute($saveStmt)) {
                    mysqli_stmt_close($saveStmt);
                    set_flash($flightForm["id"] > 0 ? "Flight updated successfully." : "Flight added successfully.");
                    redirect("flights.php");
                }

                $error = "Could not save the flight. Check the flight number; it must be unique.";
                mysqli_stmt_close($saveStmt);
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" && isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];
    $editStmt = mysqli_prepare($conn, "SELECT * FROM flights WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($editStmt, "i", $editId);
    mysqli_stmt_execute($editStmt);
    $existingFlight = stmt_row($editStmt);
    mysqli_stmt_close($editStmt);

    if ($existingFlight) {
        $flightForm = $existingFlight;
        $flightForm["departure_at"] = date("Y-m-d\\TH:i", strtotime($existingFlight["departure_at"]));
        $flightForm["arrival_at"] = date("Y-m-d\\TH:i", strtotime($existingFlight["arrival_at"]));
    } else {
        $error = "The selected flight could not be found.";
    }
}

$airlines = [];
$airlineResult = mysqli_query($conn, "SELECT id, name, code FROM airlines ORDER BY name");
while ($row = mysqli_fetch_assoc($airlineResult)) $airlines[] = $row;

$airports = [];
$airportResult = mysqli_query($conn, "SELECT id, code, city FROM airports ORDER BY city");
while ($row = mysqli_fetch_assoc($airportResult)) $airports[] = $row;

$listSql = "SELECT f.*, al.name AS airline_name, dep.code AS departure_code, arr.code AS arrival_code
            FROM flights f
            INNER JOIN airlines al ON al.id = f.airline_id
            INNER JOIN airports dep ON dep.id = f.departure_airport_id
            INNER JOIN airports arr ON arr.id = f.arrival_airport_id
            ORDER BY f.departure_at DESC";
$flightResult = mysqli_query($conn, $listSql);

include __DIR__ . "/../includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>Manage flights</h1><p>Create, update and manage flight schedules.</p></div></section>
<section class="page-content"><div class="container admin-layout">
    <aside class="admin-menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="flights.php">Flights</a>
        <a href="airports.php">Airports</a>
        <a href="airlines.php">Airlines</a>
        <a href="bookings.php">Bookings</a>
    </aside>
    <div>
        <div class="panel">
            <h2><?= (int)$flightForm["id"] > 0 ? "Edit flight" : "Add a flight" ?></h2>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="flights.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="flight_id" value="<?= (int)$flightForm["id"] ?>">
                <div class="field"><label>Flight number</label><input name="flight_number" value="<?= e($flightForm["flight_number"]) ?>" required></div>
                <div class="field"><label>Airline</label><select name="airline_id" required><option value="">Choose airline</option><?php foreach ($airlines as $airline): ?><option value="<?= (int)$airline["id"] ?>" <?= (int)$flightForm["airline_id"] === (int)$airline["id"] ? "selected" : "" ?>><?= e($airline["name"]) ?> (<?= e($airline["code"]) ?>)</option><?php endforeach; ?></select></div>
                <div class="field"><label>Departure airport</label><select name="departure_airport_id" required><option value="">Choose airport</option><?php foreach ($airports as $airport): ?><option value="<?= (int)$airport["id"] ?>" <?= (int)$flightForm["departure_airport_id"] === (int)$airport["id"] ? "selected" : "" ?>><?= e($airport["city"]) ?> (<?= e($airport["code"]) ?>)</option><?php endforeach; ?></select></div>
                <div class="field"><label>Arrival airport</label><select name="arrival_airport_id" required><option value="">Choose airport</option><?php foreach ($airports as $airport): ?><option value="<?= (int)$airport["id"] ?>" <?= (int)$flightForm["arrival_airport_id"] === (int)$airport["id"] ? "selected" : "" ?>><?= e($airport["city"]) ?> (<?= e($airport["code"]) ?>)</option><?php endforeach; ?></select></div>
                <div class="field"><label>Departure date and time</label><input type="datetime-local" name="departure_at" value="<?= e($flightForm["departure_at"]) ?>" required></div>
                <div class="field"><label>Arrival date and time</label><input type="datetime-local" name="arrival_at" value="<?= e($flightForm["arrival_at"]) ?>" required></div>
                <div class="field"><label>Price (EGP)</label><input type="number" name="price" min="1" step="0.01" value="<?= e($flightForm["price"]) ?>" required></div>
                <div class="field"><label>Total seats</label><input type="number" name="total_seats" min="1" max="1000" value="<?= (int)$flightForm["total_seats"] ?>" required></div>
                <div class="field"><label>Status</label><select name="status"><option value="Scheduled" <?= $flightForm["status"] === "Scheduled" ? "selected" : "" ?>>Scheduled</option><option value="Delayed" <?= $flightForm["status"] === "Delayed" ? "selected" : "" ?>>Delayed</option><option value="Cancelled" <?= $flightForm["status"] === "Cancelled" ? "selected" : "" ?>>Cancelled</option></select></div>
                <div class="actions"><button class="btn" type="submit">Save flight</button><?php if ((int)$flightForm["id"] > 0): ?><a class="btn btn-secondary" href="flights.php">Stop editing</a><?php endif; ?></div>
            </form>
        </div>
        <br>
        <div class="section-head"><div><h2>Flight schedule</h2><p>Current schedules, prices and remaining seats.</p></div></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Flight</th><th>Airline</th><th>Route</th><th>Departure</th><th>Price</th><th>Seats</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($flight = mysqli_fetch_assoc($flightResult)): ?>
                <tr>
                    <td><strong><?= e($flight["flight_number"]) ?></strong></td>
                    <td><?= e($flight["airline_name"]) ?></td>
                    <td><?= e($flight["departure_code"]) ?> → <?= e($flight["arrival_code"]) ?></td>
                    <td><?= date("d M Y H:i", strtotime($flight["departure_at"])) ?></td>
                    <td><?= money($flight["price"]) ?></td>
                    <td><?= (int)$flight["seats_available"] ?> / <?= (int)$flight["total_seats"] ?></td>
                    <td><?= e($flight["status"]) ?></td>
                    <td><div class="actions">
                        <a class="btn btn-secondary" href="flights.php?edit=<?= (int)$flight["id"] ?>">Edit</a>
                        <?php if ($flight["status"] !== "Cancelled"): ?>
                            <form method="post" action="flights.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="flight_id" value="<?= (int)$flight["id"] ?>"><button class="btn btn-danger" type="submit">Cancel</button></form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
    </div>
</div></section>
<?php include __DIR__ . "/../includes/footer.php"; ?>