<?php
/**
 * views/staff_products.php
 * Simple product listing for staff.
 */
?>
<div class="toolbar">
    <div class="toolbar-left">
        <strong>Inventory</strong>
        <?php if ($productSearch !== ''): ?>
            <a href="Staff_dashboard.php?view=list" class="btn btn-ghost btn-sm">Clear search</a>
        <?php endif; ?>
    </div>
    <div class="toolbar-right">
        <a href="Staff_dashboard.php?view=sale_add" class="btn btn-primary">Record Sale</a>
    </div>
</div>

<p class="table-result-count">
    Showing <?php echo $staffProductTotalRows === 0 ? 0 : (($staffProductPage - 1) * $staffProductPageSize + 1); ?>–<?php echo min($staffProductPage * $staffProductPageSize, $staffProductTotalRows); ?>
    of <?php echo number_format($staffProductTotalRows); ?> products
</p>

<div class="table-wrap">
    <?php if (empty($products)): ?>
        <div class="empty-state"><p><?php echo $productSearch !== '' ? 'No products match your search.' : 'No products yet. The admin adds products from the admin dashboard.'; ?></p></div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Product_ID</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['product_id']); ?></td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td>Rs.<?php echo number_format((float)$product['price'], 2); ?></td>
                    <td>
                        <span class="stock <?php echo (int)$product['quantity'] === 0 ? 'stock-zero' : ((int)$product['quantity'] <= LOW_STOCK_THRESHOLD ? 'stock-low' : ''); ?>">
                            <?php echo (int)$product['quantity']; ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($staffProductTotalPages > 1): ?>
    <?php
    $staffProductPageQuery = $_GET;
    unset($staffProductPageQuery['product_page']);
    $staffProductPageUrl = 'Staff_dashboard.php?' . http_build_query($staffProductPageQuery);
    ?>
    <nav class="pagination" aria-label="Inventory pages">
        <?php if ($staffProductPage > 1): ?>
            <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($staffProductPageUrl . '&product_page=' . ($staffProductPage - 1), ENT_QUOTES, 'UTF-8'); ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?php echo $staffProductPage; ?> of <?php echo $staffProductTotalPages; ?></span>
        <?php if ($staffProductPage < $staffProductTotalPages): ?>
            <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($staffProductPageUrl . '&product_page=' . ($staffProductPage + 1), ENT_QUOTES, 'UTF-8'); ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
