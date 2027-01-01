<?php
defined('LOGIN_CONTROLLER') || exit;
require_once __DIR__ . '/../staff_access_request.php';

$username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';

if ($username === '' || strlen($username) > 15) {
    $errorMessage = 'Enter your staff username.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errorMessage = 'Enter a valid contact email address.';
} else {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE username=? AND role='staff' LIMIT 1");
    $stmt->execute([$username]);
    $staffUsername = $stmt->fetchColumn();

    if ($staffUsername === false) {
        $errorMessage = 'Staff account not found. Check your username or contact an administrator.';
    } else {
        setStaffAccessRequestMessage(
            notifyAdminsOfStaffAccess($pdo, $staffUsername, $email),
            $successMessage,
            $errorMessage
        );
    }
}
