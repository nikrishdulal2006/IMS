<?php
/**
 * views/record_sale.php - Record a new sale
 *
 * @var array $products
 * @var string $saleFormToken
 */
$dashboardScript = $dashboardScript ?? 'dashboard.php';
$postedValue = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_scalar($value) ? (string)$value : '';
};
$selectedProductId = $postedValue('product_id');
$selectedPrice = '';
$hasStock = false;
foreach ($products ?? [] as $product) {
    if ((int)$product['quantity'] > 0) {
        $hasStock = true;
        if ((string)$product['id'] === $selectedProductId) {
            $selectedPrice = (string)$product['price'];
        }
    }
}
?>
<div class="form-card sale-entry-card">
    <div class="sale-card-heading">
        <h2>Sale details</h2>
    </div>

    <?php if (!$hasStock): ?>
        <div class="empty-state">
            <?php if (empty($products) && ($_SESSION['role'] ?? '') === 'admin'): ?>
                <p>You need a product before you can record a sale.</p>
                <a href="dashboard.php?view=add" class="btn btn-primary">Add Your First Product</a>
            <?php else: ?>
                <p>No products are in stock.</p>
                <a href="<?php echo htmlspecialchars($dashboardScript); ?>?view=list" class="btn btn-secondary">View inventory</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <form method="POST" action="<?php echo htmlspecialchars($dashboardScript); ?>?view=sale_add">
            <input type="hidden" name="action" value="sale">
            <input type="hidden" name="sale_form_token"
                   value="<?php echo htmlspecialchars($saleFormToken ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo csrfField(); ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_name">Customer Name <span class="req">*</span></label>
                    <div class="customer-select-wrap">
                        <input type="text" id="customer_name" name="customer_name" class="customer-select-input"
                               value="<?php echo htmlspecialchars($postedValue('customer_name'), ENT_QUOTES, 'UTF-8'); ?>"
                               autocomplete="off" maxlength="120" placeholder="Search or enter customer name"
                               role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="customerList"
                               pattern="\p{L}[\p{L}\p{M}]*(?: +\p{L}[\p{L}\p{M}]*)*"
                               title="Use letters and spaces only." required>
                        <div class="pid-list" id="customerList" role="listbox" aria-label="Matching customers"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="customer_phone">Phone</label>
                    <input type="tel" id="customer_phone" name="customer_phone" autocomplete="off"
                           value="<?php echo htmlspecialchars($postedValue('customer_phone'), ENT_QUOTES, 'UTF-8'); ?>"
                           maxlength="40" pattern=" *\+?(?=.*\p{Nd})[\p{Nd} \(\)\-.]+"
                           title="Enter a valid phone number or leave it blank.">
                </div>

                <div class="form-group full">
                    <label for="product_id">Product <span class="req">*</span></label>
                    <select id="product_id" name="product_id" required>
                        <option value="">Select a product</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?php echo (int)$p['id']; ?>"
                                    <?php echo (int)$p['quantity'] <= 0 ? 'disabled' : ((string)$p['id'] === $selectedProductId ? 'selected' : ''); ?>
                                    data-price="<?php echo htmlspecialchars((string)$p['price'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-stock="<?php echo (int)$p['quantity']; ?>">
                                <?php echo htmlspecialchars(
                                    $p['name']
                                    . ' (' . $p['product_id'] . ')'
                                    . ((int)$p['quantity'] > 0 ? ' · Stock: ' . $p['quantity'] : ' · Out of stock')
                                ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity <span class="req">*</span></label>
                    <input type="number" id="quantity" name="quantity"
                           min="1" step="1" required
                           value="<?php echo htmlspecialchars($postedValue('quantity') ?: '1', ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="form-group">
                    <label for="unit_price">Unit Price (Rs.)</label>
                    <input type="number" id="unit_price" name="unit_price"
                           step="0.01" min="0" required readonly
                           value="<?php echo htmlspecialchars($selectedPrice, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="form-group">
                    <label for="sale_date">Sale Date</label>
                    <input type="date" id="sale_date" name="sale_date"
                           value="<?php echo date('Y-m-d'); ?>" readonly>
                </div>

                <div class="form-group">
                    <label for="sale_note">Note</label>
                    <input type="text" id="sale_note" name="note"
                           value="<?php echo htmlspecialchars($postedValue('note'), ENT_QUOTES, 'UTF-8'); ?>"
                           maxlength="255" placeholder="Optional">
                </div>
            </div>

            <!-- Live VAT preview -->
            <div id="tax-preview" aria-live="polite"
                 class="sale-tax-preview"
                 data-vat-percent="<?php echo (int)round(TAX_RATE * 100); ?>"
                 data-max-total="<?php echo SALE_MAX_TOTAL_CENTS; ?>"
                 style="display:none;">
                <span>Subtotal: <strong id="prev-sub">Rs.0.00</strong></span>
                &nbsp;|&nbsp;
                <span>VAT 13%: <strong id="prev-tax">Rs.0.00</strong></span>
                &nbsp;|&nbsp;
                <span>Total: <strong id="prev-total">Rs.0.00</strong></span>
            </div>

            <div class="form-actions">
                <a href="<?php echo htmlspecialchars($dashboardScript); ?>?view=sales" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">Record Sale</button>
            </div>
        </form>
    <?php endif; ?>
</div>
