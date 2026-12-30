<?php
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
<section class="dashboard-hero" aria-labelledby="dashboard-hero-title">
    <div class="hero-copy">
        <span class="hero-eyebrow"><i></i> STORE PULSE <b>•</b> <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></span>
        <h2 id="dashboard-hero-title">Run your stock room with confidence.</h2>
        <p>See what needs attention, record sales in seconds, and keep every shelf ready for the next customer.</p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="dashboard.php?view=sale_add"><?php echo uiIcon('plus'); ?> Record a sale</a>
            <a class="btn btn-hero-secondary" href="dashboard.php?view=add"><?php echo uiIcon('box'); ?> Add product</a>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true">
        <span class="hero-orbit hero-orbit-one"></span>
        <span class="hero-orbit hero-orbit-two"></span>
        <span class="hero-box hero-box-back"><i></i></span>
        <span class="hero-box hero-box-front"><i></i></span>
        <span class="hero-art-badge"><strong><?php echo number_format($totalProducts); ?></strong><small>products tracked</small></span>
    </div>
</section>

<section class="stats" aria-label="Business metrics">
    <article class="stat-card stat-products">
        <div class="stat-top"><span class="stat-icon"><?php echo uiIcon('box'); ?></span><span class="stat-status">Live</span></div>
        <div class="stat-label">Total products</div>
        <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
        <div class="stat-footnote"><?php echo number_format($totalStock); ?> units on your shelves</div>
    </article>
    <article class="stat-card stat-value-card">
        <div class="stat-top"><span class="stat-icon stat-icon-warm"><?php echo uiIcon('wallet'); ?></span><span class="stat-status">Stock value</span></div>
        <div class="stat-label">Inventory value</div>
        <div class="stat-value">Rs. <?php echo number_format($totalValue, 2); ?></div>
        <div class="stat-footnote">At today’s catalogue prices</div>
    </article>
    <article class="stat-card stat-sales">
        <div class="stat-top"><span class="stat-icon stat-icon-blue"><?php echo uiIcon('trend'); ?></span><span class="stat-status"><?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="stat-label">Sales revenue · <?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="stat-value">Rs. <?php echo number_format((float)$periodSales['revenue'], 2); ?></div>
        <div class="stat-footnote"><?php echo number_format((int)$periodSales['transactions']); ?> bills</div>
    </article>
    <article class="stat-card stat-low-stock">
        <div class="stat-top"><span class="stat-icon stat-icon-alert"><?php echo uiIcon('warning'); ?></span><span class="stat-status stat-status-alert">Action needed</span></div>
        <div class="stat-label">Low stock</div>
        <div class="stat-value"><?php echo number_format($lowStockCount); ?></div>
        <div class="stat-footnote"><?php echo LOW_STOCK_THRESHOLD; ?> units or fewer</div>
    </article>
</section>

<section class="overview-grid">
    <article class="overview-panel">
        <div class="overview-panel-heading">
            <div>
                <span class="panel-eyebrow">REVENUE PULSE</span>
                <h2>Sales trend</h2>
            </div>
            <span class="panel-period"><?php echo htmlspecialchars($periodLabels[$period], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php if ((int)$periodSales['transactions'] === 0): ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?php echo uiIcon('trend'); ?></span>
                <p>No sales in this period.</p>
                <small>Record your first sale to bring this chart to life.</small>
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
            <div>
                <span class="panel-eyebrow panel-eyebrow-warm">SHELF HEALTH</span>
                <h2>Low-stock products</h2>
            </div>
            <a class="btn btn-ghost btn-sm" href="dashboard.php?view=list&amp;stock=low">View all <?php echo uiIcon('chevron'); ?></a>
        </div>
        <?php if (!$lowStockProducts): ?>
            <div class="empty-state compact-empty"><span class="empty-state-icon empty-state-icon-success"><?php echo uiIcon('check'); ?></span><p>Every shelf is looking healthy.</p><small>No products need restocking right now.</small></div>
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
        <div class="quick-actions-heading"><span>Fast moves</span><small>Common tasks</small></div>
        <div class="quick-actions">
            <a class="quick-action" href="dashboard.php?view=add"><span class="quick-action-icon"><?php echo uiIcon('plus'); ?></span><span><strong>Add product</strong><small>Grow your catalogue</small></span><?php echo uiIcon('chevron', 'quick-action-arrow'); ?></a>
            <a class="quick-action" href="dashboard.php?view=movements"><span class="quick-action-icon quick-action-icon-warm"><?php echo uiIcon('movement'); ?></span><span><strong>Stock movement</strong><small>Track an adjustment</small></span><?php echo uiIcon('chevron', 'quick-action-arrow'); ?></a>
        </div>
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
