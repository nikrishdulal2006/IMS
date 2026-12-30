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
    'list' => 'Products', 'add' => 'Add Product', 'edit' => 'Modify Product',
    'sales' => 'Sales Report', 'sale_add' => 'Record Sale', 'inventory' => 'Inventory Details',
    'report' => 'Sales Summary', 'notifications' => 'Alerts', 'staff' => 'Manage Staff',
];

$pageSub = [
    'overview' => 'A live view of stock, sales, and activity.',
    'list' => 'Stock counts, inventory value, and low-stock warnings on one screen.',
    'add' => 'Five fields. Your product is trackable the moment you save.',
    'edit' => 'Change price or quantity. Past sales and stock history stay untouched.',
    'sales' => 'Every sale with bill number and PDF invoice.',
    'sale_add' => 'Stock and revenue update the moment you save.',
    'inventory' => 'Full movement and sales history for this Product-ID.',
    'report' => 'Totals by product, by staff, and by day.',
    'notifications' => 'Low-stock warnings, newest first.',
    'staff' => 'Add staff and manage staff accounts.',
];

$pageTitle = $pageTitles[$view] ?? 'Dashboard';

if ($view === 'overview') {
    $period = $_GET['period'] ?? 'month';
    $period = in_array($period, ['day', 'week', 'month', 'year'], true) ? $period : 'month';
    $today = new DateTimeImmutable('today');

    if ($period === 'day') {
        $periodStart = $today;
        $periodEnd = $today;
        $trendSql = 'SELECT HOUR(created_at) AS bucket, SUM(total) AS amount
                     FROM sales WHERE sale_date = ? GROUP BY HOUR(created_at)';
    } elseif ($period === 'week') {
        $periodStart = $today->modify('monday this week');
        $periodEnd = $today;
        $trendSql = 'SELECT sale_date AS bucket, SUM(total) AS amount
                     FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY sale_date';
    } elseif ($period === 'year') {
        $periodStart = $today->setDate((int)$today->format('Y'), 1, 1);
        $periodEnd = $today;
        $trendSql = "SELECT DATE_FORMAT(sale_date, '%Y-%m') AS bucket, SUM(total) AS amount
                     FROM sales WHERE sale_date BETWEEN ? AND ?
                     GROUP BY DATE_FORMAT(sale_date, '%Y-%m')";
    } else {
        $periodStart = $today->modify('first day of this month');
        $periodEnd = $today;
        $trendSql = 'SELECT sale_date AS bucket, SUM(total) AS amount
                     FROM sales WHERE sale_date BETWEEN ? AND ? GROUP BY sale_date';
    }

    $startDate = $periodStart->format('Y-m-d');
    $endDate = $periodEnd->format('Y-m-d');
    $periodLabels = [
        'day' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'year' => 'This year',
    ];

    $salesStatement = $pdo->prepare(
        'SELECT COUNT(*) AS transactions, COALESCE(SUM(total), 0) AS revenue,
                COALESCE(SUM(quantity), 0) AS units
         FROM sales WHERE sale_date BETWEEN ? AND ?'
    );
    $salesStatement->execute([$startDate, $endDate]);
    $periodSales = $salesStatement->fetch(PDO::FETCH_ASSOC);

    $trendStatement = $pdo->prepare($trendSql);
    $trendStatement->execute($period === 'day' ? [$startDate] : [$startDate, $endDate]);
    $trendRows = $trendStatement->fetchAll(PDO::FETCH_ASSOC);
    $trendMap = [];
    foreach ($trendRows as $row) {
        $trendMap[(string)$row['bucket']] = (float)$row['amount'];
    }

    $salesTrend = [];
    if ($period === 'day') {
        for ($hour = 0; $hour < 24; $hour++) {
            $salesTrend[] = [
                'label' => $hour === 0 ? '12a' : ($hour < 12 ? $hour . 'a' : ($hour === 12 ? '12p' : ($hour - 12) . 'p')),
                'value' => $trendMap[(string)$hour] ?? 0.0,
            ];
        }
    } elseif ($period === 'week') {
        for ($day = 0; $day < 7; $day++) {
            $date = $periodStart->modify('+' . $day . ' days');
            $salesTrend[] = ['label' => $date->format('D'), 'value' => $trendMap[$date->format('Y-m-d')] ?? 0.0];
        }
    } elseif ($period === 'year') {
        for ($month = 1; $month <= (int)$today->format('n'); $month++) {
            $bucket = sprintf('%s-%02d', $today->format('Y'), $month);
            $salesTrend[] = [
                'label' => $today->setDate((int)$today->format('Y'), $month, 1)->format('M'),
                'value' => $trendMap[$bucket] ?? 0.0,
            ];
        }
    } else {
        $daysInMonth = (int)$today->format('j');
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $periodStart->setDate(
                (int)$periodStart->format('Y'),
                (int)$periodStart->format('n'),
                $day
            );
            $salesTrend[] = [
                'label' => $day % 5 === 0 || $day === 1 || $day === $daysInMonth ? (string)$day : '',
                'value' => $trendMap[$date->format('Y-m-d')] ?? 0.0,
            ];
        }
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