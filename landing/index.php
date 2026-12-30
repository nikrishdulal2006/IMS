<?php
/**
 * landing/index.php
 * Public home page.
 */
$pageTitle = 'IMS Nepal | Inventory and Sales Management';
$currentPage = 'home';
$extraStyles = ['css/home.css?v=4'];
$extraScripts = ['assets/home.js?v=3'];

require_once __DIR__ . '/../includes/functions.php';

$vatPercent = (int) round(TAX_RATE * 100);
$lowStock = (int) LOW_STOCK_THRESHOLD;
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$products = [
    ['name' => 'Ilam Gold Tea 250g', 'code' => 'TEA-014', 'price' => 250.00, 'stock' => $lowStock],
    ['name' => 'Sona Mansuli Rice 25kg', 'code' => 'RIC-001', 'price' => 2150.00, 'stock' => 18],
    ['name' => 'Mustard Oil 1L', 'code' => 'OIL-006', 'price' => 320.00, 'stock' => 34],
];

$sale = [
    'product' => $products[0]['name'],
    'quantity' => 2,
    'unit_price' => $products[0]['price'],
    'stock_after' => $lowStock,
];
$sale['stock_before'] = $sale['stock_after'] + $sale['quantity'];
$sale['subtotal'] = round($sale['quantity'] * $sale['unit_price'], 2);
$sale['vat'] = round($sale['subtotal'] * TAX_RATE, 2);
$sale['total'] = round($sale['subtotal'] + $sale['vat'], 2);
$sampleSales = [
    ['bill' => 'EXAMPLE-001', 'product' => $sale['product'], 'quantity' => $sale['quantity'], 'total' => $sale['total']],
    ['bill' => 'EXAMPLE-002', 'product' => $products[1]['name'], 'quantity' => 1, 'total' => round($products[1]['price'] * (1 + TAX_RATE), 2)],
    ['bill' => 'EXAMPLE-003', 'product' => $products[2]['name'], 'quantity' => 1, 'total' => round($products[2]['price'] * (1 + TAX_RATE), 2)],
];

require __DIR__ . '/includes/header.php';
?>

