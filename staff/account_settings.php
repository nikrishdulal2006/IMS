<?php
defined('DASHBOARD_CONTROLLER') || exit;

$accountId = (int)($_SESSION['user_id'] ?? 0);
$accountStatement = $pdo->prepare("SELECT id, email, password_hash FROM users WHERE id=? AND role='staff' LIMIT 1");
$accountStatement->execute([$accountId]);
$accountUser = $accountStatement->fetch(PDO::FETCH_ASSOC);
$accountEmail = (string)($accountUser['email'] ?? '');

// Retire verification codes created by earlier versions of this page.
unset($_SESSION['staff_recovery_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token. Request rejected.');
    }

    if (!$accountUser) {
        $errorMessage = 'Account not found. Sign in again.';
    } elseif (($_POST['action'] ?? '') === 'account_email_save') {
        $newEmail = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || strlen($newEmail) > 150) {
            $errorMessage = 'Enter a valid email address.';
        } elseif (!password_verify($password, $accountUser['password_hash'])) {
            $errorMessage = 'Current password is incorrect.';
        } elseif (strcasecmp($newEmail, $accountEmail) === 0) {
            $errorMessage = 'This is already your contact email.';
        } else {
            $usedEmail = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1');
            $usedEmail->execute([$newEmail, $accountId]);
            if ($usedEmail->fetchColumn()) {
                $errorMessage = 'This email is already used by another account.';
            } else {
                try {
                    $update = $pdo->prepare("UPDATE users SET email=? WHERE id=? AND role='staff'");
                    $update->execute([$newEmail, $accountId]);
                    $_SESSION['ims_flash_success'] = 'Contact email saved.';
                    header('Location: Staff_dashboard.php?view=account', true, 303);
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $errorMessage = 'This email is already used by another account.';
                }
            }
        }
    }
}
