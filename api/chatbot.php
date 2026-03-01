<?php
// ============================================================
// Taurus – api/chatbot.php
// LIA – Livestock Intelligence Assistant (Backend)
// Intent-based NLP + Knowledge Base + DB queries
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('POST only', 405);

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$message = trim($body['message'] ?? '');
if (!$message) jsonError('Message is required');

// Authenticate (chatbot requires login)
$user = Auth::requireAuth();
$role = $user['role'] ?? 'worker';

// ---- BREED KNOWLEDGE BASE ----
$breedDB = [
    'gir' => [
        'name' => 'Gir',
        'origin' => 'Gir forest, Gujarat, India',
        'type' => 'Dairy / Dual-purpose',
        'characteristics' => 'Distinctive rounded forehead (bulging), long pendulous ears, curvy horns. Coat is red/white spotted.',
        'milk_yield' => '6–10 liters/day (avg), up to 15L in best cows',
        'special_traits' => 'Heat tolerant, tick resistant, highly fertile, sacred in Indian culture. Exported to Brazil where Gir crossbreeds are popular.',
        'weight' => '350–550 kg',
        'gestation' => '~285 days',
    ],
    'sahiwal' => [
        'name' => 'Sahiwal',
        'origin' => 'Montgomery district (now Pakistan), widely found in Punjab, India',
        'type' => 'Dairy',
        'characteristics' => 'Reddish-brown coat, heavy build, loose and thick skin with short horns. Droopy ears.',
        'milk_yield' => '8–16 liters/day, one of the best milking Zebu breeds',
        'special_traits' => 'Excellent heat tolerance, disease resistant, docile temperament. Widely used for crossbreeding programs globally.',
        'weight' => '350–500 kg',
        'gestation' => '~280 days',
    ],
    'murrah' => [
        'name' => 'Murrah',
        'origin' => 'Haryana and Punjab, India',
        'type' => 'Buffalo – Dairy',
        'characteristics' => 'Jet black coat, tightly curled horns, massive body. Known as the "Black Gold" of India.',
        'milk_yield' => '10–16 liters/day, highest among all buffalo breeds',
        'special_traits' => 'Superior milk fat content (7-8%), jet black skin, adaptable to various climates. Exported to many countries for dairy improvement.',
        'weight' => '450–700 kg',
        'gestation' => '~310 days',
    ],
    'crossbreed' => [
        'name' => 'Crossbreed (HF × Indigenous)',
        'origin' => 'India – crossbreeding programs with Holstein Friesian, Jersey, etc.',
        'type' => 'Dairy',
        'characteristics' => 'Mixed patterns – often black/white (HF cross) or fawn (Jersey cross). Medium to large build.',
        'milk_yield' => '12–20 liters/day depending on genetics',
        'special_traits' => 'Combines high yield of exotic breeds with heat tolerance of indigenous breeds. Widely promoted under National Dairy Plan.',
        'weight' => '400–600 kg',
        'gestation' => '~280 days',
    ],
    'tharparkar' => [
        'name' => 'Tharparkar',
        'origin' => 'Thar Desert, Rajasthan and Sindh region',
        'type' => 'Dual-purpose (Milk & Draft)',
        'characteristics' => 'White/grey coat, medium-sized, upward curving lyre-shaped horns.',
        'milk_yield' => '5–8 liters/day',
        'special_traits' => 'Extremely drought tolerant, thrives in arid conditions, good draught animal.',
        'weight' => '300–450 kg',
        'gestation' => '~280 days',
    ],
    'red sindhi' => [
        'name' => 'Red Sindhi',
        'origin' => 'Sindh province (now Pakistan), popular in India',
        'type' => 'Dairy',
        'characteristics' => 'Deep red/dark brown coat, compact body, small curved horns.',
        'milk_yield' => '6–8 liters/day',
        'special_traits' => 'Outstanding heat and tick resistance, adaptable to tropical climates. Used extensively in crossbreeding.',
        'weight' => '300–400 kg',
        'gestation' => '~280 days',
    ],
];

