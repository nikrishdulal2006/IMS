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

$navigation = [
    ['label' => 'Overview', 'view' => 'overview', 'href' => 'dashboard.php?view=overview', 'icon' => 'overview', 'active' => ['overview']],
    ['label' => 'Products', 'view' => 'list', 'href' => 'dashboard.php?view=list', 'icon' => 'products', 'active' => ['list', 'add', 'edit', 'inventory']],
    ['label' => 'Sales', 'view' => 'sales', 'href' => 'dashboard.php?view=sales', 'icon' => 'sales', 'active' => ['sales', 'sale_add']],
    ['label' => 'Reports', 'view' => 'report', 'href' => 'dashboard.php?view=report', 'icon' => 'reports', 'active' => ['report']],
    ['label' => 'Staff', 'view' => 'staff', 'href' => 'dashboard.php?view=staff', 'icon' => 'staff', 'active' => ['staff']],
    ['label' => 'Alerts', 'view' => 'notifications', 'href' => 'dashboard.php?view=notifications', 'icon' => 'bell', 'active' => ['notifications']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | IMS Nepal</title>
    <script src="assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="css/tokens.css?v=1">
    <link rel="stylesheet" href="css/app.css?v=11">
    <script src="assets/js/dashboard.js?v=9" defer></script>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <a href="dashboard.php?view=overview" class="brand brand-link">
                <span class="brand-mark">I</span>
                <span class="brand-copy">IMS <strong>Nepal</strong><small>Inventory workspace</small></span>
            </a>
            <button type="button" class="sidebar-toggle" data-sidebar-toggle
                aria-label="Collapse navigation" aria-expanded="true" aria-controls="primary-navigation">
                <?php echo uiIcon('menu'); ?>
            </button>
        </div>
        <nav class="nav" id="primary-navigation" aria-label="Main navigation">
            <p class="nav-section-label">Workspace</p>
            <?php foreach ($navigation as $item): ?>
                <?php $active = in_array($view, $item['active'], true); ?>
                <a href="<?php echo $item['href']; ?>"
                   class="nav-link<?php echo $active ? ' active' : ''; ?>"
                   title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                   <?php echo $active ? 'aria-current="page"' : ''; ?>>
                <?php echo uiIcon($item['icon']); ?>
                <span class="nav-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php if ($item['view'] === 'notifications' && $unreadNotifications > 0): ?>
                    <span class="nav-badge"><?php echo (int)$unreadNotifications; ?></span>
                <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <a href="index.php" class="nav-link">
                <?php echo uiIcon('globe'); ?><span class="nav-label">Public website</span>
            </a>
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
                <div>
                <nav class="breadcrumbs" aria-label="Breadcrumb">
                    <a href="dashboard.php?view=overview">Workspace</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                </nav>
                <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="topbar-sub"><?php echo htmlspecialchars($pageSub[$view] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <div class="topbar-actions">
                <form class="global-search" method="GET" action="dashboard.php" role="search">
                <input type="hidden" name="view" value="list">
                <label class="sr-only" for="global-product-search">Search products</label>
                <?php echo uiIcon('search'); ?>
                <input id="global-product-search" type="search" name="q"
                       value="<?php echo $view === 'list' ? htmlspecialchars((string)($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?>"
                       placeholder="Search products">
                <kbd>/</kbd>
                </form>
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
