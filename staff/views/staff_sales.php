<?php
/**
 * views/staff_sales.php
 * Simple sales history for staff.
 */
?>
<div class="toolbar">
    <div class="toolbar-left"><strong>My Sales</strong></div>
</div>

<p class="table-result-count">
    Showing <?php echo $staffSalesTotalRows === 0 ? 0 : (($staffSalesPage - 1) * $staffSalesPageSize + 1); ?>–<?php echo min($staffSalesPage * $staffSalesPageSize, $staffSalesTotalRows); ?>
    of <?php echo number_format($staffSalesTotalRows); ?> transactions
</p>

<div class="table-wrap">
    <?php if (empty($sales)): ?>
        <div class="empty-state">
            <p>You haven't recorded a sale yet.</p>
            <a href="Staff_dashboard.php?view=sale_add" class="btn btn-primary">Record Your First Sale</a>
        </div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Bill</th>
                    <th>Product</th>
                    <th class="numeric">Qty</th>
                    <th class="numeric">Total</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><?php echo htmlspecialchars($sale['bill_no']); ?></td>
                    <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                    <td class="numeric"><?php echo (int)$sale['quantity']; ?></td>
                    <td class="numeric">Rs. <?php echo number_format((float)$sale['total'], 2); ?></td>
                    <td><?php echo htmlspecialchars($sale['sale_date']); ?></td>
                    <td>
                        <a href="Staff_dashboard.php?download=pdf&sale_id=<?php echo (int)$sale['id']; ?>"
                           class="btn btn-sm btn-secondary">Download PDF</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($staffSalesTotalPages > 1): ?>
    <?php
    $staffSalesPageQuery = $_GET;
    unset($staffSalesPageQuery['sales_page']);
    $staffSalesPageUrl = 'Staff_dashboard.php?' . http_build_query($staffSalesPageQuery);
    ?>
    <nav class="pagination" aria-label="My sales pages">
        <?php if ($staffSalesPage > 1): ?>
            <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($staffSalesPageUrl . '&sales_page=' . ($staffSalesPage - 1), ENT_QUOTES, 'UTF-8'); ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?php echo $staffSalesPage; ?> of <?php echo $staffSalesTotalPages; ?></span>
        <?php if ($staffSalesPage < $staffSalesTotalPages): ?>
            <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($staffSalesPageUrl . '&sales_page=' . ($staffSalesPage + 1), ENT_QUOTES, 'UTF-8'); ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
