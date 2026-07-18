<?php
declare(strict_types=1);

/**
 * index.php - Front Controller (Punto de entrada unico)
 *
 * DECISION DE DISENO: El patron Front Controller centraliza TODAS
 * las peticiones HTTP en un solo punto de entrada. Esto permite:
 *   1. Inicializacion global (config, sesion, autoloader)
 *   2. Control de acceso centralizado
 *   3. Manejo global de errores y excepciones
 *
 * El servidor web (Apache/.htaccess o Nginx) redirige todas las
 * peticiones a este archivo.
 */

// -- 1. Carga de configuracion ------------------------------------------------
require_once dirname(__DIR__) . '/config/config.php';

// -- 2. Autoloader PSR-4 simple -----------------------------------------------
// DECISION: Se implementa un autoloader manual para no depender de Composer
// en entornos donde no esta disponible. Mapea App\X\Y -> /app/X/Y.php
spl_autoload_register(function (string $class): void {
    // Namespace base: App\ -> /app/
    $prefix   = 'App\\';
    $baseDir  = APP_PATH . '/';
    $len      = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;  // No es nuestro namespace, ignorar
    }

    $relativeClass = substr($class, $len);
    $file          = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Si Composer esta disponible, cargar su autoloader (LightnCandy, etc.)
$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// -- 3. Configuracion de errores ----------------------------------------------
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// -- 4. Inicializacion de sesion segura --------------------------------------
// DECISION: Configuramos la sesion ANTES de session_start() para mayor seguridad:
//   - HttpOnly: JS no puede leer la cookie (anti XSS)
//   - SameSite=Strict: proteccion contra CSRF
//   - Secure: solo HTTPS (descomentar en produccion)
ini_set('session.name',             SESSION_NAME);
ini_set('session.gc_maxlifetime',   (string)SESSION_LIFETIME);
ini_set('session.cookie_lifetime',  '0');         // Cookie de sesion (cierra con browser)
ini_set('session.cookie_httponly',  '1');          // Anti XSS
ini_set('session.cookie_samesite',  'Strict');     // Anti CSRF
// ini_set('session.cookie_secure', '1');          // Solo HTTPS - descomentar en prod

session_start();

// -- 5. Enrutamiento ----------------------------------------------------------
use App\Core\Router;

$router = new Router();

// Rutas de autenticacion
$router->get( '/login',    'AuthController@showLogin');
$router->post('/login',    'AuthController@handleLogin');
$router->get( '/logout',   'AuthController@logout');
$router->get( '/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@handleRegister');

// Rutas protegidas (Dashboard)
$router->get('/dashboard', 'DashboardController@index');

// API REST de Usuarios (AJAX / JSON)
$router->get('/api/users',                'DashboardController@search');
$router->get('/api/users/{id}',           'DashboardController@getOne');
$router->post('/api/users',               'DashboardController@store');
$router->put('/api/users/{id}',           'DashboardController@update');
$router->put('/api/users/{id}/status',    'DashboardController@toggleStatus');
$router->delete('/api/users/{id}',        'DashboardController@destroy');

// Ruta raiz: redirigir al dashboard o login
$router->get('/', 'AuthController@showLogin');

// -- 6. Despachar peticion ----------------------------------------------------
try {
    $router->dispatch();
} catch (\Throwable $e) {
    http_response_code(500);
    if (APP_DEBUG) {
        echo '<pre>' . htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
    } else {
        echo '<h1>Error interno del servidor</h1>';
    }
}