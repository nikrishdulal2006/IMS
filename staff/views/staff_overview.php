<section class="overview-heading">
    <div>
        <p class="overview-kicker">Month to date</p>
        <h2>Your work at a glance</h2>
    </div>
</section>

<section class="stats" aria-label="Personal sales and inventory metrics">
    <article class="stat-card">
        <div class="stat-label">My sales this month</div>
        <div class="stat-value">Rs. <?php echo number_format((float)$staffMonthSummary['revenue'], 2); ?></div>
        <div class="stat-footnote">
            <?php echo number_format((int)$staffMonthSummary['transactions']); ?> bills ·
            <?php echo number_format((int)$staffMonthSummary['units']); ?> units
        </div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Available products</div>
        <div class="stat-value"><?php echo number_format((int)$staffInventorySummary['products']); ?></div>
        <div class="stat-footnote"><?php echo number_format((int)$staffInventorySummary['units']); ?> stock units available</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Low-stock items</div>
        <div class="stat-value"><?php echo number_format((int)$staffInventorySummary['low_stock']); ?></div>
        <div class="stat-footnote">At or below <?php echo LOW_STOCK_THRESHOLD; ?> units</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Quick action</div>
        <div class="stat-value"><a class="btn btn-primary" href="Staff_dashboard.php?view=sale_add">Record a sale</a></div>
        <div class="stat-footnote">Stock and bill totals update when saved</div>
    </article>
</section>

<section class="overview-lists">
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <h2>Recent sales</h2>
                <p>Your latest recorded transactions</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="Staff_dashboard.php?view=sales">My sales</a>
        </div>
        <?php if (!$staffRecentSales): ?>
            <div class="empty-state">
                <p>You haven't recorded a sale yet.</p>
                <a class="btn btn-primary" href="Staff_dashboard.php?view=sale_add">Record your first sale</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Bill</th><th>Product</th><th>Total</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($staffRecentSales as $sale): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($sale['bill_no'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?php echo htmlspecialchars($sale['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>Rs. <?php echo number_format((float)$sale['total'], 2); ?></td>
                            <td><?php echo htmlspecialchars($sale['sale_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <h2>Stock availability</h2>
                <p>Items requiring attention</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="Staff_dashboard.php?view=list">Inventory</a>
        </div>
        <?php if (!$staffLowStockProducts): ?>
            <div class="empty-state"><p>All products are above the low-stock threshold.</p></div>
        <?php else: ?>
            <ul class="overview-list">
                <?php foreach ($staffLowStockProducts as $product): ?>
                    <li>
                        <strong>
                            <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>
                            <small class="cell-desc"><?php echo htmlspecialchars($product['product_id'], ENT_QUOTES, 'UTF-8'); ?></small>
                        </strong>
                        <span class="<?php echo (int)$product['quantity'] === 0 ? 'stock-zero' : 'stock-low'; ?>">
                            <?php echo (int)$product['quantity']; ?> in stock
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</section>
