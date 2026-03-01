<?php
// ============================================================
// Taurus – api/workers.php
// GET   – list workers with stats (admin)
// PATCH – block/activate worker (admin)
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':   handleGet();   break;
    case 'PATCH': handlePatch(); break;
    default:      jsonError('Method not allowed', 405);
}

function handleGet(): never {
    Auth::requireAdmin();

    $workers = Database::select('users', 'role=eq.worker&order=created_at.desc');
    if (isset($workers['error'])) jsonError($workers['error'], 500);

    // Enrich with registration stats
    foreach ($workers as &$w) {
        $reg = Database::select('animals', 'worker_id=eq.' . $w['id'] . '&select=id,is_duplicate');
        $total = is_array($reg) ? count($reg) : 0;
        $dups  = is_array($reg) ? count(array_filter($reg, fn($r) => $r['is_duplicate'])) : 0;
        $w['total_registrations'] = $total;
        $w['duplicate_flags']     = $dups;
        unset($w['password_hash']); // never expose
    }

    jsonSuccess($workers);
}

function handlePatch(): never {
    Auth::requireAdmin();
    $id   = $_GET['id'] ?? '';
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (!$id) jsonError('Worker ID required');

    $allowed = ['is_blocked', 'district'];
    $update  = [];
    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) $update[$field] = $body[$field];
    }

    if (empty($update)) jsonError('Nothing to update');

    $result = Database::update('users', $update, 'id=eq.' . $id);
    if (isset($result['error'])) jsonError($result['error'], 500);

    jsonSuccess(['message' => 'Worker updated']);
}
