<?php

declare(strict_types=1);

/**
 * Inicio de sesión del manual, igual al de los dos paneles (Dashboard Comercial y
 * Dashboard Administrativo):
 *
 * - Usuario y contraseña de la tabla de funcionarios (user_others_apss / pass_others_apss),
 *   solo funcionarios con activo = 'Si'. La contraseña se valida con password_verify.
 * - Autologin con un enlace `?id_empleado=…&token=…`, donde token es
 *   HMAC-SHA256("acta-autologin|<id_empleado>", ACTA_AUTOLOGIN_SECRET): el mismo enlace
 *   firmado que ya generan WordPress y el panel administrativo (ActaAutologin).
 * - Misma sesión PHP (cookie scm_sess y claves scm_*): si el funcionario ya entró a un
 *   panel en el mismo servidor, el manual lo reconoce sin pedirle la contraseña.
 */
final class Auth
{
    private ?PDO $pdo = null;

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config)
    {
    }

    /** ¿Están los datos de conexión a la base de datos de funcionarios? */
    public function configured(): bool
    {
        foreach (['db_host', 'db_name', 'db_user'] as $k) {
            if (trim((string) ($this->config[$k] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    public function attempt(string $user, string $pass): bool
    {
        if ($user === '' || $pass === '') {
            return false;
        }
        $row = $this->findEmployee('user_others_apss', $user, true);
        if ($row === null) {
            return false;
        }
        $stored = (string) ($row['pass_others_apss'] ?? '');
        $hashed = (password_get_info($stored)['algoName'] ?? 'unknown') !== 'unknown';
        $ok = $hashed && password_verify($pass, $stored);
        if (!$hashed && !empty($this->config['allow_legacy_passwords']) && $stored !== '' && hash_equals($stored, $pass)) {
            $ok = true;
        }

        return $ok && $this->establishSession($row, $user);
    }

    /** Valida el enlace `id_empleado` + `token` e inicia la sesión de ese funcionario. */
    public function attemptToken(string $employeeId, string $token): bool
    {
        $employeeId = trim($employeeId);
        if ($employeeId === '' || strlen($employeeId) > 80 || !self::validToken((string) ($this->config['autologin_secret'] ?? ''), $employeeId, $token)) {
            return false;
        }
        $row = $this->findEmployee('id_empleado', $employeeId, false);

        return $row !== null && $this->establishSession($row, (string) ($row['user_others_apss'] ?? $employeeId));
    }

    /**
     * Enlace del botón «Ver guía» de los paneles: `id_empleado`, `nombre`, `exp` y `firma`, donde
     * firma = HMAC-SHA256("manual|<id_empleado>|<nombre>|<exp>", MANUAL_TOKEN). MANUAL_TOKEN es el mismo
     * valor en el .env del manual y de los dos paneles. No necesita la base de datos: si está disponible,
     * además confirma que el funcionario siga activo; si no se puede conectar, basta la firma.
     */
    public function attemptSignedLink(string $employeeId, string $name, string $exp, string $signature): bool
    {
        $employeeId = trim($employeeId);
        $name = trim($name);
        $secret = trim((string) ($this->config['manual_token'] ?? ''));
        if ($employeeId === '' || strlen($employeeId) > 80 || strlen($name) > 120 || strlen($secret) < 16) {
            return false;
        }
        $expires = ctype_digit($exp) ? (int) $exp : 0;
        if ($expires < time() || $expires > time() + 3 * 86400) {
            return false;
        }
        if (!hash_equals(self::signLink($secret, $employeeId, $name, $exp), trim($signature))) {
            return false;
        }
        $row = null;
        if ($this->configured()) {
            try {
                $row = $this->findEmployee('id_empleado', $employeeId, false);
                if ($row === null) {
                    return false; // la base respondió y el funcionario no existe o está inactivo
                }
            } catch (Throwable $e) {
                error_log('[manual-login] sin base de datos, se usa solo la firma del enlace: ' . $e->getMessage());
            }
        }
        $row ??= ['_ID' => 0, 'id_empleado' => $employeeId, 'nombre' => $name !== '' ? $name : $employeeId, 'user_others_apss' => $employeeId];

        return $this->establishSession($row, $employeeId);
    }

    public static function signLink(string $secret, string $employeeId, string $name, string $exp): string
    {
        return hash_hmac('sha256', 'manual|' . trim($employeeId) . '|' . trim($name) . '|' . trim($exp), trim($secret));
    }

    /** Misma firma que ActaAutologin de los paneles (incluye la compatibilidad con el secreto completo como token). */
    public static function validToken(string $secret, string $employeeId, string $token): bool
    {
        $secret = trim($secret);
        $token = trim($token);
        if (strlen($secret) < 32 || $token === '') {
            return false;
        }

        return hash_equals(self::tokenFor($secret, $employeeId), $token) || hash_equals($secret, $token);
    }

    public static function tokenFor(string $secret, string $employeeId): string
    {
        return hash_hmac('sha256', 'acta-autologin|' . trim($employeeId), trim($secret));
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $p['path'],
                'domain' => $p['domain'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'],
            ]);
        }
        session_destroy();
    }

    /** Sesión activa; vence por inactividad igual que en los paneles. */
    public function isLoggedIn(): bool
    {
        if (empty($_SESSION['scm_logged_in'])) {
            return false;
        }
        $now = time();
        $last = (int) ($_SESSION['scm_last_activity'] ?? $now);
        $idle = max(14400, (int) ($this->config['session_idle_timeout'] ?? 28800));
        if ($last > 0 && $now - $last > $idle) {
            foreach (array_keys($_SESSION) as $key) {
                if (str_starts_with((string) $key, 'scm_')) {
                    unset($_SESSION[$key]);
                }
            }

            return false;
        }
        $_SESSION['scm_last_activity'] = $now;

        return true;
    }

    public static function userName(): string
    {
        return (string) ($_SESSION['scm_user'] ?? '');
    }

    /** @return array<string, mixed>|null */
    private function findEmployee(string $column, string $value, bool $withPassword): ?array
    {
        $prefix = (string) ($this->config['db_prefix'] ?? 'wp_');
        if (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $prefix)) {
            throw new RuntimeException('DB_PREFIX no es válido.');
        }
        $table = $prefix . 'jet_cct_funcionarios';
        $pass = $withPassword ? ', `pass_others_apss`' : '';
        $stmt = $this->db()->prepare(
            "SELECT `_ID`, `id_empleado`, `nombre`, `rol`, `user_others_apss`{$pass},
                    TRIM(COALESCE(`id_cargo`, '')) AS id_cargo
               FROM `{$table}`
              WHERE `{$column}` = ? AND `activo` = 'Si'
              LIMIT 1"
        );
        $stmt->execute([$value]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) && $row !== [] ? $row : null;
    }

    /** Mismas claves de sesión que los paneles, para compartir la sesión entre las tres apps. */
    private function establishSession(array $row, string $fallbackLogin): bool
    {
        session_regenerate_id(true);
        unset($_SESSION['scm_csrf'], $_SESSION['manual_csrf']);
        $_SESSION['scm_logged_in'] = true;
        $_SESSION['scm_user_id'] = (int) ($row['_ID'] ?? 0);
        $_SESSION['scm_employee_id'] = trim((string) ($row['id_empleado'] ?? ''));
        $_SESSION['scm_user'] = trim((string) ($row['nombre'] ?? $fallbackLogin));
        $_SESSION['scm_user_login'] = trim((string) ($row['user_others_apss'] ?? $fallbackLogin));
        $_SESSION['scm_user_rol'] = (string) ($row['rol'] ?? '');
        $_SESSION['scm_user_cargo'] = trim((string) ($row['id_cargo'] ?? ''));
        $_SESSION['scm_last_activity'] = time();

        return $_SESSION['scm_user_id'] > 0 || $_SESSION['scm_employee_id'] !== '';
    }

    private function db(): PDO
    {
        if ($this->pdo === null) {
            $dsn = (string) ($this->config['db_dsn'] ?? '');
            if ($dsn === '') {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $this->config['db_host'],
                    (int) ($this->config['db_port'] ?? 3306),
                    $this->config['db_name'],
                    $this->config['db_charset'] ?? 'utf8mb4'
                );
            }
            $this->pdo = new PDO($dsn, (string) ($this->config['db_user'] ?? ''), (string) ($this->config['db_pass'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return $this->pdo;
    }
}
