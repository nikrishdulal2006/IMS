<?php
/**
 * login/bootstrap.php - session, Mailer, DB connection, mode
 * selection and reset-stage setup for signin.php.
 * Body extracted verbatim from the original login.php (lines 1-105).
 */
defined('LOGIN_CONTROLLER') || exit;



if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/Mailer.php';
require_once __DIR__ . '/../includes/functions.php';

$errorMessage = '';
$successMessage = '';

$allowedModes = [
    'login',
    'forgot',
    'staff_access'
];

$mode = in_array(
    $_GET['action'] ?? '',
    $allowedModes,
    true
)
    ? $_GET['action']
    : 'login';
if ($mode === 'staff_access') {
    unset(
        $_SESSION['reset_username'],
        $_SESSION['reset_user_id'],
        $_SESSION['reset_email'],
        $_SESSION['reset_stage']
    );
}
if (
    $mode === 'forgot' &&
    isset($_GET['restart'])
) {

    unset(
        $_SESSION['reset_username'],
        $_SESSION['reset_user_id'],
        $_SESSION['reset_email'],
        $_SESSION['reset_stage']
    );
}
$resetStage = 'email';
if (
    $mode === 'forgot' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {

    unset(
        $_SESSION['reset_username'],
        $_SESSION['reset_user_id'],
        $_SESSION['reset_email'],
        $_SESSION['reset_stage']
    );

    $resetStage = 'email';
}
if (
    $mode === 'forgot' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $resetStage =
        $_SESSION['reset_stage'] ?? 'email';
}
try {

    // shared DB connection (config/connector.php creates $pdo and selects ims)
    require_once __DIR__ . '/../config/connector.php';

    // login actions rely on associative fetch as the default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('IMS sign-in database connection failed: ' . $e->getMessage());
    http_response_code(500);
    require __DIR__ . '/../errors/500.php';
    exit;
}
