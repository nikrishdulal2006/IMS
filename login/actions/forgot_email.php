<?php
/**
 * login/actions/forgot_email.php - route password reset by username and role.
 */
defined('LOGIN_CONTROLLER') || exit;

        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        if ($username === '') {
            $errorMessage = 'Username is required.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, username, email, role FROM users WHERE username=? LIMIT 1'
            );
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if (!$user) {
                $errorMessage = 'Account not found.';
            } elseif ($user['role'] === 'staff') {
                $adminEmail = $pdo->query(
                    "SELECT email FROM users WHERE role='admin' AND email IS NOT NULL AND email<>'' ORDER BY id LIMIT 1"
                )->fetchColumn();

                if (!is_string($adminEmail) || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                    $errorMessage = 'Administrator email is not configured.';
                } elseif (sendStaffPasswordResetRequestMail($adminEmail, $user['username'])) {
                    $successMessage = 'Password reset request sent to the administrator.';
                } else {
                    $errorMessage = 'Could not notify the administrator. Please try again later.';
                }
            } elseif ($user['role'] === 'admin') {
                $email = is_string($user['email'] ?? null) ? $user['email'] : '';
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errorMessage = 'A valid administrator email is not configured.';
                } else {
                    $otp = random_int(100000, 999999);
                    $otpHash = password_hash((string)$otp, PASSWORD_DEFAULT);
                    $expiresAt = date('Y-m-d H:i:s', time() + 120);
                    $pdo->prepare('DELETE FROM otps WHERE email=?')->execute([$email]);
                    $pdo->prepare(
                        'INSERT INTO otps (email, otp_hash, expires_at) VALUES (?, ?, ?)'
                    )->execute([$email, $otpHash, $expiresAt]);

                    if (sendOtpMail($email, $otp)) {
                        $_SESSION['reset_username'] = $user['username'];
                        $_SESSION['reset_user_id'] = (int)$user['id'];
                        $_SESSION['reset_email'] = $email;
                        $_SESSION['reset_stage'] = 'otp';
                        $resetStage = 'otp';
                        $successMessage = 'OTP sent successfully. Check your email.';
                    } else {
                        $errorMessage = 'Could not send the email. Please try again later.';
                    }
                }
            } else {
                $errorMessage = 'Account role is not supported for password reset.';
            }
        }
