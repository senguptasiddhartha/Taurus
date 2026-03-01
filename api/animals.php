<?php
// ============================================================
// Taurus – api/animals.php
// GET    – list animals
// POST   – create registration
// DELETE – admin delete
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':    handleGet();    break;
    case 'POST':   handlePost();   break;
    case 'DELETE': handleDelete(); break;
    default:       jsonError('Method not allowed', 405);
}

// ---- GET list ----
function handleGet(): never {
    $user   = Auth::requireAuth();
    $isAdmin = in_array($user['role'], ['super_admin', 'district_officer']);

    $filters = [];
    if (!$isAdmin) $filters[] = 'worker_id=eq.' . $user['id'];
    if (!empty($_GET['breed']))    $filters[] = 'breed=eq.' . urlencode($_GET['breed']);
    if (!empty($_GET['district'])) $filters[] = 'worker_district=eq.' . urlencode($_GET['district']);
    if (!empty($_GET['date']))     $filters[] = 'created_at=gte.' . urlencode($_GET['date'] . 'T00:00:00');
    if (!empty($_GET['duplicate'])) $filters[] = 'is_duplicate=eq.true';
    if (!empty($_GET['id']))       $filters[] = 'id=eq.' . urlencode($_GET['id']);

    $q = implode('&', $filters);
    $q .= '&order=created_at.desc';

    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, (int)($_GET['limit'] ?? 20));
    $offset = ($page - 1) * $limit;
    $q .= "&limit=$limit&offset=$offset";

    $animals = Database::select('animals', $q);
    if (isset($animals['error'])) jsonError($animals['error'], 500);

    jsonSuccess($animals);
}

// ---- POST create ----
function handlePost(): never {
    $user = Auth::requireAuth();
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $breed          = sanitize($body['breed'] ?? '');
    $confidence     = (float)($body['confidence'] ?? 0);
    $top3           = $body['top3'] ?? [];
    $latitude       = (float)($body['latitude'] ?? 0);
    $longitude      = (float)($body['longitude'] ?? 0);
    $address        = sanitize($body['address'] ?? '');
    $imageBase64    = $body['image'] ?? '';
    $imageHash      = $body['image_hash'] ?? '';
    $embedding      = $body['embedding'] ?? [];

    if (!$breed) jsonError('Breed is required');

    $animalId       = generateUUID();
    $registrationId = generateRegistrationID();

    // Upload image (skip if no Supabase configured)
    $imageUrl = null;
    if ($imageBase64 && SUPABASE_URL !== 'https://YOUR_PROJECT.supabase.co') {
        $imageUrl = uploadImageToSupabase($imageBase64, $animalId);
    }

    // ---- Duplicate Detection ----
    $duplicateScore = 0.0;
    $isDuplicate    = false;
    $duplicateOf    = null;

    if (!empty($embedding)) {
        // Fetch all existing embeddings
        $existingEmbs = Database::select('embeddings', 'select=animal_id,embedding_vector');
        if (is_array($existingEmbs) && !isset($existingEmbs['error'])) {
            foreach ($existingEmbs as $emb) {
                $existing = is_array($emb['embedding_vector'])
                    ? $emb['embedding_vector']
                    : json_decode($emb['embedding_vector'], true);
                $sim = cosineSimilarity($embedding, $existing ?? []);
                if ($sim > $duplicateScore) {
                    $duplicateScore = $sim;
                    if ($sim >= SIMILARITY_THRESHOLD) {
                        $isDuplicate = true;
                        $duplicateOf = $emb['animal_id'];
                    }
                }
            }
        }
    }

    // Check exact hash duplicate
    if ($imageHash && !$isDuplicate) {
        $hashMatch = Database::selectOne('animals', 'image_hash=eq.' . urlencode($imageHash));
        if ($hashMatch && !isset($hashMatch['error'])) {
            $isDuplicate  = true;
            $duplicateScore = 1.0;
            $duplicateOf  = $hashMatch['id'];
        }
    }

    // Insert animal
    $animalData = [
        'id'               => $animalId,
        'registration_id'  => $registrationId,
        'image_url'        => $imageUrl ?? '',
        'image_hash'       => $imageHash,
        'breed'            => $breed,
        'confidence'       => $confidence,
        'top3_predictions' => json_encode($top3),
        'latitude'         => $latitude ?: null,
        'longitude'        => $longitude ?: null,
        'address'          => $address,
        'duplicate_score'  => round($duplicateScore, 4),
        'is_duplicate'     => $isDuplicate,
        'duplicate_of'     => $duplicateOf,
        'verified_status'  => 'pending',
        'worker_id'        => $user['id'],
        'worker_name'      => $user['name'],
        'worker_district'  => $user['district'],
    ];

    $result = Database::insert('animals', $animalData);
    if (isset($result['error'])) jsonError('Failed to save animal: ' . $result['error'], 500);

    // Store embedding
    if (!empty($embedding)) {
        Database::insert('embeddings', [
            'animal_id'        => $animalId,
            'embedding_vector' => json_encode($embedding),
            'image_hash'       => $imageHash,
        ]);
    }

    jsonSuccess([
        'animal_id'       => $animalId,
        'registration_id' => $registrationId,
        'is_duplicate'    => $isDuplicate,
        'duplicate_score' => round($duplicateScore * 100, 1),
        'duplicate_of'    => $duplicateOf,
        'image_url'       => $imageUrl,
    ], 201);
}

// ---- DELETE ----
function handleDelete(): never {
    Auth::requireAdmin();
    $id = $_GET['id'] ?? '';
    if (!$id) jsonError('Animal ID required');

    // Also delete embedding
    Database::delete('embeddings', 'animal_id=eq.' . $id);
    $result = Database::delete('animals', 'id=eq.' . $id);
    if (isset($result['error'])) jsonError($result['error'], 500);

    jsonSuccess(['message' => 'Animal deleted']);
}
