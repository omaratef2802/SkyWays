<?php
require_once "includes/functions.php";
if (!logged_in()) {
    set_flash("Please log in to manage your bookings.", "warning");
    redirect("account.php?action=login");
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") redirect("my-bookings.php");
verify_csrf();

$bookingId = (int)($_POST["booking_id"] ?? 0);
$userId = user_id();
mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "SELECT flight_id, passengers, booking_status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE");
    if (!$stmt) throw new Exception("Could not find this booking.");
    mysqli_stmt_bind_param($stmt, "ii", $bookingId, $userId);
    mysqli_stmt_execute($stmt);
    $booking = stmt_row($stmt);
    mysqli_stmt_close($stmt);

    if (!$booking || $booking["booking_status"] !== "Pending") {
        throw new Exception("Only unpaid pending bookings can be cancelled.");
    }

    $updateBooking = mysqli_prepare($conn, "UPDATE bookings SET booking_status = 'Cancelled' WHERE id = ?");
    mysqli_stmt_bind_param($updateBooking, "i", $bookingId);
    if (!mysqli_stmt_execute($updateBooking)) throw new Exception("Could not cancel the booking.");
    mysqli_stmt_close($updateBooking);

    $restoreSeats = mysqli_prepare($conn, "UPDATE flights SET seats_available = seats_available + ? WHERE id = ?");
    mysqli_stmt_bind_param($restoreSeats, "ii", $booking["passengers"], $booking["flight_id"]);
    if (!mysqli_stmt_execute($restoreSeats)) throw new Exception("Could not release the reserved seats.");
    mysqli_stmt_close($restoreSeats);

    mysqli_commit($conn);
    set_flash("Your pending booking was cancelled and the seats were released.");
} catch (Exception $exception) {
    mysqli_rollback($conn);
    set_flash($exception->getMessage(), "danger");
}

redirect("my-bookings.php");
?>