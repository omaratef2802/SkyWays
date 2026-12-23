<?php
require_once "includes/functions.php";
require_once "includes/mailer.php";

$pageTitle = "Contact SkyWay";
$error = "";
$name = "";
$email = "";
$subject = "";
$message = "";
$mailConfigured = skyway_mail_is_configured();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $name = trim((string)($_POST["name"] ?? ""));
    $email = strtolower(trim((string)($_POST["email"] ?? "")));
    $subject = trim((string)($_POST["subject"] ?? ""));
    $message = trim((string)($_POST["message"] ?? ""));
    $honeypot = trim((string)($_POST["website"] ?? ""));

    if ($honeypot !== "") {
        set_flash("Thank you. Your message has been received.", "success");
        redirect("contact.php");
    }

    if (isset($_SESSION["contact_sent_at"]) && time() - (int)$_SESSION["contact_sent_at"] < 30) {
        $error = "Please wait a little before sending another message.";
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $error = "Enter your name (2 to 100 characters).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address so the team can reply.";
    } elseif (strlen($subject) < 3 || strlen($subject) > 120) {
        $error = "The subject must be between 3 and 120 characters.";
    } elseif (strlen($message) < 10 || strlen($message) > 5000) {
        $error = "Your message must be between 10 and 5,000 characters.";
    } elseif (!$mailConfigured) {
        $error = "Email delivery has not been configured yet. Please ask the site administrator to set up the SMTP account.";
    } else {
        try {
            skyway_send_contact_email($name, $email, $subject, $message);
            $_SESSION["contact_sent_at"] = time();
            set_flash("Your message was sent successfully. Thank you for contacting SkyWay.", "success");
            redirect("contact.php");
        } catch (Throwable $exception) {
            error_log("SkyWay contact mail error: " . $exception->getMessage());
            $error = "We could not send your message right now. Please check the SMTP setup or try again later.";
        }
    }
}

include "includes/header.php";
?>
<section class="page-banner"><div class="container"><span class="eyebrow">We would love to hear from you</span><h1>Let's talk about your next trip.</h1><p>Send a question, share feedback or ask for help with the demo booking experience.</p></div></section>
<section class="page-content">
    <div class="container contact-layout">
        <div class="contact-aside">
            <span class="eyebrow eyebrow-dark">Get in touch</span>
            <h2>A real message, not just a button.</h2>
            <p>Use the form and your message will be sent to the support inbox configured for this SkyWay installation.</p>
            <div class="contact-detail"><span class="contact-detail-icon">✉</span><div><strong>Email support</strong><span>Sent securely through the configured SMTP account.</span></div></div>
            <div class="contact-detail"><span class="contact-detail-icon">⌖</span><div><strong>Project support</strong><span>Questions about sample flights, demo bookings and the college project.</span></div></div>
            <div class="contact-photo"><img src="assets/images/support-team.jpg" alt="A team working together" loading="lazy"></div>
        </div>
        <div class="form-card contact-form-card">
            <h2>Send us a message</h2>
            <p class="intro">We will use your email address if a reply is needed.</p>
            <?php if (!$mailConfigured): ?><div class="alert alert-warning">The form is ready, but email delivery needs SMTP credentials. Follow the mail setup in the project README or ask the administrator.</div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="contact.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="contact-trap" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="field"><label for="contact_name">Your name</label><input id="contact_name" name="name" value="<?= e($name) ?>" maxlength="100" required></div>
                <div class="field"><label for="contact_email">Email address</label><input id="contact_email" type="email" name="email" value="<?= e($email) ?>" maxlength="160" required></div>
                <div class="field"><label for="contact_subject">Subject</label><input id="contact_subject" name="subject" value="<?= e($subject) ?>" maxlength="120" required></div>
                <div class="field"><label for="contact_message">Message</label><textarea id="contact_message" name="message" rows="6" maxlength="5000" required><?= e($message) ?></textarea></div>
                <button class="btn btn-block" type="submit">Send message <span>→</span></button>
                <p class="form-footnote">Please do not include passwords, payment card details or sensitive personal information.</p>
            </form>
        </div>
    </div>
</section>
<?php include "includes/footer.php"; ?>
