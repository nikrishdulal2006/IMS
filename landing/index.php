<?php
require_once __DIR__ . '/../includes/auth.php';
redirectAuthenticatedUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="A practical inventory and sales workspace for small businesses in Nepal.">
    <title>IMS Nepal | Inventory and sales</title>
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../css/tokens.css?v=2">
    <link rel="stylesheet" href="../css/landing.css?v=1">
</head>
<body class="landing-page">
<header class="landing-header">
    <div class="landing-shell landing-nav">
        <a class="landing-brand" href="index.php" aria-label="IMS Nepal home">
            <span class="landing-brand-mark" aria-hidden="true">I</span>
            <span>IMS <strong>Nepal</strong></span>
        </a>
        <nav class="landing-nav-links" aria-label="Main navigation">
            <a href="#features">Features</a>
            <a href="#workflow">Workflow</a>
            <button type="button" class="landing-theme-toggle" data-theme-toggle
                    aria-label="Switch color theme" aria-pressed="false">
                <svg class="landing-theme-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5 8.5 8.5 0 1 0 20.5 14.5Z"></path>
                </svg>
                <span class="sr-only" data-theme-label>Theme</span>
            </button>
            <a class="btn btn-primary" href="../signin.php">Sign in</a>
        </nav>
    </div>
</header>

<main class="landing-shell">
    <section class="landing-hero">
        <div class="landing-hero-copy">
            <p class="landing-eyebrow">Inventory and sales · Nepal</p>
            <h1>Keep stock and sales clear, day after day.</h1>
            <p class="landing-lead">
                Manage product quantities, record sales with 13% VAT, and review stock movements and reports in one practical workspace.
            </p>
            <div class="landing-actions">
                <a class="btn btn-primary" href="../signin.php">Sign in to IMS</a>
                <a class="btn btn-secondary" href="#features">Explore features</a>
            </div>
            <p class="landing-note">Administrators manage the product catalog and staff accounts.</p>
        </div>

        <aside class="landing-workflow" id="workflow" aria-labelledby="workflow-title">
            <div class="landing-section-label">Daily workflow</div>
            <h2 id="workflow-title">A clear record at each step</h2>
            <ol>
                <li>
                    <span class="workflow-number">01</span>
                    <div><strong>Maintain inventory</strong><small>Update quantities and review stock movement history.</small></div>
                </li>
                <li>
                    <span class="workflow-number">02</span>
                    <div><strong>Record a sale</strong><small>IMS checks available stock and calculates the bill total.</small></div>
                </li>
                <li>
                    <span class="workflow-number">03</span>
                    <div><strong>Review activity</strong><small>Use sales reports and low-stock alerts to guide daily work.</small></div>
                </li>
            </ol>
        </aside>
    </section>

    <section class="landing-features" id="features" aria-labelledby="features-title">
        <div class="landing-section-heading">
            <p class="landing-section-label">What IMS supports</p>
            <h2 id="features-title">The records a shop needs to stay organized.</h2>
        </div>
        <div class="landing-feature-grid">
            <article>
                <h3>Products and stock</h3>
                <p>Keep product details and quantities together. Stock-in and stock-out actions create a movement history, with low-stock alerts at 10 units or fewer.</p>
            </article>
            <article>
                <h3>Sales and bills</h3>
                <p>Record one product per sale, keep customer details with the bill, and print a receipt showing subtotal, 13% VAT, and total.</p>
            </article>
            <article>
                <h3>Reports and staff access</h3>
                <p>Review sales by date, product, or staff member. Administrators manage staff accounts; staff can check stock and record sales.</p>
            </article>
        </div>
    </section>

    <section class="landing-rules" aria-label="Application details">
        <p><strong>13% VAT</strong><span>Calculated on the sale subtotal.</span></p>
        <p><strong>Unique bills</strong><span>Each recorded sale receives its own bill number.</span></p>
        <p><strong>Local stack</strong><span>PHP and MySQL on WAMP or XAMPP.</span></p>
    </section>
</main>

<footer class="landing-footer">
    <div class="landing-shell">
        <span>IMS Nepal</span>
        <span>Inventory and sales management</span>
        <a href="../signin.php">Sign in</a>
    </div>
</footer>
</body>
</html>
