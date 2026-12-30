<?php

define('LOGIN_CONTROLLER', true);

require_once __DIR__ . '/includes/auth.php';

// Logout is a state-changing action and must be submitted with a valid CSRF token.
if (($_GET['action'] ?? '') === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
    if (!validateCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token. Request rejected.');
    }
    logout();
    header('Location: signin.php');
    exit;
}

require __DIR__ . '/login/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token. Request rejected.');
    }

    $actionMap = [
        'register' => 'register',
        'forgot_email' => 'forgot_email',
        'forgot_otp' => 'forgot_otp',
        'forgot_newpass' => 'forgot_newpass',
        'authenticate' => 'authenticate',
    ];

    if ($mode === 'register') {
        $action = 'register';
    } elseif ($mode === 'forgot') {
        $action = 'forgot_' . $resetStage;
    } else {
        $action = 'authenticate';
    }

    $actionFile = $actionMap[$action] ?? 'authenticate';

    require __DIR__ . '/login/actions/' . $actionFile . '.php';
}

require __DIR__ . '/login/views/login_page.php';
