<?php
defined('INSTALL_APP') || exit;

// Called under the database setup lock. Existing accounts are never updated.
function createInitialAdmin(PDO $pdo): bool
{
    if ($pdo->query('SELECT 1 FROM users LIMIT 1')->fetchColumn()) {
        return false;
    }

    $file = getenv('IMS_ADMIN_FILE') ?: dirname(__DIR__, 3) . '/private/ims/initial-admin.json';
    if (!is_readable($file)) {
        throw new RuntimeException('The private IMS administrator configuration is missing or unreadable.');
    }
    $admin = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $email = $admin['email'] ?? '';
    $hash = $admin['password_hash'] ?? '';
    if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !is_string($hash) || empty(password_get_info($hash)['algo'])) {
        throw new RuntimeException('Invalid IMS administrator email or password hash.');
    }

    $insert = $pdo->prepare(
        "INSERT INTO users (username, email, password_hash, role)
         SELECT 'admin', ?, ?, 'admin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users)"
    );
    $insert->execute([$email, $hash]);
    return $insert->rowCount() === 1;
}
