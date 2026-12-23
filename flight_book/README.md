# FLIGHT — SkyWay Flight Booking System

A responsive flight-booking college project built with **HTML, CSS, PHP Native, MySQL and procedural MySQLi**, intended to run locally with **XAMPP**.

The frontend uses normal HTML forms and full-page PHP requests. There is **no JavaScript, no PDO, no Laravel, no Composer dependency and no separate API frontend**.

## Requirements

- XAMPP with Apache, MySQL and PHP 8.0 or newer.
- MySQLi enabled in PHP.
- OpenSSL enabled in PHP when using the secure SMTP contact form.
- phpMyAdmin (included with standard XAMPP).

## Install on XAMPP

1. Copy the project folder into XAMPP's `htdocs`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open the project, for example `http://localhost/Flights/`. The project creates a separate database named `flight_booking_v2`.
4. Open `http://localhost/phpmyadmin`, select `flight_booking_v2`, and import `database/flight_booking.sql`.
5. Reload the project. Open `http://localhost/Flights/system-check.php` to check the PHP/MySQL connection and required tables.

The project connects to MySQL on port **3309 only**. Make sure your XAMPP MySQL service is configured to use port 3309. Update the host, username or password in `config/db.php` only when your local setup differs.

**Database warning:** Importing `database/flight_booking.sql` drops and recreates the tables inside `flight_booking_v2`. That resets the demo data in this database. It does not touch the older `flight_booking` database.

## Contact form email setup

The Contact page sends messages through SMTP using native PHP sockets; it does not depend on JavaScript or an installed mail library.

1. Copy `config/mail.example.php` to `config/mail.php`.
2. Open `config/mail.php` and set your SMTP username, App Password, sender address and destination inbox.
3. For Gmail, use a Google **App Password** generated for an account with 2-Step Verification enabled. Do not use your normal Gmail password.
4. Keep `config/mail.php` private. It is excluded by `.gitignore`, so do not force-add it or paste credentials into GitHub.
5. Make sure the PHP OpenSSL extension is enabled, then submit a test message from the Contact page.

The example config uses Gmail SMTP on port 587 with STARTTLS. You can change the host, port and security mode for another SMTP provider. Local XAMPP does not send email automatically; SMTP credentials and network access are required. The contact page explains when email settings have not been configured.

## Demo administrator

- Email: `admin@flightbooking.com`
- Password: `Admin@123`

Change the demo password before using this project outside a college demonstration.

## Features

### Customer experience

- Home page with photo-led hero section and destination cards generated from real upcoming flight records.
- Search future flights by origin, destination, travel date and passenger count.
- Filter results by airline and sort by cheapest, earliest or latest departure.
- Destination pages listing scheduled flights and available seats.
- Account registration, login and logout.
- Passenger details for each traveler and transactional seat reservation.
- Simulated Card, Bank Transfer or Wallet payment; no real payment is collected.
- Booking history, cancellation of pending unpaid bookings and confirmed demo e-ticket.
- About page, contact form with SMTP email delivery and a remembered Light/Dark theme switch.

### Administration

- Dashboard totals, upcoming flight count, completed demo-payment totals and recent bookings.
- Add, edit and cancel flight schedules (cancellation is blocked while bookings are active).
- Add, edit and remove airport and airline records. Records already used by flights cannot be deleted.
- Review customer bookings and payment status.

### Design

- Navy, blue and teal visual identity.
- Responsive layout for desktop, tablet and mobile.
- All project photos are stored locally in `assets/images/`. Airport destination image paths are stored in the `airports.image_path` database column; no external image host is required.
- Theme choice is stored in a first-party cookie and works without JavaScript.

## Sample data

- 16 airports, including AUH (Abu Dhabi) and FCO (Rome).
- 9 airlines, including Etihad Airways.
- Sample flights for December 2026 and January 2027.
- The sample schedule includes AUH → FCO on 25 December 2026 for testing the earlier five-passenger search example.

## Project structure

~~~text
admin/                  Admin pages and management tools
assets/css/style.css    Shared responsive styling and themes
assets/images/         Local airplane, destination and support photos
config/db.php           MySQLi connection (port 3309)
config/mail.example.php SMTP settings template (copy to mail.php)
database/               SQL schema and sample records
includes/               Shared functions, layout and SMTP mailer
index.php               Homepage and flight search form
flights.php              Flight results, filters and sorting
destination.php         Upcoming flights by destination
about.php               About SkyWay
contact.php             Contact form and email sending
theme.php               Server-side Light/Dark mode switch
account.php             Registration and login
booking.php             Passenger information form
confirm-booking.php     Transactional booking and seat reservation
payment.php             Demo payment
my-bookings.php         Customer booking history
ticket.php              Confirmed e-ticket
system-check.php        PHP/MySQL setup checker
tests/                  Database smoke tests
~~~

## Security and demonstration notes

- Passwords use PHP `password_hash()` and `password_verify()`.
- Database writes use procedural MySQLi prepared statements.
- Forms use session CSRF tokens and output is escaped before display.
- Contact input is validated, the sender email is placed in Reply-To, and SMTP credentials stay outside the repository.
- Demo payment is a simulation only. It does not connect to a real bank, charge a card or issue an actual airline ticket.
- This project is for learning and college demonstration, not production airline operations.


## Local image handling

- Keep image files inside `assets/images/`.
- `airports.image_path` stores a relative path such as `assets/images/rome.jpg`; the actual image remains a local project file.
- When adding a new airport image, copy the image into `assets/images/` and update that airport's `image_path` in MySQL.
- Re-importing `database/flight_booking.sql` resets the demo tables and restores the sample local image paths.
