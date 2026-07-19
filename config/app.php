<?php
declare(strict_types=1);

/**
 * Application-level configuration.
 * For production, move secrets to environment variables.
 */
define('APP_NAME', 'AI-Based Smart Courier');
define('APP_URL', 'http://localhost/Smart Courier');
define('APP_TIMEZONE', 'Asia/Colombo');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'smart_courier_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('GEMINI_API_KEY', 'your-api-key');
define('STRIPE_SECRET_KEY', 'your-stripe-key');

define('ENABLE_GEMINI', true);
define('ENABLE_STRIPE', true);

define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_USERNAME', 'youremail@gmail.com');
define('MAIL_PASSWORD', 'app-password');
define('MAIL_FROM_EMAIL', 'youremail@gmail.com');
define('MAIL_FROM_NAME', 'Smart Courier Contact Desk');
define('MAIL_CONTACT_RECEIVER', 'youremail@gmail.com');

date_default_timezone_set(APP_TIMEZONE);
