# SkyWays — Flight Booking System

A full-featured flight booking web application built with **Native PHP, MySQL, HTML and CSS**. The project provides customer booking workflows and an administration area for managing flights, airports, airlines, bookings and payment records.

> **Academic project:** Payments are simulated for demonstration purposes. No real money is charged and no real airline ticket is issued.

## Overview

SkyWays is designed to demonstrate a complete server-rendered booking workflow, from searching available flights to confirming a reservation and viewing an e-ticket. It uses PHP forms and full-page requests, with no JavaScript frontend framework or separate API.

## Features

### Customer
- Browse destinations and upcoming flights.
- Search flights by origin, destination, travel date and passenger count.
- Filter flights by airline and sort by price or departure time.
- Register, log in and manage an account.
- Enter passenger details and reserve available seats.
- Complete a simulated payment using Card, Bank Transfer or Wallet options.
- View booking history, cancel eligible unpaid bookings and access confirmed e-tickets.
- Switch between Light and Dark themes.
- Send messages through the contact form with SMTP configuration.

### Administration
- View dashboard statistics and recent bookings.
- Add, edit and cancel flight schedules.
- Manage airports and airlines.
- Review customer bookings and payment statuses.
- Apply validation rules to protect records that are already used by flights or active bookings.

## Tech Stack

| Area | Technology |
| --- | --- |
| Backend | Native PHP |
| Database | MySQL |
| Database access | Procedural MySQLi with prepared statements |
| Frontend | HTML5, CSS3 |
| Local environment | XAMPP |
| Email | SMTP using PHP sockets |

## Project Structure

The application is located in the `flight_book/` directory.

```text
SkyWays/
├── README.md
└── flight_book/
    ├── admin/             # Admin dashboard and management pages
    ├── assets/            # CSS, images and other local assets
    ├── config/            # Database and mail configuration
    ├── database/          # SQL schema and sample data
    ├── includes/          # Shared PHP functions and layout
    ├── tests/             # Database smoke tests
    ├── index.php          # Homepage and flight search
    ├── flights.php        # Flight results, filters and sorting
    ├── booking.php        # Passenger information
    ├── confirm-booking.php
    ├── payment.php        # Demonstration payment flow
    ├── my-bookings.php
    ├── ticket.php         # Confirmed e-ticket
    └── system-check.php   # Environment and database checks
```

## Getting Started

### Requirements
- XAMPP with Apache, MySQL and PHP 8.0 or newer.
- PHP MySQLi enabled.
- PHP OpenSSL enabled if you want to use the SMTP contact form.
- phpMyAdmin (included with XAMPP).

### Installation

1. Clone this repository:
   ```bash
   git clone https://github.com/omaratef2802/SkyWays.git
   ```

2. Copy the `flight_book` folder into your XAMPP `htdocs` directory.

3. Start Apache and MySQL from XAMPP.

4. Import the SQL file:
   `flight_book/database/flight_booking.sql`
   into the `flight_booking_v2` database using phpMyAdmin.

5. Check the database connection settings in `flight_book/config/db.php`. The current project configuration uses MySQL port **3309**. Adjust it only if your local MySQL setup uses a different port.

6. Open the application in your browser:
   ```text
   http://localhost/flight_book/
   ```

7. Run the system check:
   ```text
   http://localhost/flight_book/system-check.php
   ```

> **Important:** Importing `flight_booking.sql` drops and recreates the tables in `flight_booking_v2`, resetting its demo data. Review the SQL file before importing it into any database containing data you need.

### Optional: Contact Form Email

To enable SMTP email delivery:

1. Copy `flight_book/config/mail.example.php` to `flight_book/config/mail.php`.
2. Add your SMTP settings and Gmail App Password (if using Gmail) to `mail.php`.
3. Keep `mail.php` private. It is excluded from version control; never commit email credentials or passwords.

See [the application README](flight_book/README.md) for the detailed setup guide and configuration notes.

## Security Notes

- Passwords are stored using PHP `password_hash()` and checked with `password_verify()`.
- Database writes use MySQLi prepared statements.
- Forms use session-based CSRF tokens.
- Output is escaped before being displayed.
- SMTP credentials belong in the ignored local `config/mail.php` file, not in source control.

## Demo Information

The repository includes sample airports, airlines and flight records for local testing. A demo administrator account is documented in the [application setup guide](flight_book/README.md).

## Author

**Omar Atef**

- GitHub: [@omaratef2802](https://github.com/omaratef2802)
- Portfolio: [omaratefportfolio.vercel.app](https://omaratefportfolio.vercel.app)

---

If you find an issue or have a suggestion, feel free to open a GitHub issue.
