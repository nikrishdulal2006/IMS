<?php
defined('DASHBOARD_CONTROLLER') || exit;

$accountId = (int)($_SESSION['user_id'] ?? 0);
$accountStatement = $pdo->prepare(
    "SELECT id, username, email, staff_number, created_at, updated_at, must_change_password
     FROM users WHERE id=? AND role='staff' LIMIT 1"
);
$accountStatement->execute([$accountId]);
$accountUser = $accountStatement->fetch(PDO::FETCH_ASSOC);
$mustChangePassword = $accountUser
    ? (bool)$accountUser['must_change_password']
    : $mustChangePassword;

if ($accountUser) {
    $accountSalesStatement = $pdo->prepare(
        'SELECT COUNT(*) AS transactions, COALESCE(SUM(total), 0) AS revenue,
                COALESCE(SUM(quantity), 0) AS units
         FROM sales WHERE staff_name=?'
    );
    $accountSalesStatement->execute([$accountUser['username']]);
    $accountSales = $accountSalesStatement->fetch(PDO::FETCH_ASSOC);

    $accountLastSaleStatement = $pdo->prepare(
        'SELECT bill_no, sale_date, total
         FROM sales WHERE staff_name=? ORDER BY created_at DESC, id DESC LIMIT 1'
    );
    $accountLastSaleStatement->execute([$accountUser['username']]);
    $accountLastSale = $accountLastSaleStatement->fetch(PDO::FETCH_ASSOC);
} else {
    $accountSales = ['transactions' => 0, 'units' => 0, 'revenue' => 0];
    $accountLastSale = false;
}

unset($_SESSION['staff_recovery_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token. Request rejected.');
    }

    if (!$accountUser) {
        $errorMessage = 'Account not found. Sign in again.';
    } elseif (!$mustChangePassword) {
        $errorMessage = 'No password change is required.';
    } elseif (($_POST['action'] ?? '') !== 'staff_force_password_change') {
        $errorMessage = 'Change your temporary password before continuing.';
    } else {
        $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (!validPassword($newPassword)) {
            $errorMessage = 'Password: 8+ chars, uppercase, lowercase, number, special character.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMessage = 'Passwords do not match.';
        } else {
            $updatePassword = $pdo->prepare(
                "UPDATE users SET password_hash=?, must_change_password=0 WHERE id=? AND role='staff' AND must_change_password=1"
            );
            $updatePassword->execute([password_hash($newPassword, PASSWORD_DEFAULT), $accountId]);
            if ($updatePassword->rowCount() !== 1) {
                $errorMessage = 'Could not update your password. Please try again.';
            } else {
                $_SESSION['ims_flash_success'] = 'Password changed. You can now continue.';
                header('Location: Staff_dashboard.php', true, 303);
                exit;
            }
        }
    }
}