<main class="home-page">
    <section class="home-hero">
        <div class="home-wrap home-hero-layout">
            <div class="home-copy">
                <p class="home-eyebrow"><span aria-hidden="true"></span> Inventory and sales for local shops</p>
                <h1>Record a sale.<br><span>Stock updates automatically.</span></h1>
                <p class="home-intro">Keep product quantities, sales and bills together. Save a sale once and IMS updates the stock count for you.</p>
                <div class="home-actions">
                    <a class="home-button" href="../signin.php?action=register">Create your account <span aria-hidden="true">&rarr;</span></a>
                    <a class="home-text-link" href="about.php">See how IMS works</a>
                </div>
                <p class="home-note">Made for one shop, with separate administrator and staff accounts.</p>
            </div>

            <div class="home-preview-wrap">
                <section class="home-preview" aria-label="Illustrative inventory preview">
                    <header class="home-preview-header">
                        <div>
                            <span class="home-preview-label">Dashboard preview</span>
                            <span class="home-preview-caption">Illustrative sample data</span>
                        </div>
                        <span class="home-preview-count">Sample</span>
                    </header>
                    <div class="home-preview-tabs" role="tablist" aria-label="Dashboard preview sections">
                        <button class="home-preview-tab" type="button" role="tab" id="preview-tab-inventory"
                                aria-selected="true" aria-controls="preview-panel-inventory" tabindex="0"
                                data-preview-tab="inventory">Inventory</button>
                        <button class="home-preview-tab" type="button" role="tab" id="preview-tab-sales"
                                aria-selected="false" aria-controls="preview-panel-sales" tabindex="-1"
                                data-preview-tab="sales">Recent sales</button>
                    </div>
                    <div class="home-preview-panel" id="preview-panel-inventory" role="tabpanel"
                         aria-labelledby="preview-tab-inventory" data-preview-panel="inventory">
                    <div class="home-preview-table-wrap">
                        <table class="home-preview-table">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <span class="home-product-name"><?php echo $escape($product['name']); ?></span>
                                            <span class="home-product-code"><?php echo $escape($product['code']); ?></span>
                                        </td>
                                        <td class="home-number">Rs. <?php echo number_format($product['price'], 2); ?></td>
                                        <td class="home-number<?php echo $product['stock'] <= $lowStock ? ' is-low' : ''; ?>">
                                            <?php echo (int) $product['stock']; ?>
                                            <?php if ($product['stock'] <= $lowStock): ?>
                                                <span class="home-stock-label">Low</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    </div>
                    <div class="home-preview-panel" id="preview-panel-sales" role="tabpanel"
                         aria-labelledby="preview-tab-sales" data-preview-panel="sales" hidden>
                        <div class="home-preview-table-wrap">
                            <table class="home-preview-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Example bill</th>
                                        <th scope="col">Product / quantity</th>
                                        <th scope="col">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sampleSales as $sampleSale): ?>
                                        <tr>
                                            <td><span class="home-product-code"><?php echo $escape($sampleSale['bill']); ?></span></td>
                                            <td>
                                                <span class="home-product-name"><?php echo $escape($sampleSale['product']); ?></span>
                                                <span class="home-product-code"><?php echo (int)$sampleSale['quantity']; ?> unit(s)</span>
                                            </td>
                                            <td class="home-number">Rs. <?php echo number_format($sampleSale['total'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <footer class="home-preview-footer">
                        <span>Low-stock alert at <?php echo $lowStock; ?> units or fewer</span>
                        <span>Prices in Rs.</span>
                    </footer>
                </section>

                <div class="home-sale-note" aria-label="Example of stock changing after a sale">
                    <span class="home-sale-mark" aria-hidden="true">&minus;<?php echo (int) $sale['quantity']; ?></span>
                    <span>
                        <strong><?php echo $escape($sale['product']); ?></strong>
                        <small><?php echo (int) $sale['stock_before']; ?> &rarr; <?php echo (int) $sale['stock_after']; ?> in stock after sale</small>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="home-features" id="features">
        <div class="home-wrap">
            <div class="home-section-heading">
                <p class="home-eyebrow"><span aria-hidden="true"></span> The everyday essentials</p>
                <h2>From the product shelf to the sales report.</h2>
                <p>Keep the records that help your shop stay organized, without a stack of separate lists.</p>
            </div>

            <div class="home-feature-grid">
                <article class="home-feature">
                    <span class="home-feature-index">01</span>
                    <h3>Keep stock current</h3>
                    <p>Store product IDs, prices and quantities. Stock movements keep a history of what changed.</p>
                    <a href="about.php#records">About inventory <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="home-feature">
                    <span class="home-feature-index">02</span>
                    <h3>Record sales and print bills</h3>
                    <p>Save the product, quantity and customer. Bills show the subtotal, <?php echo $vatPercent; ?>% VAT and total.</p>
                    <a href="about.php#rules">About sales and bills <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="home-feature">
                    <span class="home-feature-index">03</span>
                    <h3>Find what needs attention</h3>
                    <p>Review sales by day, product or staff member, and get an alert when stock runs low.</p>
                    <a href="about.php#limits">See what IMS includes <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="home-feature">
                    <span class="home-feature-index">04</span>
                    <h3>Follow stock changes</h3>
                    <p>Stock-in, stock-out, sale and adjustment movements keep a history with the resulting balance.</p>
                    <a href="about.php#records">Read about stock records <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="home-feature">
                    <span class="home-feature-index">05</span>
                    <h3>Give staff the right access</h3>
                    <p>Administrators manage the catalog and staff accounts. Staff can check availability and record sales.</p>
                    <a href="about.php#records">Read about account roles <span aria-hidden="true">&rarr;</span></a>
                </article>
                <article class="home-feature">
                    <span class="home-feature-index">06</span>
                    <h3>Keep customer details with a sale</h3>
                    <p>Customer name and phone can be recorded on a bill, or left blank for a walk-in customer.</p>
                    <a href="about.php#records">See what a sale records <span aria-hidden="true">&rarr;</span></a>
                </article>
            </div>
        </div>
    </section>

    <section class="home-workflow" aria-labelledby="home-workflow-title">
        <div class="home-wrap home-workflow-inner">
            <div class="home-workflow-heading">
                <p class="home-eyebrow"><span aria-hidden="true"></span> A simple daily flow</p>
                <h2 id="home-workflow-title">One sale keeps the records in step.</h2>
            </div>
            <ol class="home-steps">
                <li><span>01</span><strong>Choose a product</strong></li>
                <li><span>02</span><strong>Save the sale</strong></li>
                <li><span>03</span><strong>Stock and report update</strong></li>
            </ol>
            <p class="home-vat-note">Example sale: 2 &times; Rs. <?php echo number_format($sale['unit_price'], 2); ?> = Rs. <?php echo number_format($sale['subtotal'], 2); ?> + Rs. <?php echo number_format($sale['vat'], 2); ?> VAT = Rs. <?php echo number_format($sale['total'], 2); ?> total.</p>
        </div>
    </section>

    <section class="home-nepal" aria-labelledby="home-nepal-title">
        <div class="home-wrap home-nepal-inner">
            <div>
                <p class="home-eyebrow"><span aria-hidden="true"></span> Built around everyday shop records</p>
                <h2 id="home-nepal-title">Practical for a local retail counter.</h2>
                <p>Use Nepali rupees, keep the 13% VAT visible on bills, and give staff their own account for permitted tasks.</p>
            </div>
            <ul class="home-nepal-points">
                <li><strong>Know what is on hand</strong><span>Product counts and movement history in one place.</span></li>
                <li><strong>Catch low stock early</strong><span>Alerts appear at 10 units or fewer.</span></li>
                <li><strong>Run on your own server</strong><span>Built for a PHP and MySQL installation such as WAMP or XAMPP.</span></li>
            </ul>
        </div>
    </section>

    <section class="home-faq" aria-labelledby="home-faq-title">
        <div class="home-wrap">
            <div class="home-section-heading">
                <p class="home-eyebrow"><span aria-hidden="true"></span> Frequently asked questions</p>
                <h2 id="home-faq-title">Know what to expect.</h2>
            </div>
            <div class="home-faq-list">
                <details>
                    <summary>Can I use IMS on WAMP or XAMPP?</summary>
                    <p>Yes. IMS is a PHP and MySQL application that can run on a local Apache/PHP server. The database must be configured for your installation.</p>
                </details>
                <details>
                    <summary>Can one sale contain multiple products?</summary>
                    <p>No. A sale currently records one product, so items from a multi-product purchase are entered as separate bills.</p>
                </details>
                <details>
                    <summary>How are VAT and low stock handled?</summary>
                    <p>Sales include the existing 13% VAT calculation. Products at 10 units or fewer are treated as low stock.</p>
                </details>
                <details>
                    <summary>Does IMS take payments or scan barcodes?</summary>
                    <p>No. It records the sale and updates stock; payment processing and barcode scanning are not included.</p>
                </details>
                <details>
                    <summary>Does password recovery need an internet connection?</summary>
                    <p>Reset codes are sent by email, so password recovery requires a working mail relay. Local inventory and sales pages do not load external libraries.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="home-contact">
        <div class="home-wrap home-contact-inner">
            <div>
                <p class="home-eyebrow"><span aria-hidden="true"></span> Get started</p>
                <h2>Bring your product list. Start from there.</h2>
            </div>
            <div class="home-contact-actions">
                <a class="home-button home-button-light" href="../signin.php?action=register">Create your account <span aria-hidden="true">&rarr;</span></a>
                <a class="home-contact-link" href="contact.php">Questions? Contact us</a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
