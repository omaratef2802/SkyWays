# User Profile Setup

For an existing `flight_booking_v2` database, import `profile_migration.sql` once in phpMyAdmin. It adds `first_name`, `last_name`, `nationality`, and `profile_image` without dropping users or bookings, and derives the split names from existing `full_name` values.

For a brand-new database, import the updated `flight_booking.sql` instead.

Uploaded profile photos are validated as JPG, PNG, or WEBP, limited to 3 MB, assigned a random filename, and saved under `assets/images/users/`. Only the relative file path is stored in `users.profile_image`. Passwords remain hashed; card details are not part of the profile.
