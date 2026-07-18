<?php
declare(strict_types=1);

/**
 * User.php - Modelo de Usuarios
 *
 * Encapsula TODA la logica de acceso a datos.
 * Todas las consultas usan PDO prepare() + execute() — nunca interpolacion directa.
 */
namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    // =========================================================================
    // AUTENTICACION
    // =========================================================================

    /**
     * Busca usuario por email y verifica password.
     * Retorna datos del usuario o null si falla.
     */
    public function findByEmailAndVerify(string $email, string $password): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.nombre, u.email, u.password_hash, u.activo, r.nombre_rol AS rol
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !$user['activo']) {
            return null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST])) {
            $this->rehashPassword((int)$user['id'], $password);
        }

        unset($user['password_hash']);
        return $user;
    }

    // =========================================================================
    // REGISTRO
    // =========================================================================

    /**
     * Crea un nuevo usuario. Lanza excepcion si email duplicado.
     */
    public function create(string $nombre, string $email, string $password, int $rolId = 2): int
    {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (rol_id, nombre, email, password_hash)
             VALUES (:rol_id, :nombre, :email, :hash)'
        );
        $stmt->execute([
            ':rol_id' => $rolId,
            ':nombre' => $nombre,
            ':email'  => $email,
            ':hash'   => $hash,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    // =========================================================================
    // LECTURA
    // =========================================================================

    /**
     * Lista usuarios con filtro opcional de busqueda.
     */
    public function getAll(string $search = ''): array
    {
        if ($search !== '') {
            $stmt = $this->pdo->prepare(
                'SELECT u.id, u.nombre, u.email, r.nombre_rol AS rol,
                        u.activo, DATE_FORMAT(u.created_at, "%d/%m/%Y %H:%i") AS created_at
                 FROM usuarios u
                 INNER JOIN roles r ON r.id = u.rol_id
                 WHERE u.nombre LIKE :search OR u.email LIKE :search
                 ORDER BY u.created_at DESC'
            );
            $stmt->execute([':search' => '%' . $search . '%']);
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT u.id, u.nombre, u.email, r.nombre_rol AS rol,
                        u.activo, DATE_FORMAT(u.created_at, "%d/%m/%Y %H:%i") AS created_at
                 FROM usuarios u
                 INNER JOIN roles r ON r.id = u.rol_id
                 ORDER BY u.created_at DESC'
            );
            $stmt->execute();
        }

        return $stmt->fetchAll();
    }

    /**
     * Obtiene stats del dashboard: total, activos, admins.
     */
    public function getStats(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN rol_id = 1 THEN 1 ELSE 0 END) AS admins
             FROM usuarios'
        );
        $stmt->execute();
        return $stmt->fetch() ?: ['total' => 0, 'activos' => 0, 'admins' => 0];
    }

    /**
     * Busca un usuario por ID (incluye rol_id para el formulario de edicion).
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.nombre, u.email, u.rol_id, r.nombre_rol AS rol,
                    u.activo, u.created_at
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Comprueba si un email ya esta registrado (excluye el ID actual en edicion).
     */
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM usuarios WHERE email = :email AND id != :id LIMIT 1'
        );
        $stmt->execute([':email' => $email, ':id' => $excludeId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Obtiene todos los roles disponibles.
     */
    public function getRoles(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre_rol FROM roles ORDER BY id');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================================
    // ACTUALIZACION
    // =========================================================================

    /**
     * Actualiza nombre, email y rol de un usuario.
     * Si se provee password (no vacia), la rehashea.
     */
    public function update(int $id, string $nombre, string $email, int $rolId, string $password = ''): bool
    {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $stmt = $this->pdo->prepare(
                'UPDATE usuarios SET nombre = :nombre, email = :email,
                  rol_id = :rol_id, password_hash = :hash
                 WHERE id = :id'
            );
            $stmt->execute([
                ':nombre'  => $nombre,
                ':email'   => $email,
                ':rol_id'  => $rolId,
                ':hash'    => $hash,
                ':id'      => $id,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE usuarios SET nombre = :nombre, email = :email, rol_id = :rol_id
                 WHERE id = :id'
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':email'  => $email,
                ':rol_id' => $rolId,
                ':id'     => $id,
            ]);
        }

        return $stmt->rowCount() > 0;
    }

    /**
     * Activa o desactiva un usuario. Retorna el nuevo estado.
     */
    public function toggleStatus(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios SET activo = NOT activo WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        // Obtener el nuevo estado
        $check = $this->pdo->prepare('SELECT activo FROM usuarios WHERE id = :id');
        $check->execute([':id' => $id]);
        return (bool)$check->fetchColumn();
    }

    // =========================================================================
    // ELIMINACION
    // =========================================================================

    /**
     * Elimina un usuario por ID.
     * DECISION: No se hace soft-delete aqui; si se necesita auditoria,
     * considerar una columna deleted_at en lugar de DELETE fisico.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // =========================================================================
    // MANTENIMIENTO INTERNO
    // =========================================================================

    private function rehashPassword(int $userId, string $plainPassword): void
    {
        $newHash = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $stmt    = $this->pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $newHash, ':id' => $userId]);
    }
}