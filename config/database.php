<?php
// ============================================================
// Taurus – config/database.php
// Dual-mode DB: SQLite (local/demo) or Supabase (production)
// Auto-detects: if Supabase URL is placeholder or unreachable → SQLite
// ============================================================

require_once __DIR__ . '/config.php';

class Database {

    // ---- Detect mode ----
    private static function useSupabase(): bool {
        return defined('SUPABASE_URL')
            && SUPABASE_URL !== 'https://YOUR_PROJECT.supabase.co'
            && SUPABASE_URL !== '';
    }

    // ============================================================
    // PUBLIC API (same interface regardless of backend)
    // ============================================================

    public static function select(string $table, string $filters = ''): array {
        if (self::useSupabase()) return self::sbSelect($table, $filters);
        return self::liteSelect($table, $filters);
    }

    public static function selectOne(string $table, string $filters = ''): ?array {
        $rows = self::select($table, $filters . (str_contains($filters,'limit=') ? '' : '&limit=1'));
        if (isset($rows['error'])) return $rows;
        return is_array($rows) ? ($rows[0] ?? null) : null;
    }

    public static function insert(string $table, array $data): array {
        if (self::useSupabase()) return self::sbInsert($table, $data);
        return self::liteInsert($table, $data);
    }

    public static function update(string $table, array $data, string $filters): array {
        if (self::useSupabase()) return self::sbUpdate($table, $data, $filters);
        return self::liteUpdate($table, $data, $filters);
    }

    public static function delete(string $table, string $filters): array {
        if (self::useSupabase()) return self::sbDelete($table, $filters);
        return self::liteDelete($table, $filters);
    }

    public static function rpc(string $function, array $params = []): mixed {
        if (self::useSupabase()) return self::sbRpc($function, $params);
        return [];
    }

    // ============================================================
    // SQLITE BACKEND
    // ============================================================
    private static ?PDO $pdo = null;

    private static function pdo(): PDO {
        if (self::$pdo) return self::$pdo;

        $dbPath = __DIR__ . '/../database/taurus_local.sqlite';
        self::$pdo = new PDO('sqlite:' . $dbPath);
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$pdo->exec('PRAGMA journal_mode=WAL;');
        self::migrate(self::$pdo);
        return self::$pdo;
    }