// ---- VACCINATION SCHEDULES ----
$vaccineSchedule = [
    'FMD' => ['name' => 'Foot-and-Mouth Disease (FMD)', 'interval_months' => 6, 'description' => 'Mandatory for all cattle and buffalo. Given every 6 months.'],
    'HS' => ['name' => 'Haemorrhagic Septicaemia (HS)', 'interval_months' => 12, 'description' => 'Annual vaccine, typically before monsoon season (May–June).'],
    'BQ' => ['name' => 'Black Quarter (BQ)', 'interval_months' => 12, 'description' => 'Annual vaccine for young cattle (6 months – 2 years). Given before monsoon.'],
    'Brucellosis' => ['name' => 'Brucellosis', 'interval_months' => 0, 'description' => 'One-time vaccination for female calves between 4–8 months of age.'],
    'Anthrax' => ['name' => 'Anthrax', 'interval_months' => 12, 'description' => 'Annual vaccination in endemic areas.'],
    'Theileriosis' => ['name' => 'Theileriosis', 'interval_months' => 0, 'description' => 'Single dose vaccine for crossbred cattle in tick-prone areas.'],
];

// ---- REGISTRATION GUIDANCE ----
$registrationGuide = [
    'steps' => [
        '1. Open the Register Animal page from the bottom navigation',
        '2. Capture a clear photo using the camera or upload from gallery',
        '3. Ensure the image shows the full body of the animal in good lighting',
        '4. Click "Detect Breed" — the AI will identify top 3 possible breeds',
        '5. Review the breed prediction and confidence score',
        '6. View the Grad-CAM heatmap to understand which features the AI used',
        '7. Click "Proceed" to go to the confirmation page',
        '8. GPS location is auto-captured — verify it looks correct',
        '9. The system checks for duplicates using image embeddings',
        '10. Click "Confirm & Register" to save the animal record',
    ],
    'image_tips' => [
        'Take photo in natural daylight, avoid flash',
        'Capture full body including horns and hump',
        'Avoid shadows covering key features',
        'Keep camera steady – avoid blurry images',
        'Minimum recommended resolution: 640×480 pixels',
        'If confidence < 70%, consider retaking the photo',
    ],
    'crossbreed_tips' => [
        'For crossbreeds, capture both left and right side photos if possible',
        'Note the parent breeds if known to the owner',
        'Crossbreed is detected when no single indigenous breed matches with high confidence',
        'You can manually override the breed in the confirmation step if needed',
    ],
    'min_confidence' => 'The system recommends ≥70% confidence for auto-classification, but registrations with lower confidence are still saved with a manual review flag.',
];

// ---- APP SUPPORT FAQ ----
$appSupport = [
    'dark_mode' => 'To enable Dark Mode: Click the 🌙 moon icon in the top-right corner of any page. Your preference is saved automatically.',
    'language' => 'To change voice language: Go to Profile → Preferences → Voice Language. Select Hindi (हिंदी) or English. The setting persists across sessions.',
    'sync' => 'If the app isn\'t syncing: 1) Check your internet connection. 2) Try refreshing the page. 3) If using SQLite (offline mode), data is stored locally and will sync when Supabase is connected.',
    'camera' => 'If camera isn\'t working: 1) Allow camera permission when prompted. 2) Use HTTPS or localhost only (camera requires secure context). 3) Try the "Upload Image" button as an alternative.',
    'logout' => 'To logout: Go to your Profile page and click "Sign Out" at the bottom. Or click the Logout button in the top navigation bar.',
    'password' => 'To change password: Go to Profile → Change Password section. Enter your current password and the new password twice.',
];

// ============================================================
// INTENT DETECTION (keyword-based NLP)
// ============================================================

