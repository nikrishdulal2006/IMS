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
 * @var string $period
 * @var array<string, string> $periodLabels
 * @var array{transactions: int|string, revenue: float|string, units: int|string} $periodSales
 * @var list<array{label: string, value: float}> $salesTrend
 * @var list<array{id: int|string, name: string, product_id: string, quantity: int|string}> $lowStockProducts
 * @var list<array{bill_no: string, product_name: string, total: float|string, sale_date: string}> $recentSales
 * @var list<array{product_name: string, units: int|string, revenue: float|string}> $topProducts
 */
$chartValues = array_column($salesTrend, 'value');
$chartMax = max(1, (float)max($chartValues ?: [0]));
$chartCount = max(1, count($salesTrend));
$chartLeft = 32;
$chartTop = 16;
$chartWidth = 720;
$chartHeight = 160;
$chartStep = $chartWidth / $chartCount;
$barWidth = min(22, max(4, $chartStep * 0.62));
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
        <div class="stat-label">Sales, <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="stat-value">Rs. <?php echo number_format((float)$periodSales['revenue'], 2); ?></div>
        <div class="stat-footnote"><?php echo number_format((int)$periodSales['transactions']); ?> bills, <?php echo number_format((int)$periodSales['units']); ?> units sold</div>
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
            <h2>Sales trend</h2>
            <span class="panel-period"><?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php if ((int)$periodSales['transactions'] === 0): ?>
            <div class="empty-state">
                <p>No sales in this period.</p>
                <a class="btn btn-primary" href="dashboard.php?view=sale_add">Record a sale</a>
            </div>
        <?php else: ?>
            <div class="chart-wrap">
                <svg class="sales-chart" viewBox="0 0 780 218" role="img"
                     aria-labelledby="sales-chart-title sales-chart-description">
                    <title id="sales-chart-title">Sales trend for <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></title>
                    <desc id="sales-chart-description">Sales totals in Nepali rupees.</desc>
                    <?php foreach ([0, 1, 2, 3] as $line): ?>
                        <?php $y = $chartTop + ($chartHeight / 3) * $line; ?>
                        <line class="chart-grid-line" x1="<?php echo $chartLeft; ?>" y1="<?php echo $y; ?>"
                              x2="<?php echo $chartLeft + $chartWidth; ?>" y2="<?php echo $y; ?>"></line>
                    <?php endforeach; ?>
                    <?php foreach ($salesTrend as $index => $point): ?>
                        <?php
                        $barHeight = $point['value'] > 0 ? max(2, ($point['value'] / $chartMax) * $chartHeight) : 0;
                        $x = $chartLeft + ($index * $chartStep) + (($chartStep - $barWidth) / 2);
                        $y = $chartTop + $chartHeight - $barHeight;
                        ?>
                        <rect class="chart-bar" x="<?php echo number_format($x, 2, '.', ''); ?>"
                              y="<?php echo number_format($y, 2, '.', ''); ?>"
                              width="<?php echo number_format($barWidth, 2, '.', ''); ?>"
                              height="<?php echo number_format($barHeight, 2, '.', ''); ?>">
                            <title><?php echo htmlspecialchars($point['label'] . ': Rs. ' . number_format($point['value'], 2), ENT_QUOTES, 'UTF-8'); ?></title>
                        </rect>
                        <?php if ($point['label'] !== ''): ?>
                            <text class="chart-label" x="<?php echo number_format($x + ($barWidth / 2), 2, '.', ''); ?>"
                                  y="<?php echo $chartTop + $chartHeight + 20; ?>" text-anchor="middle">
                                <?php echo htmlspecialchars($point['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </text>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </svg>
            </div>
        <?php endif; ?>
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
            <div class="empty-state"><p>No transactions in this period.</p></div>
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
            <div class="empty-state"><p>No product sales in this period.</p></div>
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
