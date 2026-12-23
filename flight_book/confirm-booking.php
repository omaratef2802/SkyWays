<?php
require_once "includes/functions.php";
if (!logged_in()) {
    set_flash("Please log in before booking.", "warning");
    redirect("account.php?action=login");
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") redirect("index.php");
verify_csrf();

$flightId = (int)($_POST["flight_id"] ?? 0);
$passengers = (int)($_POST["passengers"] ?? 0);
$firstNames = $_POST["first_name"] ?? [];
$lastNames = $_POST["last_name"] ?? [];
$birthDates = $_POST["date_of_birth"] ?? [];
$nationalities = $_POST["nationality"] ?? [];
$passportNumbers = $_POST["passport_number"] ?? [];
$passengerTypes = $_POST["passenger_type"] ?? [];

if ($flightId < 1 || $passengers < 1 || $passengers > 6 ||
    !is_array($firstNames) || !is_array($lastNames) || !is_array($birthDates) ||
    !is_array($nationalities) || !is_array($passportNumbers) || !is_array($passengerTypes) ||
    count($firstNames) !== $passengers || count($lastNames) !== $passengers ||
    count($birthDates) !== $passengers || count($nationalities) !== $passengers ||
    count($passportNumbers) !== $passengers || count($passengerTypes) !== $passengers) {
    set_flash("Passenger information is incomplete. Please try again.", "danger");
    redirect("index.php");
}

$passengerRows = [];
for ($i = 0; $i < $passengers; $i++) {
    $first = trim((string)$firstNames[$i]);
    $last = trim((string)$lastNames[$i]);
    $birth = trim((string)$birthDates[$i]);
    $nationality = trim((string)$nationalities[$i]);
    $passport = trim((string)$passportNumbers[$i]);
    $type = (string)$passengerTypes[$i];
    $birthObject = DateTime::createFromFormat("Y-m-d", $birth);

    if ($first === "" || $last === "" || $nationality === "" ||
        !$birthObject || $birthObject->format("Y-m-d") !== $birth ||
        $birth > date("Y-m-d") || !in_array($type, ["Adult", "Child", "Infant"], true)) {
        set_flash("Check each passenger's name, date of birth, nationality and passenger type.", "danger");
        redirect("index.php");
    }

    $passengerRows[] = [
        "first_name" => $first,
        "last_name" => $last,
        "date_of_birth" => $birth,
        "nationality" => $nationality,
        "passport_number" => $passport,
        "passenger_type" => $type
    ];
}

mysqli_begin_transaction($conn);
try {
    $flightStmt = mysqli_prepare($conn, "SELECT price, seats_available, status, departure_at FROM flights WHERE id = ? FOR UPDATE");
    if (!$flightStmt) throw new Exception("Could not read flight availability.");
    mysqli_stmt_bind_param($flightStmt, "i", $flightId);
    mysqli_stmt_execute($flightStmt);
    $flight = stmt_row($flightStmt);
    mysqli_stmt_close($flightStmt);

    if (!$flight || $flight["status"] !== "Scheduled" ||
        (int)$flight["seats_available"] < $passengers ||
        strtotime($flight["departure_at"]) <= time()) {
        throw new Exception("This flight is no longer available. Please search again.");
    }

    $userId = user_id();
    $userStmt = mysqli_prepare($conn, "SELECT full_name, email, phone FROM users WHERE id = ? LIMIT 1");
    if (!$userStmt) throw new Exception("Could not read your account details.");
    mysqli_stmt_bind_param($userStmt, "i", $userId);
    mysqli_stmt_execute($userStmt);
    $user = stmt_row($userStmt);
    mysqli_stmt_close($userStmt);
    if (!$user) throw new Exception("Your account could not be found. Please log in again.");

    $reference = new_reference();
    $total = (float)$flight["price"] * $passengers;
    $bookingStmt = mysqli_prepare($conn, "INSERT INTO bookings (booking_reference, user_id, flight_id, passenger_name, passenger_email, passenger_phone, passengers, total_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$bookingStmt) throw new Exception("Could not prepare the booking.");
    mysqli_stmt_bind_param($bookingStmt, "siisssid", $reference, $userId, $flightId, $user["full_name"], $user["email"], $user["phone"], $passengers, $total);
    if (!mysqli_stmt_execute($bookingStmt)) throw new Exception("Could not create the booking.");
    $bookingId = mysqli_insert_id($conn);
    mysqli_stmt_close($bookingStmt);

    $passengerStmt = mysqli_prepare($conn, "INSERT INTO booking_passengers (booking_id, first_name, last_name, date_of_birth, nationality, passport_number, passenger_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$passengerStmt) throw new Exception("Could not prepare passenger information.");
    foreach ($passengerRows as $passenger) {
        $first = $passenger["first_name"];
        $last = $passenger["last_name"];
        $birth = $passenger["date_of_birth"];
        $nationality = $passenger["nationality"];
        $passport = $passenger["passport_number"];
        $type = $passenger["passenger_type"];
        mysqli_stmt_bind_param($passengerStmt, "issssss", $bookingId, $first, $last, $birth, $nationality, $passport, $type);
        if (!mysqli_stmt_execute($passengerStmt)) throw new Exception("Could not save passenger details.");
    }
    mysqli_stmt_close($passengerStmt);

    $seatStmt = mysqli_prepare($conn, "UPDATE flights SET seats_available = seats_available - ? WHERE id = ?");
    if (!$seatStmt) throw new Exception("Could not prepare seat reservation.");
    mysqli_stmt_bind_param($seatStmt, "ii", $passengers, $flightId);
    if (!mysqli_stmt_execute($seatStmt)) throw new Exception("Could not reserve the seats.");
    mysqli_stmt_close($seatStmt);

    mysqli_commit($conn);
    redirect("payment.php?booking_id=" . $bookingId);
} catch (Exception $exception) {
    mysqli_rollback($conn);
    set_flash($exception->getMessage(), "danger");
    redirect("index.php");
}
?>