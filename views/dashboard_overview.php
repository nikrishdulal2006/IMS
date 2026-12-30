<?php
$chartValues = array_column($salesTrend, 'value');
$chartMax = max(1, (float)max($chartValues ?: [0]));
$chartCount = max(1, count($salesTrend));
$chartLeft = 32;
$chartTop = 18;
$chartWidth = 720;
$chartHeight = 178;
$chartStep = $chartWidth / $chartCount;
$barWidth = min(24, max(5, $chartStep * 0.62));
?>
<section class="overview-heading" aria-label="Dashboard date range">
    <div>
        <p class="overview-kicker"><?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?>
            · <?php echo htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8'); ?> to <?php echo htmlspecialchars($endDate, ENT_QUOTES, 'UTF-8'); ?></p>
        <h2>Business at a glance</h2>
    </div>
    <form class="dashboard-filter" method="GET" action="dashboard.php">
        <input type="hidden" name="view" value="overview">
        <label for="overview-period">Sales period</label>
        <select id="overview-period" name="period" onchange="this.form.submit()">
            <?php foreach ($periodLabels as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo $period === $value ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-secondary" type="submit">Update</button></noscript>
    </form>
</section>

<section class="stats" aria-label="Business metrics">
    <article class="stat-card">
        <div class="stat-label">Products</div>
        <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
        <div class="stat-footnote">In the product catalog</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Inventory value</div>
        <div class="stat-value">Rs. <?php echo number_format($totalValue, 2); ?></div>
        <div class="stat-footnote">Current quantity × product price</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Sales · <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="stat-value">Rs. <?php echo number_format((float)$periodSales['revenue'], 2); ?></div>
        <div class="stat-footnote"><?php echo number_format((int)$periodSales['transactions']); ?> bills · <?php echo number_format((int)$periodSales['units']); ?> units</div>
    </article>
    <article class="stat-card">
        <div class="stat-label">Low stock</div>
        <div class="stat-value"><?php echo number_format($lowStockCount); ?></div>
        <div class="stat-footnote">At or below <?php echo LOW_STOCK_THRESHOLD; ?> units</div>
    </article>
</section>

<section class="overview-grid">
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <h2>Sales trend</h2>
                <p>Recorded bill totals · VAT included</p>
            </div>
            <span class="badge"><?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php if ((int)$periodSales['transactions'] === 0): ?>
            <div class="empty-state">
                <p>No sales in this period yet.</p>
                <a class="btn btn-primary" href="dashboard.php?view=sale_add">Record a sale</a>
            </div>
        <?php else: ?>
            <div class="chart-wrap">
                <svg class="sales-chart" viewBox="0 0 780 250" role="img"
                     aria-labelledby="sales-chart-title sales-chart-description">
                    <title id="sales-chart-title">Sales trend for <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></title>
                    <desc id="sales-chart-description">Daily, hourly, or monthly recorded sales totals in Nepali rupees.</desc>
                    <?php foreach ([0, 1, 2, 3] as $line): ?>
                        <?php $y = $chartTop + ($chartHeight / 3) * $line; ?>
                        <line class="chart-grid-line" x1="<?php echo $chartLeft; ?>" y1="<?php echo $y; ?>" x2="<?php echo $chartLeft + $chartWidth; ?>" y2="<?php echo $y; ?>"></line>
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
                              height="<?php echo number_format($barHeight, 2, '.', ''); ?>"
                              aria-label="<?php echo htmlspecialchars($point['label'] . ': Rs. ' . number_format($point['value'], 2), ENT_QUOTES, 'UTF-8'); ?>">
                            <title><?php echo htmlspecialchars($point['label'] . ': Rs. ' . number_format($point['value'], 2), ENT_QUOTES, 'UTF-8'); ?></title>
                        </rect>
                        <?php if ($point['label'] !== ''): ?>
                            <text class="chart-label" x="<?php echo number_format($x + ($barWidth / 2), 2, '.', ''); ?>"
                                  y="<?php echo $chartTop + $chartHeight + 22; ?>" text-anchor="middle">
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
            <div>
                <h2>Quick actions</h2>
                <p>Common tasks for your shop</p>
            </div>
        </div>
        <div class="quick-actions">
            <a class="quick-action" href="dashboard.php?view=add"><?php echo uiIcon('plus'); ?>Add product</a>
            <a class="quick-action" href="dashboard.php?view=sale_add"><?php echo uiIcon('sales'); ?>Record sale</a>
            <a class="quick-action" href="dashboard.php?view=sales"><?php echo uiIcon('reports'); ?>View sales</a>
            <a class="quick-action" href="dashboard.php?view=staff"><?php echo uiIcon('staff'); ?>Manage staff</a>
        </div>
    </article>
</section>

<section class="overview-lists">
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <h2>Recent transactions</h2>
                <p><?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=sales">All sales</a>
        </div>
        <?php if (!$recentSales): ?>
            <div class="empty-state"><p>No transactions in this period.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Bill</th><th>Product</th><th>Total</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentSales as $sale): ?>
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
                <h2>Stock to review</h2>
                <p>Products at <?php echo LOW_STOCK_THRESHOLD; ?> units or fewer</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=notifications">Alerts</a>
        </div>
        <?php if (!$lowStockProducts): ?>
            <div class="empty-state"><p>All products are above the low-stock threshold.</p></div>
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
            <div>
                <h2>Top-selling products</h2>
                <p>By units sold · <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=report">Open reports</a>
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
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <h2>Inventory snapshot</h2>
                <p>Live totals from the product catalog</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=list">Products</a>
        </div>
        <ul class="overview-list">
            <li><strong>Total stock units</strong><span><?php echo number_format($totalStock); ?></span></li>
            <li><strong>Unread notifications</strong><span><?php echo number_format($unreadNotifications); ?></span></li>
            <li><strong>Low-stock threshold</strong><span><?php echo LOW_STOCK_THRESHOLD; ?> units</span></li>
        </ul>
    </article>
</section>
