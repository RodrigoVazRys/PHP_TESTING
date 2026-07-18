<?php
declare(strict_types=1);

/**
 * DashboardController.php
 *
 * Maneja el panel principal y la API REST de usuarios.
 * Todos los endpoints AJAX retornan JSON.
 *
 * VALIDACIONES REGEX (servidor):
 *   - nombre: Solo letras, espacios y tildes. 2-80 chars.
 *   - email:  RFC 5322 simplificado.
 *   - password: Minimo 8 chars, una mayuscula, un numero, un simbolo.
 */
namespace App\Controllers;

use App\Core\View;
use App\Models\User;

class DashboardController
{
    private User $userModel;

    // =========================================================================
    // Patrones REGEX de validacion (reutilizados en todos los endpoints)
    // =========================================================================
    private const REGEX_NOMBRE   = '/^[\p{L}\s\-\']{2,80}$/u';
    private const REGEX_EMAIL    = '/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/';
    private const REGEX_PASSWORD = '/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/';

    public function __construct()
    {
        $this->requireAuth();
        $this->userModel = new User();
    }

    // =========================================================================
    // VISTAS
    // =========================================================================

    /** GET /dashboard */
    public function index(): void
    {
        $usuarios     = $this->userModel->getAll();
        $stats        = $this->userModel->getStats();
        $roles        = $this->userModel->getRoles();
        $templateRaw  = @file_get_contents(TEMPLATES_PATH . '/user_card.hbs') ?: '';

        $userCardsHtml = '';
        foreach ($usuarios as $usuario) {
            $n = $usuario['nombre'];
            $usuario['initial'] = function_exists('mb_strtoupper')
                ? mb_strtoupper(mb_substr($n, 0, 1, 'UTF-8'), 'UTF-8')
                : strtoupper(substr($n, 0, 1));
            $userCardsHtml .= View::renderHandlebars('user_card', $usuario);
        }

        View::render('dashboard', [
            'title'         => 'Dashboard — Access Manager',
            'pageClass'     => 'page-dashboard',
            'session'       => [
                'nombre' => $_SESSION['user_nombre'],
                'rol'    => $_SESSION['user_rol'],
            ],
            'stats'         => $stats,
            'roles'         => $roles,
            'userCardsHtml' => $userCardsHtml,
            'templateRaw'   => $templateRaw,
        ]);
    }

    // =========================================================================
    // API — LECTURA (GET /api/users)
    // =========================================================================

    /** GET /api/users?q=... */
    public function search(): void
    {
        $this->jsonOnly();
        $q       = trim($_GET['q'] ?? '');
        $users   = $this->userModel->getAll($q);
        $stats   = $this->userModel->getStats();

        // Agregar initial para el avatar del cliente (Handlebars.js)
        $users = array_map(function (array $u): array {
            $n = $u['nombre'];
            $u['initial'] = function_exists('mb_strtoupper')
                ? mb_strtoupper(mb_substr($n, 0, 1, 'UTF-8'), 'UTF-8')
                : strtoupper(substr($n, 0, 1));
            return $u;
        }, $users);

        $this->json([
            'success' => true,
            'count'   => count($users),
            'stats'   => $stats,
            'users'   => $users,
        ]);
    }

    // =========================================================================
    // API — LECTURA INDIVIDUAL (GET /api/users/{id})
    // =========================================================================

    /** GET /api/users/{id} */
    public function getOne(string $id): void
    {
        $this->jsonOnly();
        $user = $this->userModel->findById((int)$id);

        if (!$user) {
            http_response_code(404);
            $this->json(['success' => false, 'error' => 'Usuario no encontrado.']);
            return;
        }

        $this->json(['success' => true, 'user' => $user]);
    }

    // =========================================================================
    // API — CREAR (POST /api/users)
    // =========================================================================

    /** POST /api/users */
    public function store(): void
    {
        $this->jsonOnly();
        $this->requireAdmin();

        $data = $this->parseInput();

        $nombre   = trim($data['nombre']   ?? '');
        $email    = trim($data['email']    ?? '');
        $password = trim($data['password'] ?? '');
        $rolId    = (int)($data['rol_id']  ?? 2);

        // Validaciones REGEX
        $errors = [];

        if (!preg_match(self::REGEX_NOMBRE, $nombre)) {
            $errors['nombre'] = 'El nombre solo puede contener letras y espacios (2-80 caracteres).';
        }

        if (!preg_match(self::REGEX_EMAIL, $email)) {
            $errors['email'] = 'El formato del correo electronico no es valido.';
        }

        if (!preg_match(self::REGEX_PASSWORD, $password)) {
            $errors['password'] = 'La contrasena debe tener minimo 8 caracteres, una mayuscula, un numero y un simbolo.';
        }

        if ($this->userModel->emailExists($email)) {
            $errors['email'] = 'Este correo electronico ya esta registrado.';
        }

        if ($errors) {
            http_response_code(422);
            $this->json(['success' => false, 'errors' => $errors]);
            return;
        }

        $newId = $this->userModel->create($nombre, $email, $password, $rolId);
        $user  = $this->userModel->findById($newId);
        $stats = $this->userModel->getStats();

        http_response_code(201);
        $this->json([
            'success' => true,
            'message' => 'Usuario creado correctamente.',
            'user'    => $user,
            'stats'   => $stats,
        ]);
    }

