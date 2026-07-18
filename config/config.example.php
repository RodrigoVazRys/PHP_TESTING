<?php
declare(strict_types=1);

/**
 * config.example.php — Plantilla de configuración
 *
 * Copia este archivo como "config/config.php" y ajusta los valores.
 *
 *   cp config/config.example.php config/config.php    (Linux/Mac)
 *   copy config\config.example.php config\config.php  (Windows)
 *
 * El archivo config.php está en .gitignore y NUNCA debe subirse al repo.
 * Las variables sensibles (contraseñas, claves) van en el archivo .env
 * de la raíz del proyecto (también en .gitignore).
 */

// ─────────────────────────────────────────────────────────────────────────────
// 1. CARGAR .env  (micro-parser: sin dependencias externas)
// ─────────────────────────────────────────────────────────────────────────────
(static function (): void {
    $envFile = dirname(__DIR__) . '/.env';

    if (!is_file($envFile)) {
        return;   // Sin .env → se usarán los valores por defecto de abajo
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // Ignorar comentarios y líneas vacías
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        // Separar clave=valor (solo en el primer "=")
        $eqPos = strpos($line, '=');
        if ($eqPos === false) {
            continue;
        }

        $key   = trim(substr($line, 0, $eqPos));
        $value = trim(substr($line, $eqPos + 1));

        // Quitar comillas opcionales: DB_PASS="mi pass" o DB_PASS='mi pass'
        if (
            strlen($value) >= 2 &&
            (($value[0] === '"'  && $value[-1] === '"') ||
             ($value[0] === "'"  && $value[-1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        } else {
            // Quitar comentarios inline fuera de comillas: VAR=valor # comentario
            if (($hashPos = strpos($value, ' #')) !== false) {
                $value = trim(substr($value, 0, $hashPos));
            }
        }

        // Solo registrar si la variable no estaba ya definida en el entorno
        if (getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
        }
    }
})();

// ─────────────────────────────────────────────────────────────────────────────
// 2. CONSTANTES DE APLICACIÓN
// ─────────────────────────────────────────────────────────────────────────────

// ── Entorno ───────────────────────────────────────────────────────
define('APP_ENV',   getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', APP_ENV === 'development');

// ── URL base (sin trailing slash) ─────────────────────────────────
define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost:8000');

// ── Rutas absolutas del proyecto ──────────────────────────────────
define('ROOT_PATH',      dirname(__DIR__));
define('APP_PATH',       ROOT_PATH . '/app');
define('VIEWS_PATH',     APP_PATH  . '/views');
define('TEMPLATES_PATH', VIEWS_PATH . '/templates');
define('PUBLIC_PATH',    ROOT_PATH . '/public');

// ── Base de datos ─────────────────────────────────────────────────
define('DB_HOST',    getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT',    getenv('DB_PORT') ?: '3306');
define('DB_NAME',    getenv('DB_NAME') ?: 'access_management');
define('DB_USER',    getenv('DB_USER') ?: 'root');
define('DB_PASS',    getenv('DB_PASS') ?: '');   // <- pon tu contraseña en .env
define('DB_CHARSET', 'utf8mb4');

// ── Sesión ────────────────────────────────────────────────────────
define('SESSION_NAME',     'am_session');
define('SESSION_LIFETIME',  7200);
define('BCRYPT_COST',        12);
