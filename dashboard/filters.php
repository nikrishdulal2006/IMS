<?php
/**
 * Dashboard search, filters, pagination, report aggregation, and item history.
 */

if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

$search = isset($_GET['q']) && is_scalar($_GET['q']) ? trim((string)$_GET['q']) : '';
$filtered = $products ?? [];
$productPage = max(1, (int)($_GET['product_page'] ?? 1));
$productPageSize = 15;
$productTotalRows = 0;
$productTotalPages = 1;
$productSort = isset($_GET['sort']) && is_scalar($_GET['sort']) ? (string)$_GET['sort'] : 'name';
$productSortColumns = [
    'name' => 'name',
    'product_id' => 'product_id',
    'category' => 'category',
    'price' => 'price',
    'quantity' => 'quantity',
    'updated_at' => 'updated_at',
];
if (!isset($productSortColumns[$productSort])) {
    $productSort = 'name';
}
$productDirection = strtolower((string)($_GET['direction'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
$stockFilter = isset($_GET['stock']) && is_scalar($_GET['stock']) ? (string)$_GET['stock'] : 'all';
if (!in_array($stockFilter, ['all', 'low', 'out', 'available'], true)) {
    $stockFilter = 'all';
}

if ($view === 'list') {
    $productConditions = [];
    $productParams = [];

    if ($search !== '') {
        $productConditions[] = "CONCAT_WS(' ', name, product_id, category, COALESCE(description, '')) LIKE ?";
        $productParams[] = '%' . $search . '%';
    }

    if ($stockFilter === 'low') {
        $productConditions[] = 'quantity BETWEEN 1 AND ' . LOW_STOCK_THRESHOLD;
    } elseif ($stockFilter === 'out') {
        $productConditions[] = 'quantity = 0';
    } elseif ($stockFilter === 'available') {
        $productConditions[] = 'quantity > ' . LOW_STOCK_THRESHOLD;
    }

    $productWhere = $productConditions ? ' WHERE ' . implode(' AND ', $productConditions) : '';
    $countProducts = $pdo->prepare('SELECT COUNT(*) FROM products' . $productWhere);
    $countProducts->execute($productParams);
    $productTotalRows = (int)$countProducts->fetchColumn();
    $productTotalPages = max(1, (int)ceil($productTotalRows / $productPageSize));
    $productPage = min($productPage, $productTotalPages);
    $productOffset = ($productPage - 1) * $productPageSize;

    $productStatement = $pdo->prepare(
        'SELECT * FROM products' . $productWhere .
        ' ORDER BY ' . $productSortColumns[$productSort] . ' ' . $productDirection . ', id ASC' .
        ' LIMIT ' . $productPageSize . ' OFFSET ' . $productOffset
    );
    $productStatement->execute($productParams);
    $filtered = $productStatement->fetchAll(PDO::FETCH_ASSOC);
}

$reportFrom = isset($_GET['from']) && is_scalar($_GET['from']) ? trim((string)$_GET['from']) : '';
$reportTo = isset($_GET['to']) && is_scalar($_GET['to']) ? trim((string)$_GET['to']) : '';
$reportProductId = isset($_GET['product_id']) && is_scalar($_GET['product_id']) ? trim((string)$_GET['product_id']) : '';
$reportCategory = isset($_GET['category']) && is_scalar($_GET['category']) ? trim((string)$_GET['category']) : '';

$validDate = static function (string $value): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)) {
        return false;
    }

    return checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
};

if ($reportFrom !== '' && !$validDate($reportFrom)) {
    $errorMessage = 'Enter a valid start date.';
    $reportFrom = '';
}
if ($reportTo !== '' && !$validDate($reportTo)) {
    $errorMessage = 'Enter a valid end date.';
    $reportTo = '';
}
if ($reportFrom !== '' && $reportTo !== '' && $reportFrom > $reportTo) {
    $errorMessage = 'From date cannot be after To date.';
}

$salesConditions = [];
$salesParams = [];
if ($reportFrom !== '') {
    $salesConditions[] = 'sale_date >= ?';
    $salesParams[] = $reportFrom;
}
if ($reportTo !== '') {
    $salesConditions[] = 'sale_date <= ?';
    $salesParams[] = $reportTo;
}
if ($reportProductId !== '') {
    $salesConditions[] = 'product_id = ?';
    $salesParams[] = $reportProductId;
}
if ($reportCategory !== '') {
    $salesConditions[] = 'category = ?';
    $salesParams[] = $reportCategory;
}
$salesWhere = $salesConditions ? ' WHERE ' . implode(' AND ', $salesConditions) : '';

$filteredSales = [];
$salesPage = max(1, (int)($_GET['sales_page'] ?? 1));
$salesPageSize = 20;
$salesTotalRows = 0;
$salesTotalPages = 1;
$reportTotals = ['transactions' => 0, 'units' => 0, 'revenue' => 0.0];
$salesUnits = 0;
$salesTotal = 0.0;
$salesByProduct = [];
$salesByDay = [];
$salesByRecorderProduct = [];

