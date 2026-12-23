<?php
require_once "includes/functions.php"; require_login();
if (admin_user()) redirect("admin/dashboard.php");
$uid = user_id(); $errors = [];
$load = mysqli_prepare($conn, "SELECT first_name, last_name, full_name, email, phone, nationality, profile_image, created_at FROM users WHERE id=? LIMIT 1"); mysqli_stmt_bind_param($load, "i", $uid); mysqli_stmt_execute($load); $profile = stmt_row($load); mysqli_stmt_close($load);
if (!$profile) { $_SESSION = []; session_destroy(); redirect("account.php?action=login"); }
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf(); $first = trim($_POST["first_name"] ?? ""); $last = trim($_POST["last_name"] ?? ""); $phone = trim($_POST["phone"] ?? ""); $nationality = trim($_POST["nationality"] ?? "");
    $currentPassword = $_POST["current_password"] ?? ""; $newPassword = $_POST["new_password"] ?? ""; $confirmPassword = $_POST["confirm_password"] ?? "";
    if ($first === "" || mb_strlen($first) > 60) $errors[] = "Enter a valid first name.";
    if ($last === "" || mb_strlen($last) > 60) $errors[] = "Enter a valid last name.";
    if (strlen($phone) > 30) $errors[] = "Phone number is too long.";
    if (strlen($nationality) > 80) $errors[] = "Nationality is too long.";
    if ($newPassword !== "" && strlen($newPassword) < 8) $errors[] = "New password must be at least 8 characters.";
    if ($newPassword !== "" && $newPassword !== $confirmPassword) $errors[] = "New password confirmation does not match.";
    if ($newPassword !== "" || $currentPassword !== "") {
        $pwStmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id=?"); mysqli_stmt_bind_param($pwStmt, "i", $uid); mysqli_stmt_execute($pwStmt); $pwRow = stmt_row($pwStmt); mysqli_stmt_close($pwStmt);
        if (!$currentPassword || !$pwRow || !password_verify($currentPassword, $pwRow["password"])) $errors[] = "Enter your current password to change it.";
    }
    $imageError = null; $newImage = save_profile_image($_FILES["profile_image"] ?? null, $imageError); if ($newImage === false) $errors[] = $imageError;
    if (!$errors) {
        $fullName = trim($first . " " . $last); $imagePath = $newImage ?: ($profile["profile_image"] ?? "");
        if ($newPassword !== "") { $hash = password_hash($newPassword, PASSWORD_DEFAULT); $stmt = mysqli_prepare($conn, "UPDATE users SET first_name=?, last_name=?, full_name=?, phone=?, nationality=?, profile_image=?, password=? WHERE id=?"); mysqli_stmt_bind_param($stmt, "sssssssi", $first, $last, $fullName, $phone, $nationality, $imagePath, $hash, $uid); }
        else { $stmt = mysqli_prepare($conn, "UPDATE users SET first_name=?, last_name=?, full_name=?, phone=?, nationality=?, profile_image=? WHERE id=?"); mysqli_stmt_bind_param($stmt, "ssssssi", $first, $last, $fullName, $phone, $nationality, $imagePath, $uid); }
        if (mysqli_stmt_execute($stmt)) { mysqli_stmt_close($stmt); if ($newImage && !empty($profile["profile_image"])) delete_profile_image($profile["profile_image"]); $_SESSION["user_name"] = $fullName; $_SESSION["user_image"] = $imagePath; set_flash("Your profile has been updated."); redirect("profile.php"); }
        mysqli_stmt_close($stmt); if ($newImage) delete_profile_image($newImage); $errors[] = "Could not update your profile. Please try again.";
    } elseif ($newImage) delete_profile_image($newImage);
    $profile["first_name"] = $first; $profile["last_name"] = $last; $profile["phone"] = $phone; $profile["nationality"] = $nationality;
}
$pageTitle = "My profile"; include "includes/header.php";
?>
<section class="page-banner"><div class="container"><span class="eyebrow">Account settings</span><h1>My profile</h1><p>Keep your contact details and traveler information up to date.</p></div></section>
<section class="page-content"><div class="container profile-layout"><aside class="user-sidebar panel"><div class="user-avatar-wrap"><img class="user-avatar" src="<?= e($profile["profile_image"] ?: "assets/images/destination-default.jpg") ?>" alt="Profile picture"></div><h2><?= e(trim(($profile["first_name"] ?? "") . " " . ($profile["last_name"] ?? "")) ?: $profile["full_name"]) ?></h2><p class="muted"><?= e($profile["email"]) ?></p><nav class="user-menu"><a href="dashboard.php">Overview</a><a class="active" href="profile.php">Edit profile</a><a href="my-bookings.php">My bookings</a></nav></aside>
<div class="panel profile-edit-panel"><h2>Personal information</h2><p class="muted">Your email address is used to sign in and cannot be changed here.</p><?php foreach ($errors as $msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><div class="field"><label>Profile picture <span class="muted">(JPG, PNG or WEBP)</span></label><input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></div>
<div class="profile-form-grid"><div class="field"><label>First name</label><input name="first_name" maxlength="60" value="<?= e($profile["first_name"] ?: strtok($profile["full_name"], " ")) ?>" required></div><div class="field"><label>Last name</label><input name="last_name" maxlength="60" value="<?= e($profile["last_name"] ?? "") ?>" required></div></div>
<div class="field"><label>Email address</label><input type="email" value="<?= e($profile["email"]) ?>" disabled></div><div class="profile-form-grid"><div class="field"><label>Phone number</label><input type="tel" name="phone" maxlength="30" value="<?= e($profile["phone"]) ?>"></div><div class="field"><label>Nationality</label><input name="nationality" maxlength="80" value="<?= e($profile["nationality"]) ?>"></div></div>
<h2 class="profile-subheading">Change password</h2><p class="muted">Leave these fields empty if you do not want to change your password.</p><div class="field"><label>Current password</label><input type="password" name="current_password" autocomplete="current-password"></div><div class="profile-form-grid"><div class="field"><label>New password</label><input type="password" name="new_password" minlength="8" autocomplete="new-password"></div><div class="field"><label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" autocomplete="new-password"></div></div>
<button class="btn" type="submit">Save changes</button> <a class="btn btn-secondary" href="dashboard.php">Cancel</a></form></div></div></section>
<?php include "includes/footer.php"; ?>
