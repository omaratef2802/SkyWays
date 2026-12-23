<?php
/*
 * Copy this file to config/mail.php and enter your own SMTP details.
 * For Gmail, use a Google App Password (not your normal account password).
 * Keep config/mail.php private and never commit real credentials.
 */
return [
    "host" => "smtp.gmail.com",
    "port" => 587,
    "security" => "tls",
    "username" => "your-gmail@gmail.com",
    "password" => "your-16-character-app-password",
    "from_email" => "your-gmail@gmail.com",
    "from_name" => "SkyWay Website",
    "to_email" => "your-inbox@example.com",
    "timeout" => 15
];