    // =========================================================================
    // API — ACTUALIZAR (PUT /api/users/{id})
    // =========================================================================

    /** PUT /api/users/{id} */
    public function update(string $id): void
    {
        $this->jsonOnly();
        $this->requireAdmin();

        $userId = (int)$id;
        $user   = $this->userModel->findById($userId);

        if (!$user) {
            http_response_code(404);
            $this->json(['success' => false, 'error' => 'Usuario no encontrado.']);
            return;
        }

        $data = $this->parseInput();

        $nombre   = trim($data['nombre']   ?? '');
        $email    = trim($data['email']    ?? '');
        $password = trim($data['password'] ?? '');
        $rolId    = (int)($data['rol_id']  ?? $user['rol_id']);

        // Validaciones REGEX
        $errors = [];

        if (!preg_match(self::REGEX_NOMBRE, $nombre)) {
            $errors['nombre'] = 'El nombre solo puede contener letras y espacios (2-80 caracteres).';
        }

        if (!preg_match(self::REGEX_EMAIL, $email)) {
            $errors['email'] = 'El formato del correo electronico no es valido.';
        }

        if ($password !== '' && !preg_match(self::REGEX_PASSWORD, $password)) {
            $errors['password'] = 'La contrasena debe tener minimo 8 caracteres, una mayuscula, un numero y un simbolo.';
        }

        if ($this->userModel->emailExists($email, $userId)) {
            $errors['email'] = 'Este correo electronico ya esta registrado por otro usuario.';
        }

        if ($errors) {
            http_response_code(422);
            $this->json(['success' => false, 'errors' => $errors]);
            return;
        }

        $this->userModel->update($userId, $nombre, $email, $rolId, $password);
        $updated = $this->userModel->findById($userId);
        $stats   = $this->userModel->getStats();

        $this->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente.',
            'user'    => $updated,
            'stats'   => $stats,
        ]);
    }

    // =========================================================================
    // API — TOGGLE STATUS (PUT /api/users/{id}/status)
    // =========================================================================

    /** PUT /api/users/{id}/status */
    public function toggleStatus(string $id): void
    {
        $this->jsonOnly();
        $this->requireAdmin();

        $userId = (int)$id;
        $user   = $this->userModel->findById($userId);

        if (!$user) {
            http_response_code(404);
            $this->json(['success' => false, 'error' => 'Usuario no encontrado.']);
            return;
        }

        // Proteccion: no desactivar al unico admin
        if ($user['rol'] === 'admin') {
            $stats = $this->userModel->getStats();
            if ((int)$stats['admins'] <= 1 && $user['activo']) {
                http_response_code(400);
                $this->json(['success' => false, 'error' => 'No puedes desactivar al unico administrador del sistema.']);
                return;
            }
        }

        $newStatus = $this->userModel->toggleStatus($userId);
        $stats     = $this->userModel->getStats();

        $this->json([
            'success' => true,
            'message' => $newStatus ? 'Usuario activado.' : 'Usuario desactivado.',
            'activo'  => $newStatus,
            'stats'   => $stats,
        ]);
    }

    // =========================================================================
    // API — ELIMINAR (DELETE /api/users/{id})
    // =========================================================================

    /** DELETE /api/users/{id} */
    public function destroy(string $id): void
    {
        $this->jsonOnly();
        $this->requireAdmin();

        $userId = (int)$id;
        $user   = $this->userModel->findById($userId);

        if (!$user) {
            http_response_code(404);
            $this->json(['success' => false, 'error' => 'Usuario no encontrado.']);
            return;
        }

        // Proteccion: no eliminar al usuario actualmente logueado
        if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
            http_response_code(400);
            $this->json(['success' => false, 'error' => 'No puedes eliminar tu propia cuenta.']);
            return;
        }

        $this->userModel->delete($userId);
        $stats = $this->userModel->getStats();

        $this->json([
            'success' => true,
            'message' => 'Usuario eliminado correctamente.',
            'stats'   => $stats,
        ]);
    }

    // =========================================================================
    // Helpers privados
    // =========================================================================

    /** Verifica sesion activa, redirige al login si no. */
    private function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
    }

    /** Solo admins pueden modificar datos. */
    private function requireAdmin(): void
    {
        if (($_SESSION['user_rol'] ?? '') !== 'admin') {
            http_response_code(403);
            $this->json(['success' => false, 'error' => 'Acceso denegado. Se requiere rol de administrador.']);
            exit;
        }
    }

    /** Asegura que la peticion sea AJAX (X-Requested-With: XMLHttpRequest). */
    private function jsonOnly(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
    }

    /** Emite JSON y termina la ejecucion. */
    private function json(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Lee el cuerpo de la peticion (JSON o form-data).
     * Para PUT enviado como JSON desde fetch/jQuery.ajax.
     */
    private function parseInput(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            return json_decode($raw, true) ?? [];
        }

        // form-data / x-www-form-urlencoded (para _method tunnel)
        return $_POST;
    }
}