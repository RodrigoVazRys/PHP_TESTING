<?php
declare(strict_types=1);

/**
 * AuthController.php - Controlador de Autenticacion
 *
 * DECISION DE DISENO: El controlador orquesta el flujo pero
 * NUNCA toca la base de datos directamente; delega en el Modelo.
 * Tampoco genera HTML directamente; delega en View::render().
 *
 * SEGURIDAD DE SESION:
 *   - session_regenerate_id(true) despues de login exitoso evita
 *     ataques de Session Fixation.
 *   - Se almacena el user-agent en sesion para deteccion de hijacking.
 */
namespace App\Controllers;

use App\Core\View;
use App\Models\User;

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    // -------------------------------------------------------------------------
    // GET /login
    // -------------------------------------------------------------------------
    public function showLogin(): void
    {
        // Redirigir si ya tiene sesion activa
        if (isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }

        View::render('auth/login', [
            'title'     => 'Iniciar Sesion - Access Manager',
            'pageClass' => 'page-auth',
        ]);
    }

    // -------------------------------------------------------------------------
    // POST /login
    // -------------------------------------------------------------------------
    public function handleLogin(): void
    {
        $email    = filter_input(INPUT_POST, 'email',    FILTER_SANITIZE_EMAIL)    ?? '';
        $password = filter_input(INPUT_POST, 'password', FILTER_DEFAULT)           ?? '';

        // Validacion basica
        if (empty($email) || empty($password)) {
            View::render('auth/login', [
                'title' => 'Iniciar Sesion',
                'error' => 'Por favor completa todos los campos.',
            ]);
            return;
        }

        $user = $this->userModel->findByEmailAndVerify($email, $password);

        if (!$user) {
            // SEGURIDAD: Mensaje generico para no revelar si el email existe
            View::render('auth/login', [
                'title' => 'Iniciar Sesion',
                'error' => 'Credenciales incorrectas. Intenta de nuevo.',
            ]);
            return;
        }

        // Login exitoso: regenerar ID de sesion (anti Session Fixation)
        session_regenerate_id(true);

        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $_SESSION['user_email']  = $user['email'];
        $_SESSION['user_rol']    = $user['rol'];
        // Guardar fingerprint para deteccion de session hijacking
        $_SESSION['user_agent']  = md5($_SERVER['HTTP_USER_AGENT'] ?? '');

        header('Location: ' . BASE_URL . '/dashboard');
        exit;
    }

    // -------------------------------------------------------------------------
    // GET /logout
    // -------------------------------------------------------------------------
    public function logout(): void
    {
        // Destruir sesion completamente
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();

        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    // -------------------------------------------------------------------------
    // GET /register
    // -------------------------------------------------------------------------
    public function showRegister(): void
    {
        View::render('auth/register', [
            'title' => 'Crear Cuenta - Access Manager',
        ]);
    }

    // -------------------------------------------------------------------------
    // POST /register
    // -------------------------------------------------------------------------
    public function handleRegister(): void
    {
        $nombre   = htmlspecialchars(trim($_POST['nombre']   ?? ''), ENT_QUOTES);
        $email    = filter_input(INPUT_POST, 'email',    FILTER_SANITIZE_EMAIL) ?? '';
        $password = $_POST['password']         ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        $errors = [];

        if (strlen($nombre) < 2)               $errors[] = 'El nombre debe tener al menos 2 caracteres.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalido.';
        if (strlen($password) < 8)             $errors[] = 'La password debe tener al menos 8 caracteres.';
        if ($password !== $confirm)             $errors[] = 'Las passwords no coinciden.';

        if (empty($errors) && $this->userModel->emailExists($email)) {
            $errors[] = 'El email ya esta registrado.';
        }

        if (!empty($errors)) {
            View::render('auth/register', [
                'title'  => 'Crear Cuenta',
                'errors' => $errors,
                'old'    => ['nombre' => $nombre, 'email' => $email],
            ]);
            return;
        }

        $this->userModel->create($nombre, $email, $password);

        header('Location: ' . BASE_URL . '/login?registered=1');
        exit;
    }
}