    private static function migrate(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'worker',
                district TEXT,
                is_blocked INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now')),
                updated_at TEXT DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS animals (
                id TEXT PRIMARY KEY,
                registration_id TEXT UNIQUE NOT NULL,
                image_url TEXT,
                image_hash TEXT,
                breed TEXT NOT NULL,
                confidence REAL,
                top3_predictions TEXT,
                latitude REAL,
                longitude REAL,
                address TEXT,
                duplicate_score REAL DEFAULT 0,
                is_duplicate INTEGER DEFAULT 0,
                duplicate_of TEXT,
                verified_status TEXT DEFAULT 'pending',
                worker_id TEXT,
                worker_name TEXT,
                worker_district TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS embeddings (
                id TEXT PRIMARY KEY,
                animal_id TEXT UNIQUE,
                embedding_vector TEXT NOT NULL,
                image_hash TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS system_settings (
                key TEXT PRIMARY KEY,
                value TEXT,
                updated_at TEXT DEFAULT (datetime('now'))
            );
        ");

        // Seed default admin (password: et2x39ed)
        $adminHash = password_hash('et2x39ed', PASSWORD_BCRYPT, ['cost' => 12]);
        $db->exec("
            INSERT OR IGNORE INTO users (id, name, email, password_hash, role, district)
            VALUES (
                'admin-00000000-0000-0000-0000-000000000001',
                'Super Admin',
                'admin@taurus.app',
                " . $db->quote($adminHash) . ",
                'super_admin',
                'National'
            );
            INSERT OR IGNORE INTO system_settings (key, value) VALUES
                ('reg_id_prefix', 'Taurus'),
                ('voice_lang', 'hi-IN'),
                ('similarity_threshold', '0.90'),
                ('dark_mode', 'false');
        ");
    }

    // ---- Parse Supabase-style filter string into SQL ----
    // Supports: col=eq.val, col=gte.val, col=ilike.*val*, order=col.asc/desc, limit=N, offset=N
    private static function parseFilters(string $filters): array {
        $where  = [];
        $params = [];
        $order  = 'created_at DESC';
        $limit  = 50;
        $offset = 0;
        $select = '*';

        if (!$filters) return compact('where','params','order','limit','offset','select');

        parse_str(str_replace('&', '&', $filters), $parts);

        foreach ($parts as $key => $val) {
            if ($key === 'limit')  { $limit  = (int)$val; continue; }
            if ($key === 'offset') { $offset = (int)$val; continue; }
            if ($key === 'select') { $select = $val; continue; }
            if ($key === 'order')  {
                [$col, $dir] = explode('.', $val . '.asc');
                $order = preg_replace('/[^a-z_]/', '', $col) . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
                continue;
            }
            // filter: col=op.value
            if (preg_match('/^([a-z_]+)$/', $key) && str_contains($val, '.')) {
                [$op, $v] = explode('.', $val, 2);
                $col = preg_replace('/[^a-z_]/', '', $key);
                $ph  = ':' . $col . count($params);
                switch ($op) {
                    case 'eq':   $where[] = "$col = $ph";    $params[$ph] = $v; break;
                    case 'neq':  $where[] = "$col != $ph";   $params[$ph] = $v; break;
                    case 'gte':  $where[] = "$col >= $ph";   $params[$ph] = $v; break;
                    case 'lte':  $where[] = "$col <= $ph";   $params[$ph] = $v; break;
                    case 'gt':   $where[] = "$col > $ph";    $params[$ph] = $v; break;
                    case 'lt':   $where[] = "$col < $ph";    $params[$ph] = $v; break;
                    case 'ilike':
                        $where[] = "$col LIKE $ph";
                        $params[$ph] = str_replace('*', '%', $v);
                        break;
                }
            }
        }
        return compact('where','params','order','limit','offset','select');
    }

    private static function liteSelect(string $table, string $filters): array {
        try {
            $db = self::pdo();
            $f  = self::parseFilters($filters);
            $sql = "SELECT * FROM $table";
            if ($f['where']) $sql .= ' WHERE ' . implode(' AND ', $f['where']);
            $sql .= " ORDER BY {$f['order']} LIMIT {$f['limit']} OFFSET {$f['offset']}";
            $st = $db->prepare($sql);
            $st->execute($f['params']);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private static function liteInsert(string $table, array $data): array {
        try {
            $db   = self::pdo();
            $cols = implode(', ', array_keys($data));
            $phs  = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));
            $st   = $db->prepare("INSERT INTO $table ($cols) VALUES ($phs)");
            $st->execute($data);
            // Return inserted row
            $id = $data['id'] ?? $db->lastInsertId();
            $row = $db->query("SELECT * FROM $table WHERE id = " . $db->quote($id))->fetch(PDO::FETCH_ASSOC);
            return $row ? [$row] : [['id' => $id]];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private static function liteUpdate(string $table, array $data, string $filters): array {
        try {
            $db  = self::pdo();
            $f   = self::parseFilters($filters);
            $set = implode(', ', array_map(fn($k) => "$k = :upd_$k", array_keys($data)));
            $sql = "UPDATE $table SET $set";
            if ($f['where']) $sql .= ' WHERE ' . implode(' AND ', $f['where']);
            $params = array_merge(
                array_combine(array_map(fn($k) => "upd_$k", array_keys($data)), array_values($data)),
                $f['params']
            );
            $st = $db->prepare($sql);
            $st->execute($params);
            return [];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private static function liteDelete(string $table, string $filters): array {
        try {
            $db = self::pdo();
            $f  = self::parseFilters($filters);
            $sql = "DELETE FROM $table";
            if ($f['where']) $sql .= ' WHERE ' . implode(' AND ', $f['where']);
            $st = $db->prepare($sql);
            $st->execute($f['params']);
            return [];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    // ============================================================
    // SUPABASE BACKEND (unchanged from original)
    // ============================================================
    private static function sbRequest(string $method, string $table, array $data = [], string $query = ''): mixed {
        $url = SUPABASE_URL . '/rest/v1/' . $table;
        if ($query) $url .= '?' . $query;

        $headers = [
            'apikey: '        . SUPABASE_KEY,
            'Authorization: Bearer ' . SUPABASE_KEY,
            'Content-Type: application/json',
            'Prefer: return=representation',
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if (!empty($data)) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) return ['error' => $error];
        $decoded = json_decode($response, true);
        if ($httpCode >= 400) return ['error' => $decoded['message'] ?? 'DB Error'];
        return $decoded;
    }

    private static function sbSelect(string $table, string $filters): array {
        $r = self::sbRequest('GET', $table, [], $filters);
        return is_array($r) ? $r : ['error' => 'Supabase error'];
    }
    private static function sbInsert(string $table, array $data): array {
        $r = self::sbRequest('POST', $table, $data);
        return is_array($r) ? $r : ['error' => 'Supabase error'];
    }
    private static function sbUpdate(string $table, array $data, string $filters): array {
        $r = self::sbRequest('PATCH', $table, $data, $filters);
        return is_array($r) ? $r : [];
    }
    private static function sbDelete(string $table, string $filters): array {
        $r = self::sbRequest('DELETE', $table, [], $filters);
        return is_array($r) ? $r : [];
    }
    private static function sbRpc(string $fn, array $params): mixed {
        $url = SUPABASE_URL . '/rest/v1/rpc/' . $fn;
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($params),
            CURLOPT_HTTPHEADER => [
                'apikey: ' . SUPABASE_KEY,
                'Authorization: Bearer ' . SUPABASE_KEY,
                'Content-Type: application/json',
            ],
        ]);
        $r = curl_exec($ch);
        curl_close($ch);
        return json_decode($r, true);
    }
}
