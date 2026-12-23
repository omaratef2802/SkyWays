<?php
require_once "includes/functions.php";
if (!logged_in()) {
    set_flash("Log in to continue.", "warning");
    redirect("account.php?action=login");
}

$bookingId = (int)($_POST["booking_id"] ?? $_GET["booking_id"] ?? 0);
$uid = user_id();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $method = (string)($_POST["payment_method"] ?? "");
    $paymentResult = "success";
    $error = "";

    if (!in_array($method, ["Card", "Bank Transfer", "Wallet"], true)) {
        $error = "Please choose a valid payment method.";
    } elseif ($method === "Card") {
        $cardholder = trim((string)($_POST["cardholder"] ?? ""));
        $cardNumber = preg_replace('/\D+/', '', (string)($_POST["card_number"] ?? ""));
        $expiry = trim((string)($_POST["expiry"] ?? ""));
        $cvv = trim((string)($_POST["cvv"] ?? ""));

        if ($cardholder === "" || !preg_match('/^[0-9]{13,19}$/', $cardNumber) ||
            !preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $expiry) ||
            !preg_match('/^[0-9]{3,4}$/', $cvv)) {
            $error = "Enter a valid cardholder name, card number, expiry date and CVV.";
        } else {
            [$month, $year] = array_map('intval', explode('/', $expiry));
            $year += 2000;
            $now = new DateTimeImmutable('first day of this month');
            $expiryDate = DateTimeImmutable::createFromFormat('!Y-n-d', $year . '-' . $month . '-01');
            if (!$expiryDate || $expiryDate < $now) {
                $error = "This card has expired. Please use a valid test expiry date.";
            } elseif ($cardNumber === "4242424242424242") {
                $paymentResult = "success";
            } elseif ($cardNumber === "4000000000000002") {
                $paymentResult = "failed";
            } else {
                $error = "This demo accepts test cards only. Use the test card shown on this page; do not enter a real card.";
            }
        }
    } elseif ($method === "Bank Transfer") {
        $reference = strtoupper(trim((string)($_POST["bank_reference"] ?? "")));
        if (!preg_match('/^[A-Z0-9-]{6,24}$/', $reference)) {
            $error = "Enter a demo bank transfer reference (6–24 letters or numbers).";
        }
    } elseif ($method === "Wallet") {
        $walletPhone = preg_replace('/\D+/', '', (string)($_POST["wallet_phone"] ?? ""));
        $walletOtp = trim((string)($_POST["wallet_otp"] ?? ""));
        if (!preg_match('/^[0-9]{10,15}$/', $walletPhone) || $walletOtp !== "123456") {
            $error = "Enter a valid demo wallet number and the demo OTP 123456.";
        }
    }

    if ($error !== "") {
        set_flash($error, "danger");
        redirect("payment.php?booking_id=" . $bookingId);
    }

    mysqli_begin_transaction($conn);
    try {
        $s = mysqli_prepare($conn, "SELECT id, flight_id, passengers, booking_status, payment_status FROM bookings WHERE id=? AND user_id=? FOR UPDATE");
        if (!$s) throw new Exception("Could not verify this booking.");
        mysqli_stmt_bind_param($s, "ii", $bookingId, $uid);
        mysqli_stmt_execute($s);
        $b = stmt_row($s);
        mysqli_stmt_close($s);
        if (!$b || $b["booking_status"] !== "Pending" || $b["payment_status"] !== "Pending") {
            throw new Exception("This booking cannot be paid again.");
        }

        $paymentStatus = $paymentResult === "success" ? "Completed" : "Failed";
        $bookingStatus = $paymentResult === "success" ? "Confirmed" : "Cancelled";
        $transactionReference = "DEMO-" . strtoupper(bin2hex(random_bytes(5)));
        $p = mysqli_prepare($conn, "INSERT INTO payments(booking_id,payment_method,transaction_reference,amount,payment_status) SELECT id,?,?,total_price,? FROM bookings WHERE id=?");
        if (!$p) throw new Exception("Could not prepare the demo payment record.");
        mysqli_stmt_bind_param($p, "sssi", $method, $transactionReference, $paymentStatus, $bookingId);
        if (!mysqli_stmt_execute($p)) throw new Exception("Could not save the demo payment result.");
        mysqli_stmt_close($p);

        $up = mysqli_prepare($conn, "UPDATE bookings SET booking_status=?,payment_status=? WHERE id=?");
        if (!$up) throw new Exception("Could not update the booking status.");
        mysqli_stmt_bind_param($up, "ssi", $bookingStatus, $paymentStatus, $bookingId);
        if (!mysqli_stmt_execute($up)) throw new Exception("Could not update the booking status.");
        mysqli_stmt_close($up);

        if ($paymentResult === "failed") {
            $restore = mysqli_prepare($conn, "UPDATE flights SET seats_available=seats_available+? WHERE id=?");
            if (!$restore) throw new Exception("Could not release the reserved seats.");
            mysqli_stmt_bind_param($restore, "ii", $b["passengers"], $b["flight_id"]);
            if (!mysqli_stmt_execute($restore)) throw new Exception("Could not release the reserved seats.");
            mysqli_stmt_close($restore);
        }

        mysqli_commit($conn);
        set_flash(
            $paymentResult === "success" ? "Demo payment successful. Your booking is confirmed. No money was charged." : "The demo test card was declined. The booking was cancelled and the seats were released.",
            $paymentResult === "success" ? "success" : "warning"
        );
        redirect("my-bookings.php");
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_flash($ex->getMessage(), "danger");
        redirect("my-bookings.php");
    }
}

