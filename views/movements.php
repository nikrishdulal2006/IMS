<?php
$movementSearch = $movementSearch ?? '';
$movementType = $movementType ?? 'all';
$movementTotalRows = $movementTotalRows ?? 0;
$movementPage = $movementPage ?? 1;
$movementPageSize = $movementPageSize ?? 20;
$movementTotalPages = $movementTotalPages ?? 1;
$movements = $movements ?? [];
?>
<div class="toolbar">
    <form class="search-form movement-filter-form" method="GET" action="dashboard.php" role="search">
        <input type="hidden" name="view" value="movements">
        <label class="sr-only" for="movement-search">Search stock movements</label>
        <input id="movement-search" type="search" name="q" placeholder="Search product or note"
               value="<?php echo htmlspecialchars($movementSearch, ENT_QUOTES, 'UTF-8'); ?>">
        <label class="sr-only" for="movement-type">Movement type</label>
        <select id="movement-type" name="type">
            <?php foreach (['all' => 'All types', 'in' => 'Stock in', 'out' => 'Stock out', 'sale' => 'Sale', 'adjust' => 'Adjustment'] as $type => $label): ?>
                <option value="<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo $movementType === $type ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($movementSearch !== '' || $movementType !== 'all'): ?>
            <a class="btn btn-ghost" href="dashboard.php?view=movements">Clear</a>
        <?php endif; ?>
    </form>
</div>

<p class="table-result-count">
    Showing <?php echo $movementTotalRows === 0 ? 0 : (($movementPage - 1) * $movementPageSize + 1); ?>–<?php echo min($movementPage * $movementPageSize, $movementTotalRows); ?>
    of <?php echo number_format($movementTotalRows); ?> movements
</p>

<div class="table-wrap">
    <?php if (!$movements): ?>
        <div class="empty-state"><p>No stock movements match these filters.</p></div>
    <?php else: ?>
        <table class="data-table movements-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th class="numeric">Change</th>
                    <th class="numeric">Balance after</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $movement): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$movement['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <a class="link-name" href="dashboard.php?view=inventory&amp;id=<?php echo rawurlencode((string)$movement['product_id']); ?>">
                                <?php echo htmlspecialchars((string)$movement['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <span class="cell-desc"><?php echo htmlspecialchars((string)$movement['product_id'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </td>
                        <td class="type-<?php echo htmlspecialchars((string)$movement['type'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ucfirst((string)$movement['type']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="numeric"><?php echo (int)$movement['amount']; ?></td>
                        <td class="numeric"><?php echo (int)$movement['balance_after']; ?></td>
                        <td><?php echo htmlspecialchars((string)($movement['note'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($movementTotalPages > 1): ?>
    <?php
    $movementPageQuery = $_GET;
    unset($movementPageQuery['movement_page']);
    $movementPageUrl = 'dashboard.php?' . http_build_query($movementPageQuery);
    ?>
    <nav class="pagination" aria-label="Stock movement pages">
        <?php if ($movementPage > 1): ?>
            <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($movementPageUrl . '&movement_page=' . ($movementPage - 1), ENT_QUOTES, 'UTF-8'); ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?php echo $movementPage; ?> of <?php echo $movementTotalPages; ?></span>
        <?php if ($movementPage < $movementTotalPages): ?>
            <a class="btn btn-secondary btn-sm" href="<?php echo htmlspecialchars($movementPageUrl . '&movement_page=' . ($movementPage + 1), ENT_QUOTES, 'UTF-8'); ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
