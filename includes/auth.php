<?php
// ============================================================
// Taurus – includes/auth.php
// JWT helpers + middleware guards
// ============================================================

require_once __DIR__ . '/../config/config.php';

class Auth {

    // ---- JWT Encode (HS256) ----
    public static function generateJWT(array $payload): string {
        $header = self::base64url(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRY;
        $body   = self::base64url(json_encode($payload));
        $sig    = self::base64url(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
        return "$header.$body.$sig";
    }

    // ---- JWT Decode & Validate ----
    public static function validateJWT(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $sig] = $parts;
        $expectedSig = self::base64url(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));

        if (!hash_equals($expectedSig, $sig)) return null;

        $data = json_decode(self::base64urlDecode($payload), true);
        if (!$data || $data['exp'] < time()) return null;

        return $data;
    }

    // ---- Require Auth (API middleware) ----
    public static function requireAuth(): array {
        $token = self::getBearerToken();
        if (!$token) self::unauthorized('No token provided');

        $user = self::validateJWT($token);
        if (!$user) self::unauthorized('Invalid or expired token');

        return $user;
    }

    // ---- Require Admin ----
    public static function requireAdmin(): array {
        $user = self::requireAuth();
        if (!in_array($user['role'], ['super_admin', 'district_officer'])) {
            self::forbidden('Admin access required');
        }
        return $user;
    }

    // ---- Require Super Admin ----
    public static function requireSuperAdmin(): array {
        $user = self::requireAuth();
        if ($user['role'] !== 'super_admin') {
            self::forbidden('Super admin access required');
        }
        return $user;
    }

    // ---- Get Bearer Token from Header ----
    public static function getBearerToken(): ?string {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) return $m[1];
        // Also check query param for convenience
        if (!empty($_GET['token'])) return $_GET['token'];
        return null;
    }

    // ---- Helpers ----
    private static function base64url(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    private static function base64urlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    private static function unauthorized(string $msg): never {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => $msg]);
        exit;
    }
    private static function forbidden(string $msg): never {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => $msg]);
        exit;
    }
}
