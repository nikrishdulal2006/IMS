<?php
/**
 * login/views/login_page.php - full login / register / forgot-password
 * HTML page. Extracted verbatim from the original login.php (lines 659-1245).
 */
defined('LOGIN_CONTROLLER') || exit;

// defaults; real values come from login/bootstrap.php
$mode = $mode ?? 'login';
$resetStage = $resetStage ?? 'email';
$errorMessage = $errorMessage ?? '';
$successMessage = $successMessage ?? '';

$pageTitles = [

    'login' =>
        'Login',

    'register' =>
        'Create Account',

    'forgot' =>
        'Reset Password'
];
$pageTitle =
    $pageTitles[$mode];

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?php
        echo htmlspecialchars(
            $pageTitle
        );
        ?>
        | IMS Nepal
    </title>

    <script src="assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="css/tokens.css?v=1">
    <link rel="stylesheet" href="css/login.css?v=32">
    <script src="assets/js/auth.js?v=1" defer></script>

</head>
<body>
<div class="auth-shell">
    <div class="auth-tools">
        <a href="landing/index.php" class="auth-brand">IMS <strong>Nepal</strong></a>
        <button type="button" class="auth-theme-toggle" data-theme-toggle
                aria-label="Switch color theme" aria-pressed="false">
            <span class="auth-theme-icon auth-theme-sun" aria-hidden="true">☼</span>
            <span class="auth-theme-icon auth-theme-moon" aria-hidden="true">◐</span>
            <span class="sr-only" data-theme-label>Theme</span>
        </button>
    </div>
    <main class="auth-main">
