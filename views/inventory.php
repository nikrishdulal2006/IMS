<?php
/**
 * views/inventory.php - Single product stock & history detail
 *
 * Requires: $detailProduct, $partMovements, $partSales, LOW_STOCK_THRESHOLD
 */

// nothing to render if no product was loaded
if (empty($detailProduct)) {
    return;
}
?>

<!-- Product summary cards -->
<div class="stats">
    <div class="stat-card">
        <div class="stat-label"><?php echo htmlspecialchars($detailProduct['name']); ?></div>
        <div class="stat-value" style="font-size:1rem;">
            Product-ID: <?php echo htmlspecialchars($detailProduct['product_id']); ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Current Stock</div>
        <div class="stat-value
            <?php echo (int)$detailProduct['quantity'] === 0
                ? 'stock-zero'
                : ((int)$detailProduct['quantity'] <= LOW_STOCK_THRESHOLD
                    ? 'stock-low' : ''); ?>">
            <?php echo (int)$detailProduct['quantity']; ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Price</div>
        <div class="stat-value">
            Rs. <?php echo number_format((float)$detailProduct['price'], 2); ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Category</div>
        <div class="stat-value" style="font-size:1rem;">
            <?php echo htmlspecialchars($detailProduct['category']); ?>
        </div>
    </div>
</div>

<div class="toolbar">
    <a href="dashboard.php?view=edit&id=<?php echo (int)$detailProduct['id']; ?>"
       class="btn btn-secondary">Edit Product</a>
    <form class="stock-adjust-form" method="POST" data-ajax action="dashboard.php?view=inventory&amp;id=<?php echo (int)$detailProduct['id']; ?>">
        <input type="hidden" name="action" value="stock_in">
        <input type="hidden" name="id" value="<?php echo (int)$detailProduct['id']; ?>">
        <input type="hidden" name="return_view" value="inventory">
        <?php echo csrfField(); ?>
        <label class="sr-only" for="stock-in-amount">Quantity to add</label>
        <input id="stock-in-amount" type="number" name="amount" min="1" step="1" required placeholder="Add quantity">
        <button type="submit" class="btn btn-secondary">Stock in</button>
    </form>
    <form class="stock-adjust-form" method="POST" data-ajax action="dashboard.php?view=inventory&amp;id=<?php echo (int)$detailProduct['id']; ?>"
          data-confirm="Remove this quantity from available stock?">
        <input type="hidden" name="action" value="stock_out">
        <input type="hidden" name="id" value="<?php echo (int)$detailProduct['id']; ?>">
        <input type="hidden" name="return_view" value="inventory">
        <?php echo csrfField(); ?>
        <label class="sr-only" for="stock-out-amount">Quantity to remove</label>
        <input id="stock-out-amount" type="number" name="amount" min="1" step="1" required placeholder="Remove quantity">
        <button type="submit" class="btn btn-secondary">Stock out</button>
    </form>
</div>

<!-- Description -->
<?php if (!empty($detailProduct['description'])): ?>
    <div class="form-card" style="margin-bottom:1rem;">
        <p style="color:var(--fg);font-size:.9rem;line-height:1.6;">
            <?php echo htmlspecialchars($detailProduct['description']); ?>
        </p>
    </div>
<?php endif; ?>

<!-- Stock movements -->
<?php if (!empty($partMovements)): ?>
    <div class="table-wrap">
        <div class="section-head">Stock Movements</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th class="numeric">Amount</th>
                    <th class="numeric">Balance After</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($partMovements as $m): ?>
                <tr>
                    <td>
                        <span class="badge type-<?php echo htmlspecialchars($m['type']); ?>">
                            <?php echo htmlspecialchars($m['type']); ?>
                        </span>
                    </td>
                    <td class="numeric"><?php echo (int)$m['amount']; ?></td>
                    <td class="numeric"><?php echo (int)$m['balance_after']; ?></td>
                    <td><?php echo htmlspecialchars($m['created_at']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state"><p>No stock movements recorded for this product.</p></div>
<?php endif; ?>

<!-- Sales history for this product -->
<?php if (!empty($partSales)): ?>
    <div class="table-wrap">
        <div class="section-head">Sales History</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Bill #</th>
                    <th class="numeric">Qty</th>
                    <th class="numeric">Total (incl. VAT)</th>
                    <th>Customer</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($partSales as $ps): ?>
                <tr>
                    <td><code><?php echo htmlspecialchars($ps['bill_no']); ?></code></td>
                    <td class="numeric"><?php echo (int)$ps['quantity']; ?></td>
                    <td class="numeric">Rs. <?php echo number_format((float)$ps['total'], 2); ?></td>
                    <td><?php echo htmlspecialchars($ps['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($ps['sale_date']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
