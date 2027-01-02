<?php
/**
 * dashboard/stats.php - Dashboard stats, alert-banner data, and page titles.
 * Extracted from dashboard.php. Do not open directly - included by dashboard.php.
 *
 * Context variables provided by dashboard.php:
 *
 * @var PDO    $pdo           Database connection (config/db.php)
 * @var string $view          Active view slug (dashboard/bootstrap.php)
 * @var array  $notifications All notifications (dashboard/bootstrap.php)
 */

if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

// dashboard stats
$statsRow = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(quantity), 0) AS total_stock, COALESCE(SUM(price * quantity), 0) AS total_value, SUM(CASE WHEN quantity <= " . LOW_STOCK_THRESHOLD . " THEN 1 ELSE 0 END) AS low_cnt FROM products")->fetch(PDO::FETCH_ASSOC);

$totalProducts = (int)$statsRow['cnt'];
$totalStock = (int)$statsRow['total_stock'];
$totalValue = (float)$statsRow['total_value'];
$lowStockCount = (int)$statsRow['low_cnt'];

$unreadNotifications = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
$sortedNotifications = $notifications;
$bannerNotes = $pdo->query("SELECT * FROM notifications WHERE is_read=0 ORDER BY created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

// alerts (bell + banner) only on views where they are actionable
$showAlerts = in_array($view, ['list', 'inventory', 'notifications'], true);

$pageTitles = [
    'overview' => 'Overview',
    'list' => 'Products', 'add' => 'Add Product', 'edit' => 'Edit Product',
    'sales' => 'Sales history', 'sale_add' => 'Record sale', 'inventory' => 'Product details',
    'movements' => 'Stock movements', 'report' => 'Reports', 'notifications' => 'Notifications',
    'staff' => 'Staff management',
];

$stockFilter = $stockFilter ?? 'all';

$pageTitle = $view === 'list' && $stockFilter === 'low'
    ? 'Low stock'
    : ($pageTitles[$view] ?? 'Dashboard');

if ($view === 'overview') {
    $today = new DateTimeImmutable('today');
    $startDate = $today->format('Y-m-01');
    $endDate = $today->format('Y-m-d');

    $salesStatement = $pdo->prepare(
        'SELECT COUNT(*) AS transactions, COALESCE(SUM(total), 0) AS revenue,
                COALESCE(SUM(quantity), 0) AS units
         FROM sales WHERE sale_date BETWEEN ? AND ?'
    );
    $salesStatement->execute([$startDate, $endDate]);
    $monthSales = $salesStatement->fetch(PDO::FETCH_ASSOC);

    $trendStatement = $pdo->prepare(
        'SELECT DAY(sale_date), SUM(total)
         FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY sale_date'
    );
    $trendStatement->execute([$startDate, $endDate]);
    $dailySales = $trendStatement->fetchAll(PDO::FETCH_KEY_PAIR);

    $salesTrend = [];
    $currentDay = (int)$today->format('j');
    for ($day = 1; $day <= $currentDay; $day++) {
        $salesTrend[] = [
            'label' => $day === 1 || $day % 5 === 0 || $day === $currentDay ? (string)$day : '',
            'value' => (float)($dailySales[$day] ?? 0),
        ];
    }

    $topProductsStatement = $pdo->prepare(
        'SELECT product_name, product_id, SUM(quantity) AS units, SUM(total) AS revenue
         FROM sales WHERE sale_date BETWEEN ? AND ?
         GROUP BY product_name, product_id
         ORDER BY units DESC, revenue DESC LIMIT 5'
    );
    $topProductsStatement->execute([$startDate, $endDate]);
    $topProducts = $topProductsStatement->fetchAll(PDO::FETCH_ASSOC);

    $recentSalesStatement = $pdo->prepare(
        'SELECT id, bill_no, product_name, quantity, total, customer_name, sale_date
         FROM sales WHERE sale_date BETWEEN ? AND ?
         ORDER BY created_at DESC, id DESC LIMIT 6'
    );
    $recentSalesStatement->execute([$startDate, $endDate]);
    $recentSales = $recentSalesStatement->fetchAll(PDO::FETCH_ASSOC);

    $lowStockProducts = $pdo->query(
        'SELECT id, name, product_id, quantity
         FROM products WHERE quantity <= ' . LOW_STOCK_THRESHOLD . '
         ORDER BY quantity ASC, name ASC LIMIT 5'
    )->fetchAll(PDO::FETCH_ASSOC);
}