if ($view === 'sales') {
    $countSales = $pdo->prepare('SELECT COUNT(*) FROM sales' . $salesWhere);
    $countSales->execute($salesParams);
    $salesTotalRows = (int)$countSales->fetchColumn();
    $salesTotalPages = max(1, (int)ceil($salesTotalRows / $salesPageSize));
    $salesPage = min($salesPage, $salesTotalPages);
    $salesOffset = ($salesPage - 1) * $salesPageSize;
    $salesStatement = $pdo->prepare(
        'SELECT * FROM sales' . $salesWhere .
        ' ORDER BY sale_date DESC, created_at DESC, id DESC' .
        ' LIMIT ' . $salesPageSize . ' OFFSET ' . $salesOffset
    );
    $salesStatement->execute($salesParams);
    $filteredSales = $salesStatement->fetchAll(PDO::FETCH_ASSOC);
} elseif ($view === 'report') {
    $summaryStatement = $pdo->prepare(
        'SELECT COUNT(*) AS transactions, COALESCE(SUM(quantity), 0) AS units,
                COALESCE(SUM(total), 0) AS revenue
         FROM sales' . $salesWhere
    );
    $summaryStatement->execute($salesParams);
    $reportTotals = $summaryStatement->fetch(PDO::FETCH_ASSOC);
    $salesUnits = (int)$reportTotals['units'];
    $salesTotal = (float)$reportTotals['revenue'];

    $productStatement = $pdo->prepare(
        'SELECT product_name AS name, product_id, SUM(quantity) AS qty, SUM(total) AS total
         FROM sales' . $salesWhere .
        ' GROUP BY product_name, product_id ORDER BY qty DESC, total DESC'
    );
    $productStatement->execute($salesParams);
    $salesByProduct = $productStatement->fetchAll(PDO::FETCH_ASSOC);

    $dayStatement = $pdo->prepare(
        'SELECT sale_date, SUM(quantity) AS qty, SUM(total) AS total
         FROM sales' . $salesWhere .
        ' GROUP BY sale_date ORDER BY sale_date'
    );
    $dayStatement->execute($salesParams);
    foreach ($dayStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $salesByDay[(string)$row['sale_date']] = [
            'qty' => (int)$row['qty'],
            'total' => (float)$row['total'],
        ];
    }

    $recorderExpression = "COALESCE(NULLIF(TRIM(staff_name), ''), 'Admin')";
    $recorderStatement = $pdo->prepare(
        'SELECT ' . $recorderExpression . ' AS recorder, product_name, product_id,
                SUM(quantity) AS qty, SUM(total) AS total
         FROM sales' . $salesWhere .
        ' GROUP BY ' . $recorderExpression . ', product_name, product_id
         ORDER BY recorder, qty DESC'
    );
    $recorderStatement->execute($salesParams);
    foreach ($recorderStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $recorder = (string)$row['recorder'];
        $salesByRecorderProduct[$recorder][] = [
            'name' => $row['product_name'],
            'product_id' => (string)$row['product_id'],
            'qty' => (int)$row['qty'],
            'total' => (float)$row['total'],
        ];
    }
}
ksort($salesByDay);
ksort($salesByRecorderProduct);

$categories = in_array($view, ['sales', 'report'], true)
    ? $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN)
    : [];

$partMovements = [];
$partSales = [];
if ($view === 'inventory' && $detailProduct) {
    $productCode = (string)($detailProduct['product_id'] ?? '');

    $statement = $pdo->prepare(
        'SELECT * FROM movements WHERE product_id = ? ORDER BY created_at DESC, id DESC LIMIT 100'
    );
    $statement->execute([$productCode]);
    $partMovements = $statement->fetchAll(PDO::FETCH_ASSOC);

    $statement = $pdo->prepare(
        'SELECT * FROM sales WHERE product_id = ? ORDER BY sale_date DESC, created_at DESC, id DESC LIMIT 100'
    );
    $statement->execute([$productCode]);
    $partSales = $statement->fetchAll(PDO::FETCH_ASSOC);
}

$movementSearch = isset($_GET['q']) && is_scalar($_GET['q'])
    ? substr(trim((string)$_GET['q']), 0, 100)
    : '';
$movementType = isset($_GET['type']) && is_scalar($_GET['type'])
    ? (string)$_GET['type']
    : 'all';
if (!in_array($movementType, ['all', 'in', 'out', 'sale', 'adjust'], true)) {
    $movementType = 'all';
}
$movementPage = max(1, (int)($_GET['movement_page'] ?? 1));
$movementPageSize = 20;
$movementTotalRows = 0;
$movementTotalPages = 1;
$movements = [];

if ($view === 'movements') {
    $movementConditions = [];
    $movementParams = [];
    if ($movementSearch !== '') {
        $movementConditions[] = "CONCAT_WS(' ', p.name, m.product_id, m.note, m.type) LIKE ?";
        $movementParams[] = '%' . $movementSearch . '%';
    }
    if ($movementType !== 'all') {
        $movementConditions[] = 'm.type = ?';
        $movementParams[] = $movementType;
    }
    $movementWhere = $movementConditions ? ' WHERE ' . implode(' AND ', $movementConditions) : '';
    $movementFromSql = ' FROM movements m LEFT JOIN products p ON p.product_id = m.product_id';

    $movementCount = $pdo->prepare('SELECT COUNT(*)' . $movementFromSql . $movementWhere);
    $movementCount->execute($movementParams);
    $movementTotalRows = (int)$movementCount->fetchColumn();
    $movementTotalPages = max(1, (int)ceil($movementTotalRows / $movementPageSize));
    $movementPage = min($movementPage, $movementTotalPages);
    $movementOffset = ($movementPage - 1) * $movementPageSize;

    $movementStatement = $pdo->prepare(
        'SELECT m.id, m.product_id, COALESCE(p.name, \'Product\') AS product_name,
                m.type, m.amount, m.balance_after, m.note, m.created_at' .
        $movementFromSql . $movementWhere .
        ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . $movementPageSize .
        ' OFFSET ' . $movementOffset
    );
    $movementStatement->execute($movementParams);
    $movements = $movementStatement->fetchAll(PDO::FETCH_ASSOC);
}
