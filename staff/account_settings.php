<?php
defined('DASHBOARD_CONTROLLER') || exit;

$accountId = (int)($_SESSION['user_id'] ?? 0);
$accountStatement = $pdo->prepare("SELECT id, email, password_hash FROM users WHERE id=? AND role='staff' LIMIT 1");
$accountStatement->execute([$accountId]);
$accountUser = $accountStatement->fetch(PDO::FETCH_ASSOC);
$accountEmail = (string)($accountUser['email'] ?? '');

$pendingEmail = $_SESSION['staff_recovery_email'] ?? null;
if (!is_array($pendingEmail) || (int)($pendingEmail['user_id'] ?? 0) !== $accountId
    || (int)($pendingEmail['expires'] ?? 0) <= time()) {
    unset($_SESSION['staff_recovery_email']);
    $pendingEmail = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token. Request rejected.');
    }

    if (!$accountUser) {
        $errorMessage = 'Account not found. Sign in again.';
    } elseif (($_POST['action'] ?? '') === 'account_email_send') {
        $newEmail = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || strlen($newEmail) > 150) {
            $errorMessage = 'Enter a valid email address.';
        } elseif (!password_verify($password, $accountUser['password_hash'])) {
            $errorMessage = 'Current password is incorrect.';
        } elseif (strcasecmp($newEmail, $accountEmail) === 0) {
            $errorMessage = 'This is already your recovery email.';
        } elseif ($pendingEmail && (int)($pendingEmail['sent_at'] ?? 0) > time() - 60) {
            $errorMessage = 'Wait a minute before requesting another code.';
        } else {
            $usedEmail = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1');
            $usedEmail->execute([$newEmail, $accountId]);
            if ($usedEmail->fetchColumn()) {
                $errorMessage = 'This email is already used by another account.';
            } else {
                require_once __DIR__ . '/../includes/Mailer.php';
                $code = random_int(100000, 999999);
                if (sendOtpMail($newEmail, $code, 'verify_email')) {
                    $_SESSION['staff_recovery_email'] = [
                        'user_id' => $accountId,
                        'email' => $newEmail,
                        'hash' => password_hash((string)$code, PASSWORD_DEFAULT),
                        'expires' => time() + 120,
                        'sent_at' => time(),
                        'attempts' => 0,
                    ];
                    $_SESSION['ims_flash_success'] = 'Verification code sent. Check your email.';
                    header('Location: Staff_dashboard.php?view=account', true, 303);
                    exit;
                }
                $errorMessage = 'Could not send the code. Try again later.';
            }
        }
    } elseif (($_POST['action'] ?? '') === 'account_email_verify') {
        $code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
        if (!$pendingEmail) {
            $errorMessage = 'Code expired. Request a new one.';
        } elseif ((int)($pendingEmail['attempts'] ?? 0) >= 5) {
            unset($_SESSION['staff_recovery_email']);
            $pendingEmail = null;
            $errorMessage = 'Too many attempts. Request a new code.';
        } elseif (!preg_match('/^\d{6}$/', $code) || !password_verify($code, $pendingEmail['hash'])) {
            $_SESSION['staff_recovery_email']['attempts']++;
            $errorMessage = 'Incorrect code.';
        } else {
            try {
                $update = $pdo->prepare("UPDATE users SET email=? WHERE id=? AND role='staff'");
                $update->execute([$pendingEmail['email'], $accountId]);
                unset($_SESSION['staff_recovery_email']);
                $_SESSION['ims_flash_success'] = 'Recovery email saved. You can use it to reset your password.';
                header('Location: Staff_dashboard.php?view=account', true, 303);
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                unset($_SESSION['staff_recovery_email']);
                $pendingEmail = null;
                $errorMessage = 'This email is already used by another account.';
            }
        }
    }
}

$pendingEmail = $_SESSION['staff_recovery_email'] ?? null;
