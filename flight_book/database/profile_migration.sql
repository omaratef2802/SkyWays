-- Safe, non-destructive migration for an existing flight_booking_v2 database.
USE flight_booking_v2;

ALTER TABLE users
    ADD COLUMN first_name VARCHAR(60) DEFAULT NULL AFTER full_name,
    ADD COLUMN last_name VARCHAR(60) DEFAULT NULL AFTER first_name,
    ADD COLUMN nationality VARCHAR(80) DEFAULT NULL AFTER phone,
    ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL AFTER nationality;

-- Preserve existing account names and populate the new split-name fields.
UPDATE users
SET first_name = SUBSTRING_INDEX(TRIM(full_name), ' ', 1),
    last_name = CASE
        WHEN INSTR(TRIM(full_name), ' ') > 0
        THEN TRIM(SUBSTRING(TRIM(full_name), INSTR(TRIM(full_name), ' ') + 1))
        ELSE ''
    END
WHERE first_name IS NULL OR last_name IS NULL;
