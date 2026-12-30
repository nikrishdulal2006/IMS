<?php

require_once __DIR__ . '/includes/auth.php';
requireRole('admin');
noCache();

require_once __DIR__ . '/includes/invoice.php';
require_once __DIR__ . '/config/connector.php';
require_once __DIR__ . '/includes/functions.php';

define('DASHBOARD_CONTROLLER', true);

require_once __DIR__ . '/dashboard/helpers.php';
require_once __DIR__ . '/dashboard/bootstrap.php';
require_once __DIR__ . '/dashboard/handlers.php';
require_once __DIR__ . '/dashboard/filters.php';

if ($view === 'list' && ($_GET['export'] ?? '') === 'csv') {
    $exportProducts = $pdo->prepare(
        'SELECT id, name, product_id, category, price, quantity
         FROM products' . $productWhere .
        ' ORDER BY ' . $productSortColumns[$productSort] . ' ' . $productDirection . ', id ASC'
    );
    $exportProducts->execute($productParams);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ims-products-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Unable to open the CSV output stream.');
    }

    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['ID', 'Name', 'Product ID', 'Category', 'Price', 'Quantity'], ',', '"', '\\');
    while ($product = $exportProducts->fetch(PDO::FETCH_NUM)) {
        $safeRow = array_map(static function ($value): string {
            $cell = (string)($value ?? '');
            return preg_match('/^[\t\r\n ]*[=+\-@]/', $cell) ? "'" . $cell : $cell;
        }, $product);
        fputcsv($output, $safeRow, ',', '"', '\\');
    }
    fclose($output);
    exit;
}

if (in_array($view, ['sales', 'report'], true) && ($_GET['export'] ?? '') === 'csv') {
    $exportStatement = $pdo->prepare(
        'SELECT bill_no, sale_date, product_id, product_name, category, quantity,
                unit_price, total, customer_name, customer_phone, staff_name, note
         FROM sales' . $salesWhere .
        ' ORDER BY sale_date DESC, created_at DESC, id DESC'
    );
    $exportStatement->execute($salesParams);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ims-sales-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Unable to open the CSV output stream.');
    }

    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'Bill Number', 'Date', 'Product ID', 'Product', 'Category', 'Quantity',
        'Unit Price', 'Total (incl. VAT)', 'Customer', 'Customer Phone', 'Recorded By', 'Note',
    ], ',', '"', '\\');
    while ($sale = $exportStatement->fetch(PDO::FETCH_NUM)) {
        $safeRow = array_map(static function ($value): string {
            $cell = (string)($value ?? '');
            return preg_match('/^[\t\r\n ]*[=+\-@]/', $cell) ? "'" . $cell : $cell;
        }, $sale);
        fputcsv($output, $safeRow, ',', '"', '\\');
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/dashboard/stats.php';

$customers = $view === 'sale_add' ? getCustomers($pdo) : [];
$saleFormToken = $view === 'sale_add' ? saleFormToken() : '';
if (isset($_SESSION['ims_flash_success'])) {
    $successMessage = (string)$_SESSION['ims_flash_success'];
    unset($_SESSION['ims_flash_success']);
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/views/messages.php';

$viewMap = [
    'overview'     => 'views/dashboard_overview.php',
    'list'          => 'views/products.php',
    'add'           => 'views/add_product.php',
    'edit'          => 'views/edit_product.php',
    'sale_add'      => 'views/record_sale.php',
    'sales'         => 'views/sales_report.php',
    'report'        => 'views/sales_summary.php',
    'notifications' => 'views/alerts.php',
    'staff'         => 'staff/views/staff.php',
    'inventory'     => 'views/inventory.php',
    'movements'     => 'views/movements.php',
];

if (isset($viewMap[$view])) {
    $relativePath = $viewMap[$view];
    $viewFile = __DIR__ . '/' . $relativePath;

    if (file_exists($viewFile)) {
        require $viewFile;
    } else {
        echo '<div class="msg msg-error">View file not found: '
            . htmlspecialchars($relativePath, ENT_QUOTES, 'UTF-8')
            . '</div>';
    }
}

require_once __DIR__ . '/includes/footer.php';