<?php
/**
 * views/alerts.php - System alerts (renamed from Notifications)
 *
 * Notification data supplied by dashboard/stats.php.
 * @var array $sortedNotifications
 * @var int $unreadNotifications
 */
?>

<div class="alerts-page">
<?php if (!empty($sortedNotifications)): ?>
<div class="toolbar">
    <div class="alert-actions">
        <?php if ((int)$unreadNotifications > 0): ?>
        <form method="POST" action="dashboard.php?view=notifications" data-ajax>
            <?php echo csrfField(); ?>
            <button type="submit" name="action" value="mark_all_read"
                    class="btn btn-secondary">
                Mark All as Read
            </button>
        </form>
        <?php endif; ?>
        <form method="POST" action="dashboard.php?view=notifications"
              data-confirm="Delete all alerts? This cannot be undone.">
            <?php echo csrfField(); ?>
            <button type="submit" name="action" value="clear_notifications"
                    class="btn btn-danger">
                Delete All Alerts
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="alerts-list">
    <?php if (empty($sortedNotifications)): ?>
        <section class="alerts-empty" role="status">
            <div>
                <h2>All clear</h2>
                <p>No notifications to review right now.</p>
            </div>
        </section>
    <?php else: ?>
        <?php foreach ($sortedNotifications as $n): $unread = (int)$n['is_read'] === 0; ?>
            <article class="alert-card<?php echo $unread ? '' : ' is-read'; ?>">
                <div class="alert-card-heading">
                    <div>
                        <div class="alert-card-tags">
                            <span class="alert-type"><?php echo htmlspecialchars(str_replace('_', ' ', $n['type'] ?? 'info')); ?></span>
                            <span class="alert-status <?php echo $unread ? 'badge-unread' : 'badge-read'; ?>">
                                <?php echo $unread ? 'Unread' : 'Read'; ?>
                            </span>
                        </div>
                        <h2><?php echo htmlspecialchars($n['title'] ?? 'Alert'); ?></h2>
                    </div>
                    <time class="alert-date">
                        <?php echo !empty($n['created_at'])
                            ? htmlspecialchars(date('Y-m-d H:i', strtotime($n['created_at'])))
                            : '-'; ?>
                    </time>
                </div>
                <p class="alert-card-message"><?php echo htmlspecialchars($n['message'] ?? ''); ?></p>
                <div class="alert-card-footer">
                    <?php if (!empty($n['product_id'])): ?>
                        <a class="alert-product-link" href="dashboard.php?view=inventory&amp;id=<?php echo urlencode($n['product_id']); ?>">
                            View product
                        </a>
                    <?php endif; ?>
                    <div class="alert-card-actions">
                        <?php if ($unread): ?>
                            <form method="POST" data-ajax>
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">Mark as read</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" data-confirm="Delete this alert?">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="delete_notification">
                            <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</div>
