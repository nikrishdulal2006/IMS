<?php
/**
 * includes/header.php
 * Shared administrator application shell.
 *
 * The overview receives its reporting period from dashboard/stats.php.
 * @var DateTimeImmutable $periodStart
 * @var DateTimeImmutable $periodEnd
 * @var array<string, string> $periodLabels
 * @var string $period
 */
if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

require_once __DIR__ . '/ui.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$pageSub = $pageSub ?? [];
$view = $view ?? 'list';
$stockFilter = $stockFilter ?? 'all';
$lowStockCount = $lowStockCount ?? 0;
$unreadNotifications = $unreadNotifications ?? 0;
$username = (string)($_SESSION['username'] ?? 'Administrator');
$initial = strtoupper(substr($username, 0, 1));

$navigationGroups = [
    'Workspace' => [
        ['label' => 'Overview', 'href' => 'dashboard.php?view=overview', 'icon' => 'overview', 'active' => $view === 'overview'],
    ],
    'Inventory' => [
        ['label' => 'Products', 'href' => 'dashboard.php?view=list', 'icon' => 'products', 'active' => in_array($view, ['list', 'add', 'edit', 'inventory'], true) && !($view === 'list' && $stockFilter === 'low')],
        ['label' => 'Stock movements', 'href' => 'dashboard.php?view=movements', 'icon' => 'movement', 'active' => $view === 'movements'],
        ['label' => 'Low stock', 'href' => 'dashboard.php?view=list&amp;stock=low', 'icon' => 'warning', 'active' => $view === 'list' && $stockFilter === 'low'],
    ],
    'Sales' => [
        ['label' => 'Record sale', 'href' => 'dashboard.php?view=sale_add', 'icon' => 'sales', 'active' => $view === 'sale_add'],
        ['label' => 'Sales history', 'href' => 'dashboard.php?view=sales', 'icon' => 'history', 'active' => $view === 'sales'],
    ],
    'Management' => [
        ['label' => 'Reports', 'href' => 'dashboard.php?view=report', 'icon' => 'reports', 'active' => $view === 'report'],
        ['label' => 'Staff management', 'href' => 'dashboard.php?view=staff', 'icon' => 'staff', 'active' => $view === 'staff'],
        ['label' => 'Notifications', 'href' => 'dashboard.php?view=notifications', 'icon' => 'bell', 'active' => $view === 'notifications'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | IMS Nepal</title>
    <script src="assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="css/tokens.css?v=5">
    <link rel="stylesheet" href="css/app.css?v=25">
    <link rel="stylesheet" href="css/workspace.css?v=7">
    <script src="assets/js/dashboard.js?v=11" defer></script>
    <script src="assets/js/dashboard-ajax.js?v=1" defer></script>
</head>
<body>
<div class="app">
    <aside class="sidebar" aria-label="Application sidebar">
        <div class="sidebar-brand">
            <a href="dashboard.php?view=overview" class="brand brand-link">
                <span class="brand-mark"><?php echo uiIcon('box'); ?></span>
                <span class="brand-copy"><strong>IMS Nepal</strong></span>
            </a>
            <button type="button" class="sidebar-toggle" data-sidebar-toggle
                aria-label="Collapse navigation" aria-expanded="true" aria-controls="primary-navigation">
                <?php echo uiIcon('menu'); ?>
            </button>
        </div>
        <nav class="nav" id="primary-navigation" aria-label="Main navigation">
            <?php foreach ($navigationGroups as $group => $items): ?>
                <div class="nav-group">
                    <?php if ($group !== 'Workspace'): ?>
                        <p class="nav-section-label"><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <?php foreach ($items as $item): ?>
                        <a href="<?php echo $item['href']; ?>"
                           class="nav-link<?php echo $item['active'] ? ' active' : ''; ?>"
                           title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                           aria-label="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                           <?php echo $item['active'] ? 'aria-current="page"' : ''; ?>>
                            <span class="nav-icon"><?php echo uiIcon($item['icon']); ?></span>
                            <span class="nav-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($item['label'] === 'Low stock' && $lowStockCount > 0): ?>
                                <span class="nav-badge"><?php echo (int)$lowStockCount; ?></span>
                            <?php elseif ($item['label'] === 'Notifications' && $unreadNotifications > 0): ?>
                                <span class="nav-badge"><?php echo (int)$unreadNotifications; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-account">
                <div class="sidebar-profile">
                    <span class="profile-avatar"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="profile-copy"><strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong><small>Administrator</small></span>
                </div>
                <form method="POST" action="signin.php?action=logout">
                    <?php echo csrfField(); ?>
                    <button type="submit" class="nav-link logout" aria-label="Sign out" title="Sign out">
                        <?php echo uiIcon('logout'); ?><span class="nav-label">Sign out</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main class="main" data-view="<?php echo htmlspecialchars($view, ENT_QUOTES, 'UTF-8'); ?>">
        <header class="topbar">
            <div class="page-heading">
                <button type="button" class="mobile-menu-toggle" data-sidebar-toggle
                    aria-label="Open navigation" aria-expanded="false" aria-controls="primary-navigation">
                <?php echo uiIcon('menu'); ?>
                </button>
                <div class="page-heading-copy">
                    <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <?php if ($view === 'overview'): ?>
                        <p class="overview-date-range"><?php echo htmlspecialchars($periodStart->format('M j, Y') . ' to ' . $periodEnd->format('M j, Y'), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="topbar-actions">
                <?php if ($view === 'overview'): ?>
                    <form class="dashboard-filter" method="GET" action="dashboard.php">
                        <input type="hidden" name="view" value="overview">
                        <label for="overview-period">Sales period</label>
                        <select id="overview-period" name="period">
                            <?php foreach ($periodLabels as $value => $label): ?>
                                <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $period === $value ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-secondary btn-sm" type="submit">Apply</button>
                    </form>
                <?php endif; ?>
                <?php if ($view !== 'sale_add'): ?>
                    <a class="btn btn-primary topbar-cta" href="dashboard.php?view=sale_add" aria-label="Record a sale"><?php echo uiIcon('plus'); ?> <span>Record sale</span></a>
                <?php endif; ?>
                <a href="dashboard.php?view=notifications" class="icon-button notification-button"
                   aria-label="Notifications<?php echo $unreadNotifications ? ': ' . (int)$unreadNotifications . ' unread' : ''; ?>"
                   title="Notifications">
                <?php echo uiIcon('bell'); ?>
                <?php if ($unreadNotifications > 0): ?><span class="notification-dot"></span><?php endif; ?>
                </a>
                <button type="button" class="icon-button theme-toggle" data-theme-toggle
                    aria-label="Switch color theme" aria-pressed="false">
                <?php echo uiIcon('sun', 'icon theme-sun'); ?>
                <?php echo uiIcon('moon', 'icon theme-moon'); ?>
                <span class="sr-only" data-theme-label>Theme</span>
                </button>
            </div>
        </header>
