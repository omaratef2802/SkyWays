<?php
require_once "includes/functions.php";
$action = $_GET["action"] ?? "login";
if ($action === "logout") { $_SESSION = []; session_destroy(); session_start(); set_flash("You have been logged out."); redirect("index.php"); }
if (logged_in()) redirect(admin_user() ? "admin/dashboard.php" : "dashboard.php");
$errors = []; $error = ""; $email = ""; $firstName = ""; $lastName = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf(); $action = $_POST["action"] ?? "login"; $email = strtolower(trim($_POST["email"] ?? ""));
    if ($action === "register") {
        $firstName = trim($_POST["first_name"] ?? ""); $lastName = trim($_POST["last_name"] ?? "");
        $phone = trim($_POST["phone"] ?? ""); $nationality = trim($_POST["nationality"] ?? "");
        $pass = $_POST["password"] ?? ""; $confirm = $_POST["confirm_password"] ?? "";
        if ($firstName === "" || mb_strlen($firstName) > 60) $errors[] = "Enter a valid first name (maximum 60 characters).";
        if ($lastName === "" || mb_strlen($lastName) > 60) $errors[] = "Enter a valid last name (maximum 60 characters).";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email.";
        if ($phone !== "" && strlen($phone) > 30) $errors[] = "Phone number is too long.";
        if (strlen($pass) < 8) $errors[] = "Password must be at least 8 characters.";
        if ($pass !== $confirm) $errors[] = "Password confirmation does not match.";
        $imageError = null; $profileImage = save_profile_image($_FILES["profile_image"] ?? null, $imageError);
        if ($profileImage === false) $errors[] = $imageError;
        if (!$errors) {
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email=?"); mysqli_stmt_bind_param($check, "s", $email); mysqli_stmt_execute($check); $exists = stmt_row($check); mysqli_stmt_close($check);
            if ($exists) { if ($profileImage) delete_profile_image($profileImage); $errors[] = "This email already has an account."; }
            else {
                $fullName = trim($firstName . " " . $lastName); $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, first_name, last_name, email, phone, nationality, profile_image, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'customer')");
                mysqli_stmt_bind_param($stmt, "ssssssss", $fullName, $firstName, $lastName, $email, $phone, $nationality, $profileImage, $hash);
                if (mysqli_stmt_execute($stmt)) { mysqli_stmt_close($stmt); set_flash("Account created. Please log in."); redirect("account.php?action=login"); }
                if ($profileImage) delete_profile_image($profileImage); $errors[] = "Could not create the account. Please check the database setup."; mysqli_stmt_close($stmt);
            }
        } elseif ($profileImage) delete_profile_image($profileImage);
    } else {
        $pass = $_POST["password"] ?? "";
        $stmt = mysqli_prepare($conn, "SELECT id, full_name, first_name, last_name, email, password, role, profile_image FROM users WHERE email=? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email); mysqli_stmt_execute($stmt); $user = stmt_row($stmt); mysqli_stmt_close($stmt);
        if ($user && password_verify($pass, $user["password"])) {
            session_regenerate_id(true); $_SESSION["user_id"] = (int)$user["id"];
            $_SESSION["user_name"] = $user["full_name"]; $_SESSION["user_email"] = $user["email"];
            $_SESSION["user_role"] = $user["role"]; $_SESSION["user_image"] = $user["profile_image"] ?? "";
            set_flash("Welcome back, " . $user["full_name"] . "."); redirect($user["role"] === "admin" ? "admin/dashboard.php" : "dashboard.php");
        }
        $error = "Email or password is incorrect.";
    }
}
$isRegister = $action === "register"; $pageTitle = $isRegister ? "Create account" : "Log in"; include "includes/header.php";
?>
<section class="form-card"><h1><?= $isRegister ? "Create your account" : "Welcome back" ?></h1><p class="intro"><?= $isRegister ? "Join SkyWay and keep your trips in one place." : "Log in to manage your bookings." ?></p>
<?php foreach ($errors as $msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endforeach; ?><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" action="account.php?action=<?= $isRegister ? "register" : "login" ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $isRegister ? "register" : "login" ?>">
<?php if ($isRegister): ?>
<div class="profile-form-grid"><div class="field"><label>First name</label><input name="first_name" maxlength="60" value="<?= e($firstName) ?>" autocomplete="given-name" required></div><div class="field"><label>Last name</label><input name="last_name" maxlength="60" value="<?= e($lastName) ?>" autocomplete="family-name" required></div></div>
<div class="field"><label>Phone number</label><input name="phone" type="tel" maxlength="30" placeholder="+20 ..." autocomplete="tel"></div>
<div class="field"><label>Nationality</label><input name="nationality" maxlength="80" placeholder="e.g. Egyptian" autocomplete="country-name"></div>
<div class="field"><label>Profile picture <span class="muted">(optional · JPG, PNG or WEBP)</span></label><input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></div>
<?php endif; ?>
<div class="field"><label>Email address</label><input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></div>
<div class="field"><label for="account-password">Password</label><div class="password-field"><input id="account-password" type="password" name="password" minlength="<?= $isRegister ? 8 : 1 ?>" autocomplete="<?= $isRegister ? "new-password" : "current-password" ?>" required><button class="password-toggle" type="button" aria-controls="account-password" aria-label="Show password" aria-pressed="false">Show</button></div></div>
<?php if ($isRegister): ?><div class="field"><label for="account-confirm-password">Confirm password</label><div class="password-field"><input id="account-confirm-password" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required><button class="password-toggle" type="button" aria-controls="account-confirm-password" aria-label="Show password" aria-pressed="false">Show</button></div></div><?php endif; ?>
<button class="btn btn-block" type="submit"><?= $isRegister ? "Create account" : "Log in" ?></button></form>
<p class="muted"><?php if ($isRegister): ?>Already registered? <a href="account.php?action=login">Log in</a><?php else: ?>New to SkyWay? <a href="account.php?action=register">Create an account</a><?php endif; ?></p></section>
<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".password-toggle").forEach(function (toggleButton) {
        const passwordInput = document.getElementById(toggleButton.getAttribute("aria-controls"));
        if (!passwordInput) return;

        toggleButton.addEventListener("click", function () {
            const willShowPassword = passwordInput.type === "password";
            passwordInput.type = willShowPassword ? "text" : "password";
            toggleButton.textContent = willShowPassword ? "Hide" : "Show";
            toggleButton.setAttribute("aria-label", willShowPassword ? "Hide password" : "Show password");
            toggleButton.setAttribute("aria-pressed", willShowPassword ? "true" : "false");
        });
    });
});
</script>
<?php include "includes/footer.php"; ?>
