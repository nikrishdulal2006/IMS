<?php
defined('DASHBOARD_CONTROLLER') || exit;

/**
 * @var array|false $accountUser
 * @var bool $mustChangePassword
 * @var array $accountSales
 * @var array|false $accountLastSale
 */
?>
<div class="account-settings">
    <section class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <h2>Account details</h2>
                <p>Your staff account information</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <tbody>
                    <tr><th>Username</th><td><?php echo $accountUser ? htmlspecialchars((string)$accountUser['username'], ENT_QUOTES, 'UTF-8') : 'Unavailable'; ?></td></tr>
                    <tr><th>Staff number</th><td><?php echo $accountUser && $accountUser['staff_number'] !== null ? htmlspecialchars((string)$accountUser['staff_number'], ENT_QUOTES, 'UTF-8') : 'Not assigned'; ?></td></tr>
                    <tr><th>Email</th><td><?php echo $accountUser && $accountUser['email'] ? htmlspecialchars((string)$accountUser['email'], ENT_QUOTES, 'UTF-8') : 'Not set'; ?></td></tr>
                    <tr><th>Member since</th><td><?php echo $accountUser ? htmlspecialchars((string)$accountUser['created_at'], ENT_QUOTES, 'UTF-8') : 'Unavailable'; ?></td></tr>
                    <tr><th>Account status</th><td><?php echo $mustChangePassword ? 'Password change required' : 'Active'; ?></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="stats staff-stats" aria-label="Account sales summary">
        <article class="stat-card">
            <div class="stat-label">All-time sales</div>
            <div class="stat-value">Rs. <?php echo number_format((float)$accountSales['revenue'], 2); ?></div>
            <div class="stat-footnote"><?php echo number_format((int)$accountSales['transactions']); ?> bills</div>
        </article>
        <article class="stat-card">
            <div class="stat-label">Units recorded</div>
            <div class="stat-value"><?php echo number_format((int)$accountSales['units']); ?></div>
            <div class="stat-footnote">Across all sales</div>
        </article>
        <article class="stat-card">
            <div class="stat-label">Last sale</div>
            <div class="stat-value"><?php echo $accountLastSale ? htmlspecialchars((string)$accountLastSale['bill_no'], ENT_QUOTES, 'UTF-8') : 'None'; ?></div>
            <div class="stat-footnote">
                <?php echo $accountLastSale
                    ? htmlspecialchars((string)$accountLastSale['sale_date'], ENT_QUOTES, 'UTF-8') . ' · Rs. ' . number_format((float)$accountLastSale['total'], 2)
                    : 'No transactions yet'; ?>
            </div>
        </article>
    </section>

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
