<?php
/**
 * config.php
 * Central configuration of the application.
 * Change the database credentials or AI settings here only.
 */

// ---------- Database (XAMPP defaults) ----------
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'gym_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP root has no password by default

// ---------- AI Fitness Assistant (Anthropic Claude API) ----------
// The key is read on the SERVER only and is never sent to the browser.
// Option 1 (recommended): set an environment variable ANTHROPIC_API_KEY.
// Option 2: paste your key between the quotes below (do not share it / commit it).
define('AI_API_KEY', getenv('ANTHROPIC_API_KEY') ?: '');
define('AI_MODEL', 'claude-opus-5-5');
define('AI_API_URL', 'https://api.anthropic.com/v1/messages');
define('AI_TIMEOUT_SECONDS', 90);

// ---------- General ----------
define('APP_NAME', 'Gym Management System');
define('CURRENCY', '$');
define('SESSION_TIMEOUT', 60 * 60);  // auto-logout after 60 minutes of inactivity
define('UPLOAD_DIR_COACHES', __DIR__ . '/assets/images/coaches/');

date_default_timezone_set('Asia/Beirut');

// Show errors while developing; set to false before deploying online.
define('DEBUG_MODE', true);
error_reporting(E_ALL);
ini_set('display_errors', DEBUG_MODE ? '1' : '0');
