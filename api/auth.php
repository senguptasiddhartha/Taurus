<?php
// ============================================================
// Taurus – api/auth.php
// POST /api/auth.php?action=signup|login|me
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($action) {
    case 'signup': handleSignup($body); break;
    case 'login':  handleLogin($body);  break;
    case 'me':     handleMe();          break;
    default:       jsonError('Unknown action', 400);
}

// ---- Signup ----
function handleSignup(array $d): never {
    $name     = sanitize($d['name'] ?? '');
    $email    = strtolower(trim($d['email'] ?? ''));
    $password = $d['password'] ?? '';
    $district = sanitize($d['district'] ?? '');

    if (!$name || !$email || !$password)  jsonError('Name, email and password are required');
    if (!isValidEmail($email))            jsonError('Invalid email address');
    if (strlen($password) < 6)            jsonError('Password must be at least 6 characters');

    // Check duplicate email
    $existing = Database::selectOne('users', 'email=eq.' . urlencode($email));
    if ($existing && !isset($existing['error'])) jsonError('Email already registered');

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $newUserId = generateUUID(); // needed for SQLite (Supabase auto-generates via gen_random_uuid())
    $result = Database::insert('users', [
        'id'            => $newUserId,
        'name'          => $name,
        'email'         => $email,
        'password_hash' => $hash,
        'role'          => 'worker',
        'district'      => $district,
    ]);

    if (isset($result['error'])) jsonError('Registration failed: ' . $result['error'], 500);

    $user = is_array($result) && isset($result[0]) ? $result[0] : $result;
    $token = Auth::generateJWT([
        'id'       => $user['id'],
        'email'    => $user['email'],
        'name'     => $user['name'],
        'role'     => $user['role'],
        'district' => $user['district'],
    ]);

    jsonSuccess(['token' => $token, 'user' => [
        'id'       => $user['id'],
        'name'     => $user['name'],
        'email'    => $user['email'],
        'role'     => $user['role'],
        'district' => $user['district'],
    ]], 201);
}

// ---- Login ----
function handleLogin(array $d): never {
    $email    = strtolower(trim($d['email'] ?? ''));
    $password = $d['password'] ?? '';

    if (!$email || !$password) jsonError('Email and password are required');

    $user = Database::selectOne('users', 'email=eq.' . urlencode($email));
    if (!$user || isset($user['error'])) jsonError('Invalid credentials', 401);
    if ($user['is_blocked']) jsonError('Your account has been blocked. Contact admin.', 403);
    if (!password_verify($password, $user['password_hash'])) jsonError('Invalid credentials', 401);

    $token = Auth::generateJWT([
        'id'       => $user['id'],
        'email'    => $user['email'],
        'name'     => $user['name'],
        'role'     => $user['role'],
        'district' => $user['district'],
    ]);

    jsonSuccess(['token' => $token, 'user' => [
        'id'       => $user['id'],
        'name'     => $user['name'],
        'email'    => $user['email'],
        'role'     => $user['role'],
        'district' => $user['district'],
    ]]);
}

// ---- Me ----
function handleMe(): never {
    $current = Auth::requireAuth();
    $user = Database::selectOne('users', 'id=eq.' . $current['id']);
    if (!$user) jsonError('User not found', 404);

    // Get total registrations count
    $animals = Database::select('animals', 'worker_id=eq.' . $current['id'] . '&select=id');
    $total = is_array($animals) ? count($animals) : 0;

    jsonSuccess([
        'id'          => $user['id'],
        'name'        => $user['name'],
        'email'       => $user['email'],
        'role'        => $user['role'],
        'district'    => $user['district'],
        'created_at'  => $user['created_at'],
        'total_regs'  => $total,
    ]);
}
