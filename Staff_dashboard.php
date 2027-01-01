<?php

require_once __DIR__ . '/includes/auth.php';
requireRole('staff');
noCache();

require_once __DIR__ . '/includes/invoice.php';
require_once __DIR__ . '/config/connector.php';
require_once __DIR__ . '/includes/functions.php';

define('DASHBOARD_CONTROLLER', true);
require_once __DIR__ . '/dashboard/helpers.php';

$staffName = $_SESSION['username'];

$allowedViews = ['overview', 'list', 'sale_add', 'sales', 'account'];
$view = $_GET['view'] ?? 'overview';

if (!in_array($view, $allowedViews, true)) {
    $view = 'overview';
}

$passwordChangeStatement = $pdo->prepare(
    "SELECT must_change_password FROM users WHERE id=? AND role='staff' LIMIT 1"
);
$passwordChangeStatement->execute([(int)($_SESSION['user_id'] ?? 0)]);
$mustChangePassword = (bool)$passwordChangeStatement->fetchColumn();
if ($mustChangePassword) {
    $view = 'account';
}

$errorMessage = '';
$successMessage = '';

if ($view === 'account') {
    require __DIR__ . '/staff/account_settings.php';
}

$productSearch = isset($_GET['q']) && is_scalar($_GET['q']) ? trim((string)$_GET['q']) : '';
$products = [];
if ($view === 'list') {
    $staffProductPage = max(1, (int)($_GET['product_page'] ?? 1));
    $staffProductPageSize = 15;
    $productWhere = '';
    $productParams = [];
    if ($productSearch !== '') {
        $productWhere = " WHERE CONCAT_WS(' ', name, product_id, category, COALESCE(description, '')) LIKE ?";
        $productParams[] = '%' . $productSearch . '%';
    }

    $countProducts = $pdo->prepare('SELECT COUNT(*) FROM products' . $productWhere);
    $countProducts->execute($productParams);
    $staffProductTotalRows = (int)$countProducts->fetchColumn();
    $staffProductTotalPages = max(1, (int)ceil($staffProductTotalRows / $staffProductPageSize));
    $staffProductPage = min($staffProductPage, $staffProductTotalPages);
    $productOffset = ($staffProductPage - 1) * $staffProductPageSize;
    $productStatement = $pdo->prepare(
        'SELECT * FROM products' . $productWhere .
        ' ORDER BY name, id LIMIT ' . $staffProductPageSize . ' OFFSET ' . $productOffset
    );
    $productStatement->execute($productParams);
    $products = $productStatement->fetchAll(PDO::FETCH_ASSOC);
} elseif ($view === 'sale_add') {
    $products = $pdo->query('SELECT * FROM products ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC);
}

$sales = [];
$staffSalesPage = max(1, (int)($_GET['sales_page'] ?? 1));
$staffSalesPageSize = 20;
$staffSalesTotalRows = 0;
$staffSalesTotalPages = 1;
if ($view === 'sales') {
    $countSales = $pdo->prepare('SELECT COUNT(*) FROM sales WHERE staff_name = ?');
    $countSales->execute([$staffName]);
    $staffSalesTotalRows = (int)$countSales->fetchColumn();
    $staffSalesTotalPages = max(1, (int)ceil($staffSalesTotalRows / $staffSalesPageSize));
    $staffSalesPage = min($staffSalesPage, $staffSalesTotalPages);
    $salesOffset = ($staffSalesPage - 1) * $staffSalesPageSize;
    $salesStatement = $pdo->prepare(
        'SELECT * FROM sales WHERE staff_name = ?
         ORDER BY sale_date DESC, created_at DESC, id DESC
         LIMIT ' . $staffSalesPageSize . ' OFFSET ' . $salesOffset
    );
    $salesStatement->execute([$staffName]);
    $sales = $salesStatement->fetchAll(PDO::FETCH_ASSOC);
}

// Allow staff to download only their own invoices.
if (!$mustChangePassword && ($_GET['download'] ?? '') === 'pdf' && isset($_GET['sale_id'])) {
    $sale = getSale($pdo, (int) $_GET['sale_id']);

    if (!$sale || ($sale['staff_name'] ?? '') !== $staffName) {
        http_response_code(404);
        echo 'Bill not found.';
        exit;
    }

    downloadInvoicePdf($sale);
}

// Process a submitted sale.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !$mustChangePassword
    && ($_POST['action'] ?? '') === 'sale'
) {
    if (!validateCsrf()) {
        http_response_code(403);
        exit('Invalid CSRF token. Request rejected.');
    }
    if (!consumeSaleFormToken($_POST['sale_form_token'] ?? null)) {
        $errorMessage = 'This sale form has already been submitted or expired. Review the sale and try again.';
        $view = 'sale_add';
    } else {
        $result = recordSaleFromPost($pdo);
        if ($result['ok']) {
            $_SESSION['ims_flash_success'] = $result['message'];
            header('Location: Staff_dashboard.php?view=sales&sales_page=1', true, 303);
            exit;
        }
        $errorMessage = $result['message'];
        $view = 'sale_add';
    }
}

