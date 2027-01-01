<?php
defined('LOGIN_CONTROLLER') || exit;

function notifyAdminsOfStaffAccess(PDO $pdo, string $username, string $contactEmail): string
{
    if ((int)($_SESSION['staff_access_requested_at'] ?? 0) > time() - 60) {
        return 'wait';
    }

    $adminEmails = $pdo->query(
        "SELECT email FROM users WHERE role='admin' AND email IS NOT NULL AND email <> ''"
    )->fetchAll(PDO::FETCH_COLUMN);

    $sent = false;
    foreach (array_unique($adminEmails) as $adminEmail) {
        if (sendStaffAccessRequestMail($adminEmail, $username, $contactEmail)) {
            $sent = true;
        }
    }

    if (!$sent) {
        error_log('Staff access request could not be delivered to an administrator.');
        return 'failed';
    }

    $_SESSION['staff_access_requested_at'] = time();
    return 'sent';
}

function setStaffAccessRequestMessage(string $result, string &$successMessage, string &$errorMessage): void
{
    if ($result === 'sent') {
        $successMessage = 'Your access request was emailed to an administrator. They will contact you.';
    } elseif ($result === 'wait') {
        $errorMessage = 'Please wait a minute before sending another request.';
    } else {
        $errorMessage = 'Could not notify an administrator. Please try again later.';
    }
}
