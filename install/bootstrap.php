<?php
defined('INSTALL_APP') || exit;

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/foreign_keys.php';
require_once __DIR__ . '/admin.php';

/** Returns true when a fresh users table has been initialized. */
function ensureImsSchema(PDO $pdo, string $database): bool
{
    $tables = ['users', 'products', 'movements', 'sales', 'notifications', 'otps'];
    $missingDatabase = false;
    $missingTables = true;
    try {
        $pdo->exec("USE `$database`");
        $present = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $missingTables = (bool)array_diff($tables, $present);
        if (!$missingTables && $pdo->query('SELECT 1 FROM users LIMIT 1')->fetchColumn()) {
            // Retry interrupted setup or a relationship deferred during a partial restore.
            $keys = $pdo->query(
                "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'products'
                   AND TABLE_NAME IN ('movements', 'sales', 'notifications')
                   AND CONSTRAINT_NAME IN ('fk_movements_product', 'fk_sales_product', 'fk_notifications_product')"
            )->fetchColumn();
            if ((int)$keys === 3) {
                return false;
            }
        }
    } catch (PDOException $e) {
        // Only a missing database warrants creation. Do not mask access errors.
        if ((int)($e->errorInfo[1] ?? 0) !== 1049) {
            throw $e;
        }
        $missingDatabase = true;
    }

    // Concurrent first visits must not race to add the same foreign keys.
    $lock = $pdo->quote('ims.setup.' . $database);
    if ((int)$pdo->query("SELECT GET_LOCK($lock, 10)")->fetchColumn() !== 1) {
        throw new RuntimeException('Timed out waiting for IMS database setup.');
    }
    try {
        if ($missingDatabase) {
            ensureDatabase($pdo, $database);
        }
        if ($missingTables) {
            createTables($pdo);
        }
        addForeignKeys($pdo);
        return createInitialAdmin($pdo);
    } finally {
        $pdo->query("SELECT RELEASE_LOCK($lock)")->closeCursor();
    }
}