$customers = $view === 'sale_add'
    ? getCustomers($pdo)
    : [];
$saleFormToken = $view === 'sale_add' ? saleFormToken() : '';
if (isset($_SESSION['ims_flash_success'])) {
    $successMessage = (string)$_SESSION['ims_flash_success'];
    unset($_SESSION['ims_flash_success']);
}

if ($view === 'overview') {
    $monthStart = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $staffSummaryStatement = $pdo->prepare(
        'SELECT COUNT(*) AS transactions, COALESCE(SUM(total), 0) AS revenue,
                COALESCE(SUM(quantity), 0) AS units
         FROM sales WHERE staff_name = ? AND sale_date BETWEEN ? AND ?'
    );
    $staffSummaryStatement->execute([$staffName, $monthStart, $today]);
    $staffMonthSummary = $staffSummaryStatement->fetch(PDO::FETCH_ASSOC);

    $recentSalesStatement = $pdo->prepare(
        'SELECT id, bill_no, product_name, quantity, total, sale_date
         FROM sales WHERE staff_name = ?
         ORDER BY created_at DESC, id DESC LIMIT 5'
    );
    $recentSalesStatement->execute([$staffName]);
    $staffRecentSales = $recentSalesStatement->fetchAll(PDO::FETCH_ASSOC);

    $staffInventorySummary = $pdo->query(
        'SELECT COUNT(*) AS products, COALESCE(SUM(quantity), 0) AS units,
                SUM(CASE WHEN quantity <= ' . LOW_STOCK_THRESHOLD . ' THEN 1 ELSE 0 END) AS low_stock
         FROM products'
    )->fetch(PDO::FETCH_ASSOC);
    $staffLowStockProducts = $pdo->query(
        'SELECT id, name, product_id, quantity
         FROM products WHERE quantity <= ' . LOW_STOCK_THRESHOLD . '
         ORDER BY quantity ASC, name ASC LIMIT 5'
    )->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitles = [
    'overview' => 'Overview',
    'list' => 'Inventory',
    'sale_add' => 'Record Sale',
    'sales' => 'My Sales',
    'account' => 'My account',
];

$dashboardScript = 'Staff_dashboard.php';
$pageTitle = $pageTitles[$view];

require_once __DIR__ . '/staff/includes/staff_header.php';
?>

<?php require __DIR__ . '/views/messages.php'; ?>

<?php
$viewMap = [
    'overview' => 'staff/views/staff_overview.php',
    'list' => 'staff/views/staff_products.php',
    'sale_add' => 'views/record_sale.php',
    'sales' => 'staff/views/staff_sales.php',
    'account' => 'staff/views/account.php',
];

$viewFile = __DIR__ . '/' . $viewMap[$view];

if (file_exists($viewFile)) {
    require_once $viewFile;
}
?>

</main>
</div>
</body>
</html>
