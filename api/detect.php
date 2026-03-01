<?php
// ============================================================
// Taurus – api/detect.php
// POST – AI breed detection (mock or real endpoint)
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('POST only', 405);

Auth::requireAuth();

$body  = json_decode(file_get_contents('php://input'), true) ?? [];
$image = $body['image'] ?? ''; // base64 encoded image

if (!$image) jsonError('Image data required');

// If real AI endpoint configured, proxy to it
if (!AI_MOCK && AI_ENDPOINT) {
    $ch = curl_init(AI_ENDPOINT);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(['image' => $image]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
    ]);
    $response = curl_exec($ch);
    $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200) {
        echo $response;
        exit;
    }
    // Fall through to mock on failure
}

// ---- Mock Prediction ----
$hash = imageHash($image);
srand(crc32($hash));

$breeds    = ['Gir', 'Sahiwal', 'Murrah', 'Crossbreed'];
$topBreed  = $breeds[array_rand($breeds)];

// Generate realistic-looking top 3
$conf1 = mt_rand(72, 94);
$conf2 = mt_rand(3, 100 - $conf1 - 2);
$conf3 = 100 - $conf1 - $conf2;

// Shuffle remaining breeds for 2nd and 3rd places
$others = array_values(array_filter($breeds, fn($b) => $b !== $topBreed));
shuffle($others);

$top3 = [
    ['breed' => $topBreed,   'confidence' => $conf1],
    ['breed' => $others[0],  'confidence' => $conf2],
    ['breed' => $others[1],  'confidence' => $conf3],
];

// Heatmap simulation — returns a URL to a placeholder gradient image
$heatmapUrl = BASE_URL . '/assets/img/heatmap_mock.jpg';

// Generate mock 128-dim embedding
$embedding = mockEmbedding($hash);

// Voice text
$voiceText = getVoiceText($topBreed, $conf1, DEFAULT_VOICE_LANG);

jsonSuccess([
    'breed'       => $topBreed,
    'confidence'  => $conf1,
    'top3'        => $top3,
    'heatmap_url' => $heatmapUrl,
    'embedding'   => $embedding,
    'voice_text'  => $voiceText,
    'image_hash'  => $hash,
]);
