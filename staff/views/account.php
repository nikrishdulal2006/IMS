<?php defined('DASHBOARD_CONTROLLER') || exit; ?>
<div class="account-settings">
    <section class="form-card">
        <h2>Contact email</h2>
        <p class="form-hint">Keep an email address where an administrator can contact you about account access.</p>
        <p class="account-email-status">
            <span>Current email</span>
            <strong><?php echo $accountEmail !== '' ? htmlspecialchars($accountEmail, ENT_QUOTES, 'UTF-8') : 'Not set'; ?></strong>
        </p>

        <form method="POST" action="Staff_dashboard.php?view=account">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="account_email_save">
            <div class="form-group">
                <label for="contact-email">New contact email</label>
                <input id="contact-email" type="email" name="email" maxlength="150" autocomplete="email" required
                       value="<?php echo htmlspecialchars(is_string($_POST['email'] ?? null) ? $_POST['email'] : '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label for="contact-password">Current password</label>
                <input id="contact-password" type="password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Save contact email</button>
            </div>
        </form>
    </section>

    <p class="account-settings-note">If you lose access to your account, use Request staff access on the sign-in page. An administrator will contact you.</p>
</div>
