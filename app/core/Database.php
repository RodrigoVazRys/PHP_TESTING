<?php
declare(strict_types=1);

/**
 * Database.php - Conexion PDO usando patron Singleton
 *
 * DECISION DE DISENO: El patron Singleton garantiza que durante
 * todo el ciclo de vida de un request existe una sola conexion
 * a la base de datos, evitando overhead de multiples conexiones.
 *
 * SEGURIDAD: Se configuran atributos PDO para:
 *   - Lanzar excepciones en errores (ERRMODE_EXCEPTION)
 *   - Devolver resultados como arrays asociativos por defecto
 *   - Emular preparedStatements=false para usar prepared statements nativos
 *     del servidor MySQL (evita SQL Injection incluso con tipos mixtos)
 */
namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    /**
     * Constructor privado: impide instanciacion directa.
     */
    private function __construct() {}

    /**
     * Devuelve (o crea) la instancia unica de PDO.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
                );

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    // Lanza PDOException en cada error SQL
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    // Resultados como arrays asociativos por defecto
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Prepared statements NATIVOS: MySQL parsea el SQL,
                    // PHP nunca interpola los parametros -> anti SQL Injection
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    // Mantener tipos PHP correctos (int, float, bool)
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);

            } catch (PDOException $e) {
                // En produccion: loguear el error real, mostrar mensaje generico
                if (APP_DEBUG) {
                    throw new \RuntimeException('DB Error: ' . $e->getMessage(), (int)$e->getCode());
                }
                throw new \RuntimeException('Error de conexion a la base de datos.', 500);
            }
        }

        return self::$instance;
    }

    /** Impide clonacion del Singleton */
    public function __clone() {}

    /** Impide deserializacion del Singleton */
    public function __wakeup(): void
    {
        throw new \RuntimeException('No se puede deserializar un Singleton.');
    }
}