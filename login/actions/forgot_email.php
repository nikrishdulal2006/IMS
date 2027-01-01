<?php
/**
 * Admin reset-code request. Legacy staff submissions become access requests.
 */
defined('LOGIN_CONTROLLER') || exit;
require_once __DIR__ . '/../staff_access_request.php';

        $username =
            is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';

        $email =
            is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if (
            $username === ''
        ) {

            $errorMessage =
                'Username is required.';
        } elseif (
            strlen($username) > 15
        ) {
            $errorMessage = 'Username is too long.';
        } elseif (
            $email === ''
        ) {

            $errorMessage =
                'Email is required.';

        } elseif (
            strlen($email) > 150 || !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            $errorMessage =
                'Enter a valid email address.';

        } else {
            $stmt = $pdo->prepare(
                'SELECT
                    id,
                    username,
                    role
                 FROM users
                 WHERE username=? AND email=?
                 LIMIT 1'
            );

            $stmt->execute([
                $username,
                $email
            ]);

            $user =
                $stmt->fetch();
            if (
                !$user
            ) {
                $staffStmt = $pdo->prepare(
                    "SELECT username FROM users WHERE username=? AND role='staff' LIMIT 1"
                );
                $staffStmt->execute([$username]);
                $staffUsername = $staffStmt->fetchColumn();
                if ($staffUsername !== false) {
                    $mode = 'staff_access';
                    setStaffAccessRequestMessage(
                        notifyAdminsOfStaffAccess($pdo, $staffUsername, $email),
                        $successMessage,
                        $errorMessage
                    );
                } else {
                    $errorMessage = 'Admin username or recovery email did not match.';
                }
            } elseif (
                $user['role'] === 'staff'
            ) {
                $mode = 'staff_access';
                setStaffAccessRequestMessage(
                    notifyAdminsOfStaffAccess($pdo, $user['username'], $email),
                    $successMessage,
                    $errorMessage
                );

            } elseif (
                $user['role'] !== 'admin'
            ) {

                $errorMessage =
                    'Admin username or recovery email did not match.';

            } else {
                $otp =
                    random_int(
                        100000,
                        999999
                    );
                $otpHash =
                    password_hash(
                        (string)$otp,
                        PASSWORD_DEFAULT
                    );
                $expiresAt =
                    date(
                        'Y-m-d H:i:s',
                        time() + 120
                    );
                $pdo->prepare(
                    'DELETE FROM otps
                     WHERE email=?'
                )->execute([
                    $email
                ]);
                $pdo->prepare(
                    'INSERT INTO otps
                    (
                        email,
                        otp_hash,
                        expires_at
                    )
                    VALUES (?, ?, ?)'
                )->execute([
                    $email,
                    $otpHash,
                    $expiresAt
                ]);
                if (
                    sendOtpMail(
                        $email,
                        $otp
                    )
                ) {
                    $_SESSION[
                        'reset_username'
                    ] =
                        $user['username'];
                    $_SESSION[
                        'reset_user_id'
                    ] =
                        (int)$user['id'];
                    $_SESSION[
                        'reset_email'
                    ] =
                        $email;
                    $_SESSION[
                        'reset_stage'
                    ] =
                        'otp';
                    $resetStage =
                        'otp';
                    $successMessage =
                        'Reset code sent to your admin email.';

                } else {

                    $errorMessage =
                        'Could not send the email. Please try again later.';
                }
            }
        }
