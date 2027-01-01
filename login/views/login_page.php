<?php
defined('LOGIN_CONTROLLER') || exit;

$mode = $mode ?? 'login';
$resetStage = $resetStage ?? 'email';
$errorMessage = $errorMessage ?? '';
$successMessage = $successMessage ?? '';
$pageTitle = $mode === 'forgot' ? 'Reset admin password' : ($mode === 'staff_access' ? 'Request staff access' : 'Sign in');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | IMS Nepal</title>
    <script src="assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="css/tokens.css?v=5">
    <link rel="stylesheet" href="css/login.css?v=38">
    <script src="assets/js/auth.js?v=2" defer></script>
</head>
<body class="auth-page">
    <header class="auth-header">
        <a class="auth-brand" href="index.php" aria-label="IMS Nepal sign in">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="m3.5 7 8.5-4 8.5 4v10L12 21l-8.5-4V7Z"></path>
                <path d="m3.5 7 8.5 4 8.5-4M12 11v10"></path>
            </svg>
            <span>IMS Nepal</span>
        </a>
        <button class="auth-theme-toggle" type="button" data-theme-toggle
                aria-label="Switch color theme" aria-pressed="false">
            <svg class="auth-theme-icon auth-theme-sun" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="4"></circle>
                <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
            </svg>
            <svg class="auth-theme-icon auth-theme-moon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5 8.5 8.5 0 1 0 20.5 14.5Z"></path>
            </svg>
            <span class="sr-only" data-theme-label>Theme</span>
        </button>
    </header>
    <main class="auth-main">
        <section class="auth-panel" aria-labelledby="auth-title">
            <?php if ($mode === 'forgot'): ?>
                <p class="auth-eyebrow">Admin account recovery</p>
            <?php elseif ($mode === 'staff_access'): ?>
                <p class="auth-eyebrow">Staff account help</p>
            <?php endif; ?>
            <h1 id="auth-title"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if ($errorMessage !== ''): ?>
                <div class="auth-message auth-message-error" role="alert">
                    <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <?php if ($successMessage !== ''): ?>
                <div class="auth-message auth-message-success" role="status">
                    <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form action="signin.php?action=<?php echo htmlspecialchars($mode, ENT_QUOTES, 'UTF-8'); ?>"
                  method="POST" autocomplete="on">
                <?php echo csrfField(); ?>
                <?php if ($mode === 'login'): ?>
                    <div class="auth-field">
                        <label for="auth-username">Username</label>
                        <input type="text" id="auth-username" name="username" required
                               autocomplete="username" autofocus
                               value="<?php echo htmlspecialchars(is_scalar($_POST['username'] ?? '') ? (string)($_POST['username'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="auth-field">
                        <div class="auth-field-heading">
                            <label for="password-login">Password</label>
                            <a class="auth-recovery-link" href="signin.php?action=forgot">Admin forgot password?</a>
                        </div>
                        <div class="auth-password-field">
                            <input type="password" id="password-login" name="password" required
                                   autocomplete="current-password">
                            <button type="button" class="password-toggle" data-password-toggle
                                    aria-controls="password-login" aria-label="Show password">Show</button>
                        </div>
                    </div>
                    <button class="auth-submit" type="submit" data-submit-button>Sign in</button>
                    <div class="auth-switch">
                        <span>Staff member locked out?</span>
                        <a href="signin.php?action=staff_access">Request access from an admin</a>
                    </div>
                <?php elseif ($mode === 'staff_access'): ?>
                    <p class="auth-help">Tell us how an administrator can reach you. We will email them your request; they will help you regain access.</p>
                    <div class="auth-field">
                        <label for="auth-username">Staff username</label>
                        <input type="text" id="auth-username" name="username" required maxlength="15"
                               autocomplete="username"
                               value="<?php echo htmlspecialchars(is_scalar($_POST['username'] ?? '') ? (string)($_POST['username'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="auth-field">
                        <label for="auth-email">Contact email</label>
                        <input type="email" id="auth-email" name="email" required maxlength="150" autocomplete="email"
                               value="<?php echo htmlspecialchars(is_scalar($_POST['email'] ?? '') ? (string)($_POST['email'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <button class="auth-submit" type="submit" data-submit-button>Email administrator</button>
                    <a class="auth-back-link" href="signin.php">Back to sign in</a>
                <?php elseif ($resetStage === 'email'): ?>
                    <p class="auth-help">Enter your admin username and account email. We will send a short-lived reset code to that address.</p>
                    <div class="auth-field">
                        <label for="auth-username">Admin username</label>
                        <input type="text" id="auth-username" name="username" required maxlength="15"
                               autocomplete="username"
                               value="<?php echo htmlspecialchars(is_scalar($_POST['username'] ?? '') ? (string)($_POST['username'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="auth-field">
                        <label for="auth-email">Admin email</label>
                        <input type="email" id="auth-email" name="email" required maxlength="150" autocomplete="email"
                               value="<?php echo htmlspecialchars(is_scalar($_POST['email'] ?? '') ? (string)($_POST['email'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <button class="auth-submit" type="submit" data-submit-button>Send admin reset code</button>
                    <a class="auth-back-link" href="signin.php">Back to sign in</a>
                    <div class="auth-switch">
                        <span>Staff member?</span>
                        <a href="signin.php?action=staff_access">Ask an admin for access</a>
                    </div>
                <?php elseif ($resetStage === 'otp'): ?>
                    <p class="auth-help">Enter the 6-digit admin reset code sent to <?php echo htmlspecialchars((string)($_SESSION['reset_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>. It expires after 2 minutes.</p>
                    <div class="auth-field">
                        <label for="auth-otp">Verification code</label>
                        <input type="text" id="auth-otp" name="otp" required minlength="6" maxlength="6"
                               pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code">
                    </div>
                    <button class="auth-submit" type="submit" data-submit-button>Verify code</button>
                    <a class="auth-back-link" href="signin.php?action=forgot&amp;restart=1">Start again</a>
                <?php else: ?>
                    <p class="auth-help">Choose a new password for your admin account.</p>
                    <div class="auth-field">
                        <label for="password-reset">New password</label>
                        <div class="auth-password-field">
                            <input type="password" id="password-reset" name="new_password" required
                                   autocomplete="new-password">
                            <button type="button" class="password-toggle" data-password-toggle
                                    aria-controls="password-reset" aria-label="Show new password">Show</button>
                        </div>
                        <small class="auth-hint">Use at least 8 characters with uppercase, lowercase, a number, and a symbol.</small>
                    </div>
                    <div class="auth-field">
                        <label for="confirm-reset">Confirm password</label>
                        <div class="auth-password-field">
                            <input type="password" id="confirm-reset" name="confirm_password" required
                                   autocomplete="new-password">
                            <button type="button" class="password-toggle" data-password-toggle
                                    aria-controls="confirm-reset" aria-label="Show confirm password">Show</button>
                        </div>
                    </div>
                    <button class="auth-submit" type="submit" data-submit-button>Update password</button>
                    <a class="auth-back-link" href="signin.php">Back to sign in</a>
                <?php endif; ?>
            </form>
        </section>
    </main>
</body>
</html>
