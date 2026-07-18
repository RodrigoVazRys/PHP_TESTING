<?php
declare(strict_types=1);

/**
 * config.php - Configuracion central del sistema
 * DECISION: Centralizar config facilita despliegues por entorno.
 *           En produccion, usar variables de entorno (.env) via getenv().
 */
define('APP_ENV',         getenv('APP_ENV') ?: 'development');
define('APP_DEBUG',       APP_ENV === 'development');
define('BASE_URL',        'http://localhost:8000');

define('ROOT_PATH',       dirname(__DIR__));
define('APP_PATH',        ROOT_PATH . '/app');
define('VIEWS_PATH',      APP_PATH  . '/views');
define('TEMPLATES_PATH',  VIEWS_PATH . '/templates');
define('PUBLIC_PATH',     ROOT_PATH . '/public');

define('DB_HOST',         getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT',         getenv('DB_PORT') ?: '3306');
define('DB_NAME',         getenv('DB_NAME') ?: 'access_management');
define('DB_USER',         getenv('DB_USER') ?: 'root');
define('DB_PASS',         getenv('DB_PASS') ?: 'r1234');
define('DB_CHARSET',      'utf8mb4');

define('SESSION_NAME',     'am_session');
define('SESSION_LIFETIME',  7200);
define('BCRYPT_COST',        12);