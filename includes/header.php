<?php
/**
 * includes/header.php
 * Shared administrator application shell.
 */
require_once __DIR__ . '/ui.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$pageSub = $pageSub ?? [];
$view = $view ?? 'list';
$unreadNotifications = $unreadNotifications ?? 0;
$username = (string)($_SESSION['username'] ?? 'Administrator');
$initial = strtoupper(substr($username, 0, 1));
$pageDescriptions = [
    'overview' => 'A clear pulse on your products, sales, and shelves.',
    'list' => 'Keep your catalogue accurate and easy to find.',
    'add' => 'Add a new item to your store catalogue.',
    'edit' => 'Update product details without losing its history.',
    'sales' => 'Review bills and understand what is moving.',
    'sale_add' => 'Create a clean bill and keep stock in sync.',
    'inventory' => 'See the complete story behind a product.',
    'movements' => 'Trace every stock-in, stock-out, and adjustment.',
    'report' => 'Turn your sales data into practical decisions.',
    'notifications' => 'Stay ahead of restocking and store alerts.',
    'staff' => 'Manage the people who keep your store moving.',
];
$pageDescription = $pageDescriptions[$view] ?? 'Your simple inventory workspace for Nepal.';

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
    <link rel="stylesheet" href="css/tokens.css?v=3">
    <link rel="stylesheet" href="css/app.css?v=22">
    <script src="assets/js/dashboard.js?v=10" defer></script>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <a href="dashboard.php?view=overview" class="brand brand-link">
                <span class="brand-mark"><span>I</span><i></i></span>
                <span class="brand-copy"><strong>IMS Nepal</strong><small>Inventory workspace</small></span>
            </a>
            <button type="button" class="sidebar-toggle" data-sidebar-toggle
                aria-label="Collapse navigation" aria-expanded="true" aria-controls="primary-navigation">
                <?php echo uiIcon('menu'); ?>
            </button>
        </div>
        <nav class="nav" id="primary-navigation" aria-label="Main navigation">
            <?php foreach ($navigationGroups as $group => $items): ?>
                <p class="nav-section-label"><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php foreach ($items as $item): ?>
                    <a href="<?php echo $item['href']; ?>"
                       class="nav-link<?php echo $item['active'] ? ' active' : ''; ?>"
                       title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                       <?php echo $item['active'] ? 'aria-current="page"' : ''; ?>>
                        <?php echo uiIcon($item['icon']); ?>
                        <span class="nav-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if ($item['label'] === 'Notifications' && $unreadNotifications > 0): ?>
                            <span class="nav-badge"><?php echo (int)$unreadNotifications; ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-tip">
                <span class="sidebar-tip-icon"><?php echo uiIcon('spark'); ?></span>
                <span><strong>Small tip</strong><small>Restock before items reach <?php echo LOW_STOCK_THRESHOLD; ?> units.</small></span>
            </div>
            <form method="POST" action="signin.php?action=logout">
                <?php echo csrfField(); ?>
                <button type="submit" class="nav-link logout">
                <?php echo uiIcon('logout'); ?><span class="nav-label">Sign out</span>
                </button>
            </form>
            <div class="sidebar-profile">
                <span class="profile-avatar"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="profile-copy"><strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong><small>Administrator</small></span>
            </div>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div class="page-heading">
                <button type="button" class="mobile-menu-toggle" data-sidebar-toggle
                    aria-label="Open navigation" aria-expanded="false" aria-controls="primary-navigation">
                <?php echo uiIcon('menu'); ?>
                </button>
                <div class="page-heading-copy">
                    <div class="page-kicker"><span></span> IMS NEPAL <b>•</b> INVENTORY WORKSPACE</div>
                    <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="page-subtitle"><?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?></p>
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
