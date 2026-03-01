<?php
// ============================================================
// Taurus – National Livestock Intelligence Infrastructure
// config/config.php – Application-wide constants
// ============================================================

// --- Supabase ---
// Replace these with your actual Supabase project credentials
// Supabase credentials (currently unreachable – app auto-uses SQLite)
// Uncomment + fix URL once your Supabase project is confirmed active
// define('SUPABASE_URL', 'https://gvdammnanhxclgikdteq.supabase.co');
// define('SUPABASE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Imd2ZGFtbm5hbmh4Y2xnaWtkdGVxIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzIyMTE5MjcsImV4cCI6MjA4Nzc4NzkyN30.FWy3k7tidaBv1TFfjGq7ah40kGXQbJinxLDpOU_O7gg');

// LOCAL SQLite mode (active now – works fully offline)
define('SUPABASE_URL', 'https://YOUR_PROJECT.supabase.co');
define('SUPABASE_KEY', 'YOUR_ANON_KEY');

// --- JWT ---
define('JWT_SECRET', 'taurus_jwt_super_secret_key_2024_change_this');
define('JWT_EXPIRY', 86400); // 24 hours in seconds

// --- App ---
define('APP_NAME', 'Taurus – Pashu AI');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/pashuai');

// --- AI ---
// Set to empty string to use the built-in mock endpoint
define('AI_ENDPOINT', ''); // e.g. 'http://localhost:8000/predict'
define('AI_MOCK', true);   // true = use mock_predict.php

// --- Duplicate Detection ---
define('SIMILARITY_THRESHOLD', 0.90); // default 90%

// --- Uploads ---
define('MAX_IMAGE_SIZE_MB', 5);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// --- Registration ID ---
define('REG_ID_PREFIX', 'Taurus');

// --- Voice ---
define('DEFAULT_VOICE_LANG', 'hi-IN'); // hi-IN or en-US

// --- Error reporting (disable on production) ---
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- CORS (needed for fetch from PHP pages) ---
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
