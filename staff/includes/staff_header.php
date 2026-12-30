<?php
/**
 * includes/staff_header.php
 * Shared staff application shell.
 */
require_once __DIR__ . '/../../includes/ui.php';

$pageTitle = $pageTitle ?? 'Staff Dashboard';
$pageSub = $pageSub ?? [];
$view = $view ?? 'list';
$username = (string)($_SESSION['username'] ?? 'Staff');
$initial = strtoupper(substr($username, 0, 1));

$navigation = [
    ['label' => 'Overview', 'view' => 'overview', 'href' => 'Staff_dashboard.php?view=overview', 'icon' => 'overview'],
    ['label' => 'Inventory', 'view' => 'list', 'href' => 'Staff_dashboard.php?view=list', 'icon' => 'products'],
    ['label' => 'Record sale', 'view' => 'sale_add', 'href' => 'Staff_dashboard.php?view=sale_add', 'icon' => 'sales'],
    ['label' => 'My sales', 'view' => 'sales', 'href' => 'Staff_dashboard.php?view=sales', 'icon' => 'reports'],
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
            <a href="Staff_dashboard.php?view=list" class="brand brand-link">
                <span class="brand-mark">I</span>
                <span class="brand-copy">IMS <strong>Nepal</strong><small>Staff workspace</small></span>
            </a>
            <button type="button" class="sidebar-toggle" data-sidebar-toggle
                    aria-label="Collapse navigation" aria-expanded="true" aria-controls="primary-navigation">
                <?php echo uiIcon('menu'); ?>
            </button>
        </div>
        <nav class="nav" id="primary-navigation" aria-label="Main navigation">
            <p class="nav-section-label">Workspace</p>
            <?php foreach ($navigation as $item): ?>
                <a href="<?php echo $item['href']; ?>"
                   class="nav-link<?php echo $view === $item['view'] ? ' active' : ''; ?>"
                   title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                   <?php echo $view === $item['view'] ? 'aria-current="page"' : ''; ?>>
                    <?php echo uiIcon($item['icon']); ?>
                    <span class="nav-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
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
                <span class="profile-copy"><strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong><small>Staff member</small></span>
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
                        <a href="Staff_dashboard.php?view=overview">Workspace</a>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                    </nav>
                <h1>
                    <?php echo $view === 'overview' ? 'Your overview' : htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>
                </h1>
                <p class="topbar-sub">
                    <?php echo htmlspecialchars($pageSub[$view] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </p>
                </div>
            </div>
            <div class="topbar-actions">
                <form class="global-search" method="GET" action="Staff_dashboard.php" role="search">
                    <input type="hidden" name="view" value="list">
                    <label class="sr-only" for="staff-product-search">Search products</label>
                    <?php echo uiIcon('search'); ?>
                    <input id="staff-product-search" type="search" name="q"
                           value="<?php echo htmlspecialchars((string)($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Search products">
                </form>
                <button type="button" class="icon-button theme-toggle" data-theme-toggle
                        aria-label="Switch color theme" aria-pressed="false">
                    <?php echo uiIcon('sun', 'icon theme-sun'); ?>
                    <?php echo uiIcon('moon', 'icon theme-moon'); ?>
                    <span class="sr-only" data-theme-label>Theme</span>
                </button>
            </div>
        </header>
