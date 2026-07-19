-- Run once on existing databases (XAMPP / production) before using Driver Mode without interval refresh.
ALTER TABLE users
    ADD COLUMN driver_live_sharing TINYINT(1) NOT NULL DEFAULT 0
    AFTER is_active;