<div class="lc<?php echo $mode === 'forgot' ? ' lc-compact' : ''; ?>">
    <h1 class="auth-page-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
    <p class="sub">
        <?php if ($mode === 'register'): ?>
            Create an account to record sales as staff.
        <?php elseif ($mode === 'forgot' && $resetStage === 'email'): ?>
            Enter your username and email to receive a reset code.
        <?php elseif ($mode === 'forgot' && $resetStage === 'otp'): ?>
            Enter the verification code sent to your email.
        <?php elseif ($mode === 'forgot' && $resetStage === 'newpass'): ?>
            Choose a new password for your account.
        <?php else: ?>
            Sign in to manage inventory and sales.
        <?php endif; ?>
    </p>
    <!-- =========================================================
         ERROR
    ========================================================== -->

    <?php if (
        $errorMessage
    ): ?>

        <div class="msg me" role="alert">

            <?php
            echo htmlspecialchars(
                $errorMessage
            );
            ?>

        </div>

    <?php endif; ?>
    <!-- =========================================================
         SUCCESS
    ========================================================== -->

    <?php if (
        $successMessage
    ): ?>

        <div class="msg ms" role="status">

            <?php
            echo htmlspecialchars(
                $successMessage
            );
            ?>

        </div>

    <?php endif; ?>
    <!-- =========================================================
         FORM
    ========================================================== -->

    <form
        action="signin.php?action=<?php
            echo htmlspecialchars(
                $mode
            );
        ?>"
        method="POST"
        autocomplete="off"
    >
        <?php echo csrfField(); ?>
        <?php if (
            $mode === 'register'
        ): ?>
            <!-- =================================================
                 REGISTER
            ================================================== -->

            <div class="fg">

                <label for="auth-username">

                    Username

                    <span class="req">
                        *
                    </span>

                </label>
                <input
                    type="text"
                    id="auth-username"
                    name="username"
                    required
                    maxlength="15"
                    value="<?php
                    echo htmlspecialchars(
                        $_POST['username'] ?? ''
                    );
                    ?>"
                >

            </div>
            <div class="fg">

                <label for="auth-email">
                    Email
                </label>
                <input
                    type="email"
                    id="auth-email"
                    name="email"
                    value="<?php
                    echo htmlspecialchars(
                        $_POST['email'] ?? ''
                    );
                    ?>"
                >

            </div>
            <div class="fg">

                <label for="password-register">

                    Password

                    <span class="req">
                        *
                    </span>

                </label>
                <div class="pw-input-wrap">

                    <input
                        type="password"
                        id="password-register"
                        name="password"
                        required
                    >
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-controls="password-register" aria-label="Show password">Show</button>

                </div>
                <small class="ph">

                    8+ chars, uppercase,
                    lowercase, number,
                    special char.

                </small>

            </div>
            <div class="fg">

                <label for="confirm-register">

                    Confirm Password

                    <span class="req">
                        *
                    </span>

                </label>
                <div class="pw-input-wrap">

                    <input
                        type="password"
                        id="confirm-register"
                        name="confirm_password"
                        required
                    >
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-controls="confirm-register" aria-label="Show confirm password">Show</button>

                </div>

            </div>
        <?php elseif (
            $mode === 'forgot' &&
            $resetStage === 'email'
        ): ?>
            <!-- =================================================
                 FORGOT PASSWORD
                 STEP 1
            ================================================== -->

            <div class="fg">

                <label for="auth-username">

                    Username

                    <span class="req">
                        *
                    </span>

                </label>
                <input
                    type="text"
                    id="auth-username"
                    name="username"
                    required
                    maxlength="15"
                    autocomplete="username"
                    value="<?php
                    echo htmlspecialchars(
                        $_POST['username'] ?? ''
                    );
                    ?>"
                >

            </div>
            <div class="fg">

                <label for="auth-email">

                    Email for OTP

                    <span class="req">
                        *
                    </span>

                </label>
                <input
                    type="email"
                    id="auth-email"
                    name="email"
                    required
                    autocomplete="email"
                    value="<?php
                    echo htmlspecialchars(
                        $_POST['email'] ?? ''
                    );
                    ?>"
                >

            </div>
        <?php elseif (
            $mode === 'forgot' &&
            $resetStage === 'otp'
        ): ?>
            <!-- =================================================
                 OTP
                 STEP 2
            ================================================== -->

            <div class="fg">

                <label for="auth-otp">

                    OTP Code

                    <span class="req">
                        *
                    </span>

                </label>
                <input
                    type="text"
                    id="auth-otp"
                    name="otp"
                    required
                    maxlength="6"
                    minlength="6"
                    pattern="[0-9]{6}"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    placeholder="6-digit code"
                >
                <small class="ph">

                    OTP sent to

                    <?php
                    echo htmlspecialchars(
                        $_SESSION[
                            'reset_email'
                        ] ?? ''
                    );
                    ?>.

                    Valid for 2 minutes.

                </small>

            </div>
        <?php elseif (
            $mode === 'forgot' &&
            $resetStage === 'newpass'
        ): ?>
            <!-- =================================================
                 NEW PASSWORD
                 STEP 3
            ================================================== -->

            <div class="fg">

                <label for="password-reset">

                    New Password

                    <span class="req">
                        *
                    </span>

                </label>
                <div class="pw-input-wrap">

                    <input
                        type="password"
                        id="password-reset"
                        name="new_password"
                        required
                    >
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-controls="password-reset" aria-label="Show new password">Show</button>

                </div>
                <small class="ph">

                    8+ chars, uppercase,
                    lowercase, number,
                    special char.

                </small>

            </div>
            <div class="fg">

                <label for="confirm-reset">

                    Confirm Password

                    <span class="req">
                        *
                    </span>

                </label>
                <div class="pw-input-wrap">

                    <input
                        type="password"
                        id="confirm-reset"
                        name="confirm_password"
                        required
                    >
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-controls="confirm-reset" aria-label="Show confirm password">Show</button>

                </div>

            </div>
        <?php else: ?>
            <!-- =================================================
                 LOGIN
            ================================================== -->

            <div class="fg">

                <label for="auth-username">

                    Username

                    <span class="req">
                        *
                    </span>

                </label>
                <input
                    type="text"
                    id="auth-username"
                    name="username"
                    required
                    autocomplete="username"
                    value="<?php
                    echo htmlspecialchars(
                        $_POST['username'] ?? ''
                    );
                    ?>"
                >

            </div>
            <div class="fg">

                <label for="password-login">

                    Password

                    <span class="req">
                        *
                    </span>

                </label>
                <div class="pw-input-wrap">

                    <input
                        type="password"
                        id="password-login"
                        name="password"
                        required
                        autocomplete="current-password"
                    >
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-controls="password-login" aria-label="Show password">Show</button>

                </div>

            </div>
        <?php endif; ?>
        <!-- =========================================================
             BUTTONS
        ========================================================== -->

        <div class="fa">
            <?php if ($mode === 'login'): ?>
                <button
                    type="submit"
                    class="bs"
                    data-submit-button
                >
                    Log In
                </button>
                <div class="auth-link-row">
                    <a
                        href="signin.php?action=register"
                        class="sl"
                    >
                        Create account
                    </a>
                    <a
                        href="signin.php?action=forgot"
                        class="fl"
                    >
                        Forgot password?
                    </a>
                </div>
            <?php elseif (
                $mode === 'register'
            ): ?>
                <button
                    type="submit"
                    class="bs"
                    data-submit-button
                >
                    Create Account
                </button>
                <a
                    href="signin.php?action=login"
                    class="sl"
                >
                    Back to Login
                </a>
            <?php elseif (
                $mode === 'forgot' &&
                $resetStage === 'email'
            ): ?>
                <button
                    type="submit"
                    class="bs"
                    data-submit-button
                >
                    Send OTP
                </button>
                <a
                    href="signin.php?action=login"
                    class="sl"
                >
                    Back to Login
                </a>
            <?php elseif (
                $mode === 'forgot' &&
                $resetStage === 'otp'
            ): ?>
                <button
                    type="submit"
                    class="bs"
                    data-submit-button
                >
                    Verify OTP
                </button>
                <a
                    href="signin.php?action=forgot&restart=1"
                    class="sl"
                >
                    Back
                </a>
            <?php elseif (
                $mode === 'forgot' &&
                $resetStage === 'newpass'
            ): ?>
                <button
                    type="submit"
                    class="bs"
                    data-submit-button
                >
                    Reset Password
                </button>
                <a
                    href="signin.php?action=login"
                    class="sl"
                >
                    Back to Login
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>
    </main>
    <aside class="auth-visual" aria-label="Warehouse shelves and inventory"></aside>
</div>
</body>

</html>
