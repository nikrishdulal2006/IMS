<?php
if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

/**
 * Overview data supplied by dashboard/stats.php.
 *
 * @var int $totalProducts
 * @var int $totalStock
 * @var float $totalValue
 * @var int $lowStockCount
 * @var array{transactions: int|string, revenue: float|string, units: int|string} $monthSales
 * @var array{transactions: int|string, revenue: float|string, units: int|string} $todaySales
 * @var list<array{id: int|string, name: string, product_id: string, quantity: int|string}> $lowStockProducts
 * @var list<array{bill_no: string, product_name: string, total: float|string, sale_date: string}> $recentSales
 * @var list<array{product_name: string, units: int|string, revenue: float|string}> $topProducts
 */
?>
<div class="dashboard-overview">
<section class="stats" aria-label="Business metrics">
    <article class="stat-card">
        <div class="stat-label">Total products</div>
        <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
        <div class="stat-footnote"><?php echo number_format($totalStock); ?> units in stock</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Inventory value</div>
        <div class="stat-value">Rs. <?php echo number_format($totalValue, 2); ?></div>
        <div class="stat-footnote">Current price times quantity</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Sales this month</div>
        <div class="stat-value">Rs. <?php echo number_format((float)$monthSales['revenue'], 2); ?></div>
        <div class="stat-footnote"><?php echo number_format((int)$monthSales['transactions']); ?> bills, <?php echo number_format((int)$monthSales['units']); ?> units sold</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Low stock</div>
        <div class="stat-value"><?php echo number_format($lowStockCount); ?></div>
        <div class="stat-footnote"><a href="dashboard.php?view=list&amp;stock=low">View products at or below <?php echo LOW_STOCK_THRESHOLD; ?> units</a></div>
    </article>
</section>

<section class="overview-grid">
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <h2>Today's sales</h2>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=sales">Sales history</a>
        </div>
        <ul class="overview-list">
            <li>
                <span>Revenue</span>
                <strong>Rs. <?php echo number_format((float)$todaySales['revenue'], 2); ?></strong>
            </li>
            <li>
                <span>Bills recorded</span>
                <strong><?php echo number_format((int)$todaySales['transactions']); ?></strong>
            </li>
            <li>
                <span>Units sold</span>
                <strong><?php echo number_format((int)$todaySales['units']); ?></strong>
            </li>
        </ul>
    </article>

    <article class="overview-panel">
        <div class="overview-panel-heading">
            <h2>Low-stock products</h2>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=list&amp;stock=low">View all</a>
        </div>
        <?php if (!$lowStockProducts): ?>
            <div class="empty-state"><p>No products need restocking.</p></div>
        <?php else: ?>
            <ul class="overview-list">
                <?php foreach ($lowStockProducts as $product): ?>
                    <li>
                        <strong>
                            <a class="link-name" href="dashboard.php?view=inventory&amp;id=<?php echo (int)$product['id']; ?>">
                                <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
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

<section class="overview-lists">
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <h2>Recent transactions</h2>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=sales">Sales history</a>
        </div>
        <?php if (!$recentSales): ?>
            <div class="empty-state"><p>No transactions this month.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Bill</th><th>Product</th><th class="numeric">Total</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($sale['bill_no'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?php echo htmlspecialchars($sale['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="numeric">Rs. <?php echo number_format((float)$sale['total'], 2); ?></td>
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
            <h2>Top-selling products</h2>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=report">Reports</a>
        </div>
        <?php if (!$topProducts): ?>
            <div class="empty-state"><p>No product sales this month.</p></div>
        <?php else: ?>
            <ul class="overview-list">
                <?php foreach ($topProducts as $product): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span><?php echo number_format((int)$product['units']); ?> sold · Rs. <?php echo number_format((float)$product['revenue'], 2); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</section>
</div>
