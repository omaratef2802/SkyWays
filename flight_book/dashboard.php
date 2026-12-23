<?php
require_once "includes/functions.php"; require_login();
if (admin_user()) redirect("admin/dashboard.php");
$pageTitle = "My dashboard"; $uid = user_id();
$userStmt = mysqli_prepare($conn, "SELECT first_name, last_name, full_name, email, phone, nationality, profile_image, created_at FROM users WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($userStmt, "i", $uid); mysqli_stmt_execute($userStmt); $profile = stmt_row($userStmt); mysqli_stmt_close($userStmt);
if (!$profile) { $_SESSION = []; session_destroy(); redirect("account.php?action=login"); }
$recentSql = "SELECT b.id, b.booking_reference, b.passengers, b.total_price, b.booking_status, b.payment_status, b.created_at, f.flight_number, f.departure_at, dep.code AS dep_code, dep.city AS dep_city, arr.code AS arr_code, arr.city AS arr_city, al.name AS airline_name FROM bookings b INNER JOIN flights f ON f.id=b.flight_id INNER JOIN airports dep ON dep.id=f.departure_airport_id INNER JOIN airports arr ON arr.id=f.arrival_airport_id INNER JOIN airlines al ON al.id=f.airline_id WHERE b.user_id=? ORDER BY b.created_at DESC LIMIT 4";
$recentStmt = mysqli_prepare($conn, $recentSql); mysqli_stmt_bind_param($recentStmt, "i", $uid); mysqli_stmt_execute($recentStmt); $recentTrips = stmt_rows($recentStmt); mysqli_stmt_close($recentStmt);
$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM bookings WHERE user_id=?"); mysqli_stmt_bind_param($countStmt, "i", $uid); mysqli_stmt_execute($countStmt); $bookingCount = (int)(stmt_row($countStmt)["total"] ?? 0); mysqli_stmt_close($countStmt);
$avatar = $profile["profile_image"] ?: "assets/images/users/default-avatar.svg";
include "includes/header.php";
?>
<section class="page-banner"><div class="container"><span class="eyebrow">Your travel space</span><h1>Welcome, <?= e($profile["first_name"] ?: $profile["full_name"]) ?></h1><p>Manage your personal details and keep track of your SkyWay journeys.</p></div></section>
<section class="page-content"><div class="container user-dashboard">
    <aside class="user-sidebar panel">
        <div class="user-avatar-wrap"><img class="user-avatar" src="<?= e($avatar) ?>" alt="Profile picture" onerror="this.src='assets/images/destination-default.jpg'"></div>
        <h2><?= e(trim(($profile["first_name"] ?? "") . " " . ($profile["last_name"] ?? "")) ?: $profile["full_name"]) ?></h2>
        <p class="muted"><?= e($profile["email"]) ?></p>
        <span class="badge badge-success">Traveler account</span>
        <nav class="user-menu"><a class="active" href="dashboard.php">Overview</a><a href="profile.php">Edit profile</a><a href="my-bookings.php">My bookings</a><a href="account.php?action=logout">Log out</a></nav>
    </aside>
    <div class="user-dashboard-main">
        <div class="stats-grid user-stats"><div class="stat-card"><span>Total bookings</span><strong><?= $bookingCount ?></strong><small>Your reservations</small></div><div class="stat-card"><span>Account since</span><strong class="date-stat"><?= date("M Y", strtotime($profile["created_at"])) ?></strong><small>SkyWay member</small></div></div>
        <section class="panel recent-panel"><div class="section-head"><div><h2>Recent trips</h2><p>Your four latest bookings.</p></div><a class="text-link" href="my-bookings.php">View all →</a></div>
        <?php if (!$recentTrips): ?><div class="empty-state"><div class="empty-icon">✈</div><h3>No trips yet</h3><p class="muted">Your latest bookings will appear here once you book a flight.</p><a class="btn" href="index.php">Find a flight</a></div>
        <?php else: ?><div class="recent-trips-list"><?php foreach ($recentTrips as $trip): ?><article class="recent-trip"><div class="recent-trip-top"><div><span class="airline-pill"><?= e($trip["flight_number"]) ?></span><strong><?= e($trip["airline_name"]) ?></strong></div><span class="badge <?= $trip["booking_status"] === "Confirmed" ? "badge-success" : ($trip["booking_status"] === "Cancelled" ? "badge-danger" : "badge-warning") ?>"><?= e($trip["booking_status"]) ?></span></div><div class="recent-trip-route"><div><strong><?= e($trip["dep_code"]) ?></strong><span><?= e($trip["dep_city"]) ?></span></div><span class="route-line"></span><div><strong><?= e($trip["arr_code"]) ?></strong><span><?= e($trip["arr_city"]) ?></span></div></div><div class="recent-trip-bottom"><span><?= date("d M Y · H:i", strtotime($trip["departure_at"])) ?></span><span><?= (int)$trip["passengers"] ?> passenger(s)</span><strong><?= money($trip["total_price"]) ?></strong></div><div class="recent-trip-actions"><span class="muted">Ref: <?= e($trip["booking_reference"]) ?> · Payment: <?= e($trip["payment_status"]) ?></span><?php if ($trip["booking_status"] === "Confirmed"): ?><a class="text-link" href="ticket.php?booking_id=<?= (int)$trip["id"] ?>">View ticket →</a><?php elseif ($trip["booking_status"] === "Pending"): ?><a class="text-link" href="payment.php?booking_id=<?= (int)$trip["id"] ?>">Complete payment →</a><?php endif; ?></div></article><?php endforeach; ?></div><?php endif; ?>
        </section>
    </div>
</div></section>
<?php include "includes/footer.php"; ?>
