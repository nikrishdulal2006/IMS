<?php defined('DASHBOARD_CONTROLLER') || exit; ?>
<div class="account-settings">
    <?php if ($mustChangePassword): ?>
    <section class="form-card">
        <h2>Change temporary password</h2>
        <p class="form-hint">Your administrator reset your password. Set a new password to continue using your account.</p>
        <form method="POST" action="Staff_dashboard.php?view=account">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="staff_force_password_change">
            <div class="form-group">
                <label for="new-staff-password">New password</label>
                <input id="new-staff-password" type="password" name="new_password" autocomplete="new-password" required>
            </div>
            <div class="form-group">
                <label for="confirm-staff-password">Confirm new password</label>
                <input id="confirm-staff-password" type="password" name="confirm_password" autocomplete="new-password" required>
            </div>
            <p class="form-hint">Use at least 8 characters with uppercase, lowercase, a number, and a symbol.</p>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Change password</button>
            </div>
        </form>
    </section>
    <?php else: ?>
    <section class="form-card">
        <h2>Password reset</h2>
        <p class="form-hint">Contact your administrator to reset your password.</p>
    </section>
    <?php endif; ?>
</div>
