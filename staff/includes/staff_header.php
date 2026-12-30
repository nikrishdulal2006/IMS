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
$staffPageDescription = $view === 'sale_add'
    ? 'Create a clean bill and keep stock in sync.'
    : ($view === 'sales' ? 'Review the sales you have recorded.' : 'Your focused workspace for products and sales.');

$navigationGroups = [
    'Workspace' => [
        ['label' => 'Overview', 'view' => 'overview', 'href' => 'Staff_dashboard.php?view=overview', 'icon' => 'overview'],
    ],
    'Inventory' => [
        ['label' => 'Products', 'view' => 'list', 'href' => 'Staff_dashboard.php?view=list', 'icon' => 'products'],
    ],
    'Sales' => [
        ['label' => 'Record sale', 'view' => 'sale_add', 'href' => 'Staff_dashboard.php?view=sale_add', 'icon' => 'sales'],
        ['label' => 'My sales', 'view' => 'sales', 'href' => 'Staff_dashboard.php?view=sales', 'icon' => 'history'],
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
            <a href="Staff_dashboard.php?view=list" class="brand brand-link">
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
                       class="nav-link<?php echo $view === $item['view'] ? ' active' : ''; ?>"
                       title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                       <?php echo $view === $item['view'] ? 'aria-current="page"' : ''; ?>>
                        <?php echo uiIcon($item['icon']); ?>
                        <span class="nav-label"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-tip">
                <span class="sidebar-tip-icon"><?php echo uiIcon('spark'); ?></span>
                <span><strong>Good habit</strong><small>Record each sale while it is fresh.</small></span>
            </div>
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
                <div class="page-heading-copy">
                    <div class="page-kicker"><span></span> IMS NEPAL <b>•</b> STAFF WORKSPACE</div>
                    <h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="page-subtitle"><?php echo htmlspecialchars($staffPageDescription, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php if ($view !== 'sale_add'): ?>
                    <a class="btn btn-primary topbar-cta" href="Staff_dashboard.php?view=sale_add" aria-label="Record a sale"><?php echo uiIcon('plus'); ?> <span>Record sale</span></a>
                <?php endif; ?>
                <button type="button" class="icon-button theme-toggle" data-theme-toggle
                        aria-label="Switch color theme" aria-pressed="false">
                    <?php echo uiIcon('sun', 'icon theme-sun'); ?>
                    <?php echo uiIcon('moon', 'icon theme-moon'); ?>
                    <span class="sr-only" data-theme-label>Theme</span>
                </button>
            </div>
        </header>