function detectIntent(string $msg): array {
    $msg = strtolower($msg);
    $words = explode(' ', $msg);
    
    // Breed queries
    $breedNames = ['gir','sahiwal','murrah','crossbreed','tharparkar','red sindhi','buffalo','cow','cattle'];
    $breedKeywords = ['breed','what is','tell me about','characteristics','milk yield','origin','difference','compare','vs','versus','information','details'];
    $hasBrand = false;
    $matchedBreed = null;
    foreach ($breedNames as $b) {
        if (str_contains($msg, $b)) { $hasBrand = true; $matchedBreed = $b; break; }
    }
    foreach ($breedKeywords as $bk) {
        if (str_contains($msg, $bk) && $hasBrand) return ['intent' => 'breed_info', 'breed' => $matchedBreed];
    }
    if ($hasBrand && (str_contains($msg, '?') || count($words) < 6)) return ['intent' => 'breed_info', 'breed' => $matchedBreed];
    
    // Compare breeds
    if ((str_contains($msg, 'difference') || str_contains($msg, 'compare') || str_contains($msg, 'vs') || str_contains($msg, 'versus')) && $hasBrand) {
        $breeds = [];
        foreach ($breedNames as $b) { if (str_contains($msg, $b)) $breeds[] = $b; }
        if (count($breeds) >= 2) return ['intent' => 'breed_compare', 'breeds' => array_slice($breeds, 0, 2)];
    }
    
    // Vaccination
    $vaccineWords = ['vaccine','vaccination','vaccinated','vaccinate','fmd','dose','due','overdue','immunize','immunization','schedule','jab','hs','bq','anthrax','brucellosis'];
    foreach ($vaccineWords as $vw) {
        if (str_contains($msg, $vw)) return ['intent' => 'vaccination'];
    }
    
    // Duplicate
    $dupWords = ['duplicate','flagged','similar','similarity','why flagged','duplicate warning','same animal','match'];
    foreach ($dupWords as $dw) {
        if (str_contains($msg, $dw)) return ['intent' => 'duplicate_explain'];
    }
    
    // Registration guidance
    $regWords = ['register','registration','how to register','how do i register','steps','guide','image quality','confidence','minimum','capture','photo tip','register crossbreed','low quality'];
    foreach ($regWords as $rw) {
        if (str_contains($msg, $rw)) return ['intent' => 'registration_guide'];
    }
    
    // Admin analytics
    $adminWords = ['how many','count','total','statistics','stats','registered today','this week','this month','analytics','trend','district','overdue count'];
    foreach ($adminWords as $aw) {
        if (str_contains($msg, $aw)) return ['intent' => 'admin_analytics'];
    }
    
    // App support
    $supportWords = ['dark mode','light mode','theme','sync','syncing','language','change language','camera','not working','problem','help','logout','log out','sign out','password','change password','how to'];
    foreach ($supportWords as $sw) {
        if (str_contains($msg, $sw)) return ['intent' => 'app_support'];
    }
    
    // Greeting
    $greetWords = ['hello','hi','hey','good morning','good evening','namaste','help me','what can you do'];
    foreach ($greetWords as $gw) {
        if (str_contains($msg, $gw)) return ['intent' => 'greeting'];
    }
    
    return ['intent' => 'unknown'];
}

// ============================================================
// RESPONSE GENERATION
// ============================================================

$intentData = detectIntent($message);
$intent = $intentData['intent'];

