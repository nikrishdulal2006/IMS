<?php
/**
 * views/products.php - Product list
 *
 * Requires: $filtered, $search, $totalProducts, $totalStock,
 *           $totalValue, $lowStockCount, LOW_STOCK_THRESHOLD
 */

// defensive defaults - $search/$filtered are normally set by dashboard/filters.php
$search = $search ?? '';
$filtered = $filtered ?? [];
$productPage = $productPage ?? 1;
$productPageSize = $productPageSize ?? 15;
$productTotalRows = $productTotalRows ?? count($filtered);
$productTotalPages = $productTotalPages ?? 1;
$productSort = $productSort ?? 'name';
$productDirection = $productDirection ?? 'ASC';
$stockFilter = $stockFilter ?? 'all';

?>

<div class="toolbar">
    <form class="search-form" method="GET" action="dashboard.php">
        <input type="hidden" name="view" value="list">
        <input type="search" name="q"
               placeholder="Search products..."
               value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
        <label class="sr-only" for="product-stock-filter">Stock level</label>
        <select id="product-stock-filter" name="stock">
            <option value="all" <?php echo $stockFilter === 'all' ? 'selected' : ''; ?>>All stock</option>
            <option value="low" <?php echo $stockFilter === 'low' ? 'selected' : ''; ?>>Low stock</option>
            <option value="out" <?php echo $stockFilter === 'out' ? 'selected' : ''; ?>>Out of stock</option>
            <option value="available" <?php echo $stockFilter === 'available' ? 'selected' : ''; ?>>Healthy stock</option>
        </select>
        <label class="sr-only" for="product-sort">Sort products by</label>
        <select id="product-sort" name="sort">
            <option value="name" <?php echo $productSort === 'name' ? 'selected' : ''; ?>>Name</option>
            <option value="product_id" <?php echo $productSort === 'product_id' ? 'selected' : ''; ?>>Product ID</option>
            <option value="category" <?php echo $productSort === 'category' ? 'selected' : ''; ?>>Category</option>
            <option value="price" <?php echo $productSort === 'price' ? 'selected' : ''; ?>>Price</option>
            <option value="quantity" <?php echo $productSort === 'quantity' ? 'selected' : ''; ?>>Stock</option>
        </select>
        <label class="sr-only" for="product-direction">Sort direction</label>
        <select id="product-direction" name="direction">
            <option value="asc" <?php echo $productDirection === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
            <option value="desc" <?php echo $productDirection === 'DESC' ? 'selected' : ''; ?>>Descending</option>
        </select>
        <button type="submit" class="btn btn-secondary">Search</button>
        <?php if ($search !== '' || $stockFilter !== 'all' || $productSort !== 'name' || $productDirection !== 'ASC'): ?>
            <a href="dashboard.php?view=list" class="btn btn-ghost">Clear</a>
        <?php endif; ?>
    </form>
    <div class="toolbar-right">
        <?php
        $productExportQuery = $_GET;
        unset($productExportQuery['product_page']);
        $productExportQuery['export'] = 'csv';
        ?>
        <a href="dashboard.php?<?php echo htmlspecialchars(http_build_query($productExportQuery), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-secondary">Export CSV</a>
        <a href="dashboard.php?view=sale_add" class="btn btn-secondary">Record Sale</a>
        <a href="dashboard.php?view=add"      class="btn btn-primary">+ Add Product</a>
    </div>
</div>

<p class="table-result-count">
    Showing <?php echo $productTotalRows === 0 ? 0 : (($productPage - 1) * $productPageSize + 1); ?>–<?php echo min($productPage * $productPageSize, $productTotalRows); ?>
    of <?php echo number_format($productTotalRows); ?> products
</p>

<div class="table-wrap">
    <?php if (empty($filtered)): ?>
        <div class="empty-state">
            <?php if ($search !== '' || $stockFilter !== 'all'): ?>
                <p>No products match these filters.</p>
                <a href="dashboard.php?view=list" class="btn btn-secondary">Clear Search</a>
            <?php else: ?>
                <p>No products yet. Add one to start tracking stock.</p>
                <a href="dashboard.php?view=add" class="btn btn-primary">Add Your First Product</a>
            <?php endif; ?>
        </div>

        <?php if ($productTotalPages > 1): ?>
            <?php
            $productPageQuery = $_GET;
            unset($productPageQuery['product_page']);
            $productPageUrl = 'dashboard.php?' . http_build_query($productPageQuery);
            ?>
            <nav class="pagination" aria-label="Product pages">
                <?php if ($productPage > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($productPageUrl . '&product_page=' . ($productPage - 1), ENT_QUOTES, 'UTF-8'); ?>">Previous</a>
                <?php endif; ?>
                <span>Page <?php echo $productPage; ?> of <?php echo $productTotalPages; ?></span>
                <?php if ($productPage < $productTotalPages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($productPageUrl . '&product_page=' . ($productPage + 1), ENT_QUOTES, 'UTF-8'); ?>">Next</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <table class="data-table products-table" aria-label="Products">
            <thead>
                <tr>
                    <th class="product-row-id">ID</th>
                    <th>Name</th>
                    <th class="product-code-col">Product-ID</th>
                    <th class="product-category-col">Category</th>
                    <th class="numeric product-price-col">Price</th>
                    <th class="numeric product-stock-col">Stock</th>
                    <th class="numeric product-total-col">Total</th>
                    <th class="product-actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($filtered as $p): ?>
                <tr>
                    <td class="product-row-id"><?php echo (int)$p['id']; ?></td>

                    <td class="product-mobile-name">
                        <a class="link-name"
                           href="dashboard.php?view=inventory&id=<?php echo (int)$p['id']; ?>">
                            <?php echo htmlspecialchars($p['name']); ?>
                        </a>
                        <small class="product-list-code"><?php echo htmlspecialchars($p['product_id']); ?></small>
                        <?php if (!empty($p['description'])): ?>
                            <div class="cell-desc">
                                <?php echo htmlspecialchars(shortText($p['description'])); ?>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td class="product-code-col"><code><?php echo htmlspecialchars($p['product_id']); ?></code></td>

                    <td class="product-category-col">
                        <span class="badge"><?php echo htmlspecialchars($p['category']); ?></span>
                    </td>

                    <td class="numeric product-price-col"><span class="product-mobile-label" aria-hidden="true">Price </span>Rs. <?php echo number_format((float)$p['price'], 2); ?></td>
                    <td class="numeric product-stock-col">
                        <span class="product-mobile-label" aria-hidden="true">Stock </span>
                        <span class="stock
                            <?php echo (int)$p['quantity'] === 0
                                ? 'stock-zero'
                                : ((int)$p['quantity'] <= LOW_STOCK_THRESHOLD
                                    ? 'stock-low' : ''); ?>">
                            <?php echo (int)$p['quantity']; ?>
                        </span>
                    </td>

                    <td class="numeric product-total-col">Rs. <?php echo number_format((float)$p['price'] * (int)$p['quantity'], 2); ?></td>

                    <td class="row-actions product-actions-col">
                        <a href="dashboard.php?view=inventory&id=<?php echo (int)$p['id']; ?>"
                           class="btn btn-sm btn-info">Details</a>
                        <a href="dashboard.php?view=edit&id=<?php echo (int)$p['id']; ?>"
                           class="btn btn-sm btn-secondary">Edit</a>
                        <form method="POST" class="inline-form"
                              data-confirm="Delete this product?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id"     value="<?php echo (int)$p['id']; ?>">
                            <?php echo csrfField(); ?>
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>