$sql = "SELECT b.*,f.flight_number,f.departure_at,dep.code dep_code,arr.code arr_code FROM bookings b JOIN flights f ON f.id=b.flight_id JOIN airports dep ON dep.id=f.departure_airport_id JOIN airports arr ON arr.id=f.arrival_airport_id WHERE b.id=? AND b.user_id=? LIMIT 1";
$s = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($s, "ii", $bookingId, $uid);
mysqli_stmt_execute($s);
$booking = stmt_row($s);
mysqli_stmt_close($s);
if (!$booking || $booking["booking_status"] !== "Pending" || $booking["payment_status"] !== "Pending") {
    set_flash("Pending booking not found.", "danger");
    redirect("my-bookings.php");
}

$pageTitle = "Demo payment";
include "includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>Complete your payment</h1><p>Secure-looking demo checkout · No real payment will be taken.</p></div></section>
<section class="page-content"><div class="container content-grid">
    <div class="panel">
        <h2>Payment details</h2>
        <div class="note">College project simulation only. Use the test details below. Never enter real card or bank information. No card number or CVV is saved.</div>
        <form method="post" action="payment.php" id="demoPaymentForm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="booking_id" value="<?= (int)$booking["id"] ?>">
            <div class="field"><label for="payment_method">Payment method</label><select name="payment_method" id="payment_method" required><option value="Card">Credit / Debit Card</option><option value="Bank Transfer">Bank Transfer</option><option value="Wallet">Mobile Wallet</option></select></div>

            <div id="cardFields">
                <div class="field"><label for="cardholder">Cardholder name</label><input id="cardholder" name="cardholder" autocomplete="cc-name" maxlength="100" placeholder="Name on card"></div>
                <div class="field"><label for="card_number">Card number</label><input id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="4242 4242 4242 4242"></div>
                <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                    <div class="field"><label for="expiry">Expiry date (MM/YY)</label><input id="expiry" name="expiry" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="12/29"></div>
                    <div class="field"><label for="cvv">CVV</label><input id="cvv" name="cvv" inputmode="numeric" autocomplete="off" maxlength="4" placeholder="123"></div>
                </div>
                <div class="note"><strong>Demo success card:</strong> 4242 4242 4242 4242<br><strong>Demo declined card:</strong> 4000 0000 0000 0002<br>Use any future expiry date and any 3-digit CVV. These are test values only.</div>
            </div>

            <div id="bankFields" hidden>
                <div class="field"><label for="bank_reference">Demo transfer reference</label><input id="bank_reference" name="bank_reference" maxlength="24" placeholder="BANK123456"></div>
                <div class="note">Enter any 6–24 character demo reference. No bank transfer is made.</div>
            </div>

            <div id="walletFields" hidden>
                <div class="field"><label for="wallet_phone">Wallet phone number</label><input id="wallet_phone" name="wallet_phone" inputmode="numeric" maxlength="15" placeholder="01012345678"></div>
                <div class="field"><label for="wallet_otp">Demo OTP</label><input id="wallet_otp" name="wallet_otp" inputmode="numeric" maxlength="6" placeholder="123456"></div>
                <div class="note">Use demo OTP <strong>123456</strong>. No wallet transaction is made.</div>
            </div>
            <p><button class="btn btn-block" type="submit" id="payButton">Confirm &amp; Pay <?= money($booking["total_price"]) ?></button></p>
        </form>
    </div>
    <aside class="panel"><h2>Booking summary</h2><div class="summary-row"><span>Reference</span><strong><?= e($booking["booking_reference"]) ?></strong></div><div class="summary-row"><span>Flight</span><strong><?= e($booking["flight_number"]) ?></strong></div><div class="summary-row"><span>Route</span><strong><?= e($booking["dep_code"]) ?> → <?= e($booking["arr_code"]) ?></strong></div><div class="summary-row"><span>Departure</span><strong><?= date("d M Y · H:i", strtotime($booking["departure_at"])) ?></strong></div><div class="summary-row"><strong>Total</strong><strong><?= money($booking["total_price"]) ?></strong></div><div class="note">This is a simulated payment. Your bank, card and wallet will not be contacted.</div></aside>
</div></section>
<script>
(function () {
    const method = document.getElementById('payment_method');
    const card = document.getElementById('cardFields');
    const bank = document.getElementById('bankFields');
    const wallet = document.getElementById('walletFields');
    const cardInputs = card.querySelectorAll('input');
    const bankInputs = bank.querySelectorAll('input');
    const walletInputs = wallet.querySelectorAll('input');

    function toggleFields() {
        const value = method.value;
        card.hidden = value !== 'Card';
        bank.hidden = value !== 'Bank Transfer';
        wallet.hidden = value !== 'Wallet';
        cardInputs.forEach(input => input.required = value === 'Card');
        bankInputs.forEach(input => input.required = value === 'Bank Transfer');
        walletInputs.forEach(input => input.required = value === 'Wallet');
    }
    method.addEventListener('change', toggleFields);
    toggleFields();

    const number = document.getElementById('card_number');
    number.addEventListener('input', function () {
        const digits = this.value.replace(/\D/g, '').slice(0, 16);
        this.value = digits.replace(/(.{4})/g, '$1 ').trim();
    });
    const expiry = document.getElementById('expiry');
    expiry.addEventListener('input', function () {
        const digits = this.value.replace(/\D/g, '').slice(0, 4);
        this.value = digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
    });
})();
</script>
<?php include "includes/footer.php"; ?>
