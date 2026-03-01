<?php
// ============================================================
// Taurus – includes/functions.php
// Utility functions
// ============================================================

require_once __DIR__ . '/../config/config.php';

// ---- JSON response helpers ----
function jsonSuccess(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}
function jsonError(string $msg, int $code = 400): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

// ---- UUID v4 ----
function generateUUID(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// ---- Registration ID: Taurus-2024-XXXXXX ----
function generateRegistrationID(string $prefix = REG_ID_PREFIX): string {
    $year = date('Y');
    $rand = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    return "{$prefix}-{$year}-{$rand}";
}

// ---- Image: compress base64 & upload to Supabase Storage ----
function uploadImageToSupabase(string $base64Data, string $animalId): ?string {
    // Strip data URI prefix if present
    if (preg_match('/^data:image\/\w+;base64,/', $base64Data)) {
        $base64Data = preg_replace('/^data:image\/\w+;base64,/', '', $base64Data);
    }

    $imageData = base64_decode($base64Data);
    if (!$imageData) return null;

    $filename  = $animalId . '_' . time() . '.jpg';
    $uploadUrl = SUPABASE_URL . '/storage/v1/object/animal-images/' . $filename;

    $ch = curl_init($uploadUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $imageData,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . SUPABASE_KEY,
            'Authorization: Bearer ' . SUPABASE_KEY,
            'Content-Type: image/jpeg',
            'Content-Length: ' . strlen($imageData),
        ],
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 || $code === 200) {
        return SUPABASE_URL . '/storage/v1/object/public/animal-images/' . $filename;
    }
    return null;
}

// ---- Compute image hash (for duplicate detection) ----
function imageHash(string $base64Data): string {
    if (preg_match('/^data:image\/\w+;base64,/', $base64Data)) {
        $base64Data = preg_replace('/^data:image\/\w+;base64,/', '', $base64Data);
    }
    return hash('sha256', $base64Data);
}

// ---- Cosine similarity between two float arrays ----
function cosineSimilarity(array $a, array $b): float {
    $dot = 0.0; $normA = 0.0; $normB = 0.0;
    $len = min(count($a), count($b));
    for ($i = 0; $i < $len; $i++) {
        $dot   += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }
    $denom = sqrt($normA) * sqrt($normB);
    return $denom > 0 ? $dot / $denom : 0.0;
}

// ---- Sanitize user input ----
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// ---- Validate email ----
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// ---- Format confidence for display ----
function formatConfidence(float $val): string {
    return number_format($val, 1) . '%';
}

// ---- Get client IP ----
function getClientIP(): string {
    return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// ---- Breed label in Hindi ----
function breedHindi(string $breed): string {
    return match(strtolower($breed)) {
        'gir'       => 'Gir',
        'sahiwal'   => 'Sahiwal',
        'murrah'    => 'Murrah',
        'crossbreed'=> 'Crossbreed (Sankara)',
        default     => $breed,
    };
}

// ---- Voice text template ----
function getVoiceText(string $breed, float $confidence, string $lang = 'hi-IN'): string {
    $hindiBreed = breedHindi($breed);
    $conf = round($confidence);
    if ($lang === 'hi-IN') {
        return "Yeh {$hindiBreed} nasl ki gaay hai. Vishwas star {$conf} pratishat hai.";
    }
    return "This animal has been identified as a {$breed} breed with {$conf} percent confidence.";
}

// ---- Mock embedding generator (128-dim) ----
function mockEmbedding(string $seed = ''): array {
    srand(crc32($seed ?: uniqid()));
    $vec = [];
    for ($i = 0; $i < 128; $i++) {
        $vec[] = round((mt_rand(-1000, 1000) / 1000), 6);
    }
    // Normalize
    $norm = sqrt(array_sum(array_map(fn($v) => $v * $v, $vec)));
    return array_map(fn($v) => $norm > 0 ? round($v / $norm, 6) : 0, $vec);
}