switch ($intent) {

    case 'greeting':
        $name = $user['name'] ?? 'there';
        $roleLabel = ($role === 'super_admin' || $role === 'district_officer') ? 'Admin' : 'Field Worker';
        jsonSuccess([
            'type' => 'text',
            'message' => "Namaste, {$name}! 🙏\n\nI'm **LIA** — your Livestock Intelligence Assistant.\n\nHere's what I can help you with:\n\n🐄 **Breed Information** — Ask about any breed\n💉 **Vaccination Schedules** — Check vaccine due dates\n📝 **Registration Help** — Step-by-step guidance\n⚠️ **Duplicate Alerts** — Understand flagged records\n⚙️ **App Support** — Dark mode, camera, language\n" . ($roleLabel === 'Admin' ? "📊 **Analytics** — Query registration stats\n" : '') . "\nJust type your question!",
        ]);
        break;

    case 'breed_info':
        $breed = $intentData['breed'] ?? '';
        if ($breed === 'buffalo') $breed = 'murrah';
        if ($breed === 'cow' || $breed === 'cattle') {
            jsonSuccess([
                'type' => 'card_list',
                'title' => '🐄 Available Breed Information',
                'message' => "I have detailed info on these breeds. Ask about any specific one!",
                'cards' => array_map(fn($b) => ['title' => $b['name'], 'subtitle' => $b['type'] . ' • ' . $b['origin']], $breedDB),
            ]);
            break;
        }
        $info = $breedDB[$breed] ?? null;
        if (!$info) {
            jsonSuccess(['type' => 'text', 'message' => "I don't have detailed information about \"$breed\" yet. I know about: **Gir, Sahiwal, Murrah, Crossbreed, Tharparkar, and Red Sindhi**. Ask me about any of these!"]);
            break;
        }
        jsonSuccess([
            'type' => 'breed_card',
            'breed' => $info,
            'message' => "Here's everything I know about **{$info['name']}**:",
        ]);
        break;

    case 'breed_compare':
        $b1 = $breedDB[$intentData['breeds'][0]] ?? null;
        $b2 = $breedDB[$intentData['breeds'][1]] ?? null;
        if (!$b1 || !$b2) {
            jsonSuccess(['type' => 'text', 'message' => "I couldn't find details for both breeds. Available breeds: Gir, Sahiwal, Murrah, Crossbreed, Tharparkar, Red Sindhi."]);
            break;
        }
        jsonSuccess([
            'type' => 'comparison_table',
            'message' => "Here's a comparison of **{$b1['name']}** vs **{$b2['name']}**:",
            'breeds' => [$b1, $b2],
        ]);
        break;

    case 'vaccination':
        jsonSuccess([
            'type' => 'vaccine_schedule',
            'message' => "Here are the standard vaccination schedules for livestock in India:",
            'vaccines' => $vaccineSchedule,
        ]);
        break;

    case 'duplicate_explain':
        // Fetch recent duplicates for this user
        $filter = 'is_duplicate=eq.true&limit=3&order=created_at.desc';
        if ($role === 'worker') $filter .= '&worker_id=eq.' . $user['id'];
        $dups = Database::select('animals', $filter);
        $dupList = is_array($dups) && !isset($dups['error']) ? $dups : [];

        $explanation = "**How Duplicate Detection Works:**\n\n" .
            "When you register an animal, the AI creates a **128-dimensional embedding** (a mathematical fingerprint) of the image.\n\n" .
            "This embedding is compared against all previously registered animals using **cosine similarity**.\n\n" .
            "📊 **Threshold:** If similarity > **90%**, the animal is flagged as a potential duplicate.\n\n" .
            "⚠️ This doesn't mean it IS a duplicate — just that the images look very similar. An admin will review flagged entries.\n\n";

        if (!empty($dupList)) {
            $explanation .= "**Your Recent Flags:**\n";
            foreach ($dupList as $d) {
                $score = round(($d['duplicate_score'] ?? 0) * 100, 1);
                $explanation .= "• `{$d['registration_id']}` — {$d['breed']}, {$score}% similarity\n";
            }
        }

        jsonSuccess([
            'type' => 'text',
            'message' => $explanation,
        ]);
        break;

    case 'registration_guide':
        $msg = strtolower($message);
        if (str_contains($msg, 'crossbreed')) {
            jsonSuccess([
                'type' => 'steps',
                'title' => '🐄 Registering a Crossbreed',
                'message' => "Here's how to register a crossbreed animal:",
                'items' => $registrationGuide['crossbreed_tips'],
            ]);
        } elseif (str_contains($msg, 'image') || str_contains($msg, 'photo') || str_contains($msg, 'quality') || str_contains($msg, 'capture')) {
            jsonSuccess([
                'type' => 'steps',
                'title' => '📸 Image Capture Tips',
                'message' => "Follow these tips for the best AI detection results:",
                'items' => $registrationGuide['image_tips'],
            ]);
        } elseif (str_contains($msg, 'confidence') || str_contains($msg, 'minimum')) {
            jsonSuccess([
                'type' => 'text',
                'message' => "**Minimum Confidence:**\n\n" . $registrationGuide['min_confidence'],
            ]);
        } else {
            jsonSuccess([
                'type' => 'steps',
                'title' => '📝 How to Register an Animal',
                'message' => "Follow these steps to register a new animal:",
                'items' => $registrationGuide['steps'],
            ]);
        }
        break;

    case 'admin_analytics':
        if ($role !== 'super_admin' && $role !== 'district_officer') {
            jsonSuccess(['type' => 'text', 'message' => "🔒 **Access Restricted**\n\nAnalytics queries are available for admin users only. If you need statistics, please contact your district officer."]);
            break;
        }
        // Fetch real stats
        $allAnimals = Database::select('animals', 'limit=500');
        $allAnimals = is_array($allAnimals) && !isset($allAnimals['error']) ? $allAnimals : [];
        $workers = Database::select('users', 'role=eq.worker');
        $workers = is_array($workers) && !isset($workers['error']) ? $workers : [];

        $total = count($allAnimals);
        $dups = count(array_filter($allAnimals, fn($a) => !empty($a['is_duplicate'])));
        $pending = count(array_filter($allAnimals, fn($a) => ($a['verified_status'] ?? '') === 'pending'));
        $today = date('Y-m-d');
        $todayCount = count(array_filter($allAnimals, fn($a) => str_starts_with($a['created_at'] ?? '', $today)));

        // Breed breakdown
        $breedCounts = [];
        foreach ($allAnimals as $a) {
            $b = $a['breed'] ?? 'Unknown';
            $breedCounts[$b] = ($breedCounts[$b] ?? 0) + 1;
        }

        // District breakdown
        $distCounts = [];
        foreach ($allAnimals as $a) {
            $d = $a['worker_district'] ?? 'Unknown';
            $distCounts[$d] = ($distCounts[$d] ?? 0) + 1;
        }
        arsort($distCounts);

        $statsMsg = "📊 **System Analytics**\n\n" .
            "🐄 **Total Animals:** {$total}\n" .
            "📅 **Registered Today:** {$todayCount}\n" .
            "⚠️ **Duplicate Flags:** {$dups}\n" .
            "⏳ **Pending Verification:** {$pending}\n" .
            "👷 **Field Workers:** " . count($workers) . "\n\n";

        if (!empty($breedCounts)) {
            $statsMsg .= "**Breed Breakdown:**\n";
            foreach ($breedCounts as $breed => $cnt) {
                $statsMsg .= "• {$breed}: **{$cnt}** registrations\n";
            }
        }

        if (!empty($distCounts)) {
            $statsMsg .= "\n**Top Districts:**\n";
            foreach (array_slice($distCounts, 0, 5, true) as $dist => $cnt) {
                $statsMsg .= "• {$dist}: **{$cnt}** animals\n";
            }
        }

        jsonSuccess([
            'type' => 'analytics',
            'message' => $statsMsg,
            'stats' => [
                'total' => $total,
                'today' => $todayCount,
                'duplicates' => $dups,
                'pending' => $pending,
                'workers' => count($workers),
                'breeds' => $breedCounts,
                'districts' => $distCounts,
            ],
        ]);
        break;

    case 'app_support':
        $msg = strtolower($message);
        $answer = "I can help with that! ";
        if (str_contains($msg, 'dark') || str_contains($msg, 'light') || str_contains($msg, 'theme')) {
            $answer .= $appSupport['dark_mode'];
        } elseif (str_contains($msg, 'language') || str_contains($msg, 'hindi') || str_contains($msg, 'english')) {
            $answer .= $appSupport['language'];
        } elseif (str_contains($msg, 'sync')) {
            $answer .= $appSupport['sync'];
        } elseif (str_contains($msg, 'camera') || str_contains($msg, 'not working')) {
            $answer .= $appSupport['camera'];
        } elseif (str_contains($msg, 'logout') || str_contains($msg, 'log out') || str_contains($msg, 'sign out')) {
            $answer .= $appSupport['logout'];
        } elseif (str_contains($msg, 'password')) {
            $answer .= $appSupport['password'];
        } else {
            $answer = "Here's what I can help with:\n\n" .
                "🌙 **Dark Mode** — \"How to enable dark mode?\"\n" .
                "🔊 **Language** — \"How to change language?\"\n" .
                "📷 **Camera** — \"Camera not working\"\n" .
                "🔄 **Sync** — \"App not syncing\"\n" .
                "🚪 **Logout** — \"How to logout?\"\n" .
                "🔒 **Password** — \"How to change password?\"";
        }
        jsonSuccess(['type' => 'text', 'message' => $answer]);
        break;

    default:
        jsonSuccess([
            'type' => 'text',
            'message' => "I'm not sure I understand that. Here are some things I can help with:\n\n" .
                "🐄 **\"What is Gir breed?\"**\n" .
                "💉 **\"Vaccination schedule\"**\n" .
                "📝 **\"How to register an animal?\"**\n" .
                "⚠️ **\"Why is this flagged duplicate?\"**\n" .
                "⚙️ **\"How to enable dark mode?\"**\n" .
                ($role === 'super_admin' || $role === 'district_officer' ? "📊 **\"How many animals registered today?\"**\n" : '') .
                "\nTry asking in a different way, or type **\"help\"** for more options.",
        ]);
}
