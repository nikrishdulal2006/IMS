<?php defined('DASHBOARD_CONTROLLER') || exit; ?>
<div class="account-settings">
    <section class="form-card">
        <h2>Recovery email</h2>
        <p class="form-hint">Choose an email you can access. We will send a code to verify it before saving.</p>
        <p class="account-email-status">
            <span>Current email</span>
            <strong><?php echo $accountEmail !== '' ? htmlspecialchars($accountEmail, ENT_QUOTES, 'UTF-8') : 'Not set'; ?></strong>
        </p>

        <form method="POST" action="Staff_dashboard.php?view=account">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="account_email_send">
            <div class="form-group">
                <label for="recovery-email">New recovery email</label>
                <input id="recovery-email" type="email" name="email" maxlength="150" autocomplete="email" required
                       value="<?php echo htmlspecialchars(is_string($_POST['email'] ?? null) ? $_POST['email'] : '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label for="recovery-password">Current password</label>
                <input id="recovery-password" type="password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Send verification code</button>
            </div>
        </form>
    </section>

    <?php if ($pendingEmail): ?>
    <section class="form-card">
        <h2>Verify email</h2>
        <p class="form-hint">Enter the 6-digit code sent to <?php echo htmlspecialchars($pendingEmail['email'], ENT_QUOTES, 'UTF-8'); ?>. It expires after 2 minutes.</p>
        <form method="POST" action="Staff_dashboard.php?view=account">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="account_email_verify">
            <div class="form-group">
                <label for="recovery-code">Verification code</label>
                <input id="recovery-code" type="text" name="code" pattern="[0-9]{6}" inputmode="numeric"
                       minlength="6" maxlength="6" autocomplete="one-time-code" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Verify and save</button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <p class="account-settings-note">If you forget your password later, choose Forgot password on the sign-in page and use this email.</p>
</div>
