<?php
/**
 * includes/functions.php
 * Constants and helper functions used throughout the dashboard.
 */

define('LOW_STOCK_THRESHOLD', 10);
define('PRODUCT_COUNT_ALERT', 10);
define('TAX_RATE', 0.13);
define('SALE_MAX_TOTAL_CENTS', 999999999999); // sales.total is DECIMAL(12,2).

// Password policy: 8+ chars with lowercase, uppercase, digit, and special char.
define('PASSWORD_RULES', '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/');

function validPassword(string $password): bool
{
    return preg_match(PASSWORD_RULES, $password) === 1;
}

function validUsername(string $username): bool
{
    return preg_match('/^[a-zA-Z0-9]{3,15}$/', $username) === 1;
}


// ── Truncate long strings ─────────────────────────────────────────────────────
function shortText(string $text, int $max = 48): string {
    return strlen($text) <= $max
        ? $text
        : substr($text, 0, $max - 1) . '…';
}

// NOTE: makeBillNo() lives in includes/invoice.php - do NOT redeclare it here.

// ── Log a stock movement ──────────────────────────────────────────────────────
function logMovement(
    PDO $pdo,
    string $productCode,
    string $type,
    int $amt,
    int $bal,
    string $note = ''
): void {
    $pdo->prepare(
        'INSERT INTO movements (product_id, type, amount, balance_after, note)
         VALUES (?, ?, ?, ?, LEFT(?, 255))'
    )->execute([$productCode, $type, $amt, $bal, $note]);
}

/** @param string|int|float $amount */
function moneyToCents($amount): int
{
    $value = trim((string)$amount);
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value)) {
        throw new DomainException('The product price is invalid.');
    }

    $parts = explode('.', $value, 2);
    $whole = (int)$parts[0];
    $fraction = (int)str_pad($parts[1] ?? '', 2, '0');
    return ($whole * 100) + $fraction;
}

function centsToMoney(int $amount): string
{
    return intdiv($amount, 100) . '.' . str_pad((string)($amount % 100), 2, '0', STR_PAD_LEFT);
}

function saleFormToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $now = time();
    $tokens = $_SESSION['sale_form_tokens'] ?? [];
    foreach ($tokens as $token => $issuedAt) {
        if (!is_int($issuedAt) || $now - $issuedAt > 7200) {
            unset($tokens[$token]);
        }
    }

    $token = bin2hex(random_bytes(32));
    $tokens[$token] = $now;
    $_SESSION['sale_form_tokens'] = $tokens;
    return $token;
}

/** @param mixed $submittedToken */
function consumeSaleFormToken($submittedToken): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    $tokens = $_SESSION['sale_form_tokens'] ?? [];
    foreach ($tokens as $token => $issuedAt) {
        if (is_int($issuedAt) && time() - $issuedAt <= 7200 && hash_equals((string)$token, $submittedToken)) {
            unset($tokens[$token]);
            $_SESSION['sale_form_tokens'] = $tokens;
            return true;
        }
    }
    $_SESSION['sale_form_tokens'] = $tokens;
    return false;
}

function recordSale(
    PDO $pdo,
    int $productId,
    int $quantity,
    string $customerName,
    string $customerPhone,
    string $note,
    string $saleDate,
    ?string $staffName = null,
    ?int $displayedPriceCents = null
): array {
    $pdo->beginTransaction();
    try {
        $productStatement = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
        $productStatement->execute([$productId]);
        $product = $productStatement->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new DomainException('Select a valid product.');
        }

        $oldQuantity = (int)$product['quantity'];
        if ($oldQuantity <= 0) {
            throw new DomainException('This product is out of stock. Select another product.');
        }
        if ($quantity < 1 || $quantity > $oldQuantity) {
            throw new DomainException('Not enough stock. Available: ' . $oldQuantity . '.');
        }

        $unitPriceCents = moneyToCents($product['price']);
        // The form price is only a consistency check. Bill from the locked row.
        if ($displayedPriceCents !== null && $displayedPriceCents !== $unitPriceCents) {
            throw new DomainException('The unit price changed. Review the new total and submit again. No sale was recorded.');
        }
        if ($unitPriceCents > intdiv(SALE_MAX_TOTAL_CENTS, $quantity)) {
            throw new DomainException('The sale total exceeds the supported amount.');
        }
        $subtotalCents = $unitPriceCents * $quantity;
        $taxPercent = (int)round(TAX_RATE * 100);
        $taxCents = intdiv(($subtotalCents * $taxPercent) + 50, 100);
        $totalCents = $subtotalCents + $taxCents;
        if ($totalCents > SALE_MAX_TOTAL_CENTS) {
            throw new DomainException('The sale total exceeds the supported amount.');
        }

        $pdo->prepare(
            "INSERT INTO sales (bill_no, product_id, product_name, category, quantity, unit_price, total, customer_name, customer_phone, note, sale_date, staff_name)
             VALUES ('', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $product['product_id'],
            $product['name'],
            $product['category'] ?? 'General',
            $quantity,
            centsToMoney($unitPriceCents),
            centsToMoney($totalCents),
            $customerName,
            $customerPhone,
            $note,
            $saleDate,
            $staffName,
        ]);

        $saleId = (int)$pdo->lastInsertId();
        $billNo = makeBillNo($saleId);
        $pdo->prepare('UPDATE sales SET bill_no=? WHERE id=?')->execute([$billNo, $saleId]);

        $stockUpdate = $pdo->prepare(
            'UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?'
        );
        $stockUpdate->execute([$quantity, (int)$product['id'], $quantity]);
        if ($stockUpdate->rowCount() !== 1) {
            throw new DomainException('Stock changed while saving. Review the available quantity and try again.');
        }

        $newQuantity = $oldQuantity - $quantity;
        logMovement($pdo, $product['product_id'], 'sale', $quantity, $newQuantity, 'Sale ' . $billNo);
        checkStockNotification($pdo, array_merge($product, ['quantity' => $newQuantity]), $oldQuantity, $newQuantity);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'id' => $saleId,
        'bill_no' => $billNo,
        'subtotal' => centsToMoney($subtotalCents),
        'tax' => centsToMoney($taxCents),
        'total' => centsToMoney($totalCents),
    ];
}

// ── Insert a notification record ──────────────────────────────────────────────
function addNotification(
    PDO $pdo,
    string $type,
    string $title,
    string $msg,
    ?string $productCode = null
): void {
    $pdo->prepare(
        'INSERT INTO notifications (type, title, message, product_id, is_read)
         VALUES (?, ?, ?, ?, 0)'
    )->execute([$type, $title, $msg, $productCode]);
}

// ── Fire stock alerts when quantity changes ───────────────────────────────────
function checkStockNotification(
    PDO $pdo,
    array $product,
    int $old,
    int $new
): void {
    $name = $product['name'] ?? 'Product';
    $productId  = $product['product_id']  ?? '';
    $productCode = $productId !== '' ? $productId : null;

    if ($new === 0 && $old > 0) {
        addNotification(
            $pdo,
            'out_of_stock',
            'Out of stock',
            '"' . $name . '" (Product-ID: ' . $productId . ') is out of stock. Please restock.',
            $productCode
        );
        return;
    }

    if ($new > 0 && $new <= LOW_STOCK_THRESHOLD && $old > LOW_STOCK_THRESHOLD) {
        addNotification(
            $pdo,
            'low_stock',
            'Low stock alert',
            '"' . $name . '" (Product-ID: ' . $productId . ') has only ' . $new . ' unit(s) left.',
            $productCode
        );
    }
}

// ── Fire a milestone alert when product count hits target ─────────────────────
function checkProductCountNotification(PDO $pdo, int $count): void {
    if ($count !== PRODUCT_COUNT_ALERT) return;

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM notifications
         WHERE type='product_count' AND message LIKE ?"
    );
    $stmt->execute(['%' . PRODUCT_COUNT_ALERT . '%']);
    if ((int)$stmt->fetchColumn() > 0) return;

    addNotification(
        $pdo,
        'product_count',
        'Product catalog milestone',
        'The system now has ' . PRODUCT_COUNT_ALERT . ' products registered.',
        null
    );
}

// ── Validate + record a sale from the shared Record Sale form ────────────────
// Used by the admin dashboard and the staff dashboard. Reads $_POST,
// validates against stock, and returns [ok, message].
function recordSaleFromPost(PDO $pdo): array
{
    $postString = static function (string $key): string {
        $value = $_POST[$key] ?? '';
        return is_scalar($value) ? trim((string)$value) : '';
    };
    $pid = filter_var($postString('product_id'), FILTER_VALIDATE_INT);
    $qty = $postString('quantity');
    $displayedPrice = $postString('unit_price');
    $note = $postString('note');
    $customerName = $postString('customer_name');
    $customerPhone = $postString('customer_phone');
    if ($pid === false || $pid < 1) {
        return ['ok' => false, 'message' => 'Select a valid product.'];
    }
    if (!preg_match('/^\d+$/', $qty) || (int)$qty < 1) {
        return ['ok' => false, 'message' => 'Quantity must be a whole number of at least 1.'];
    }
    if ($customerName === '') {
        return ['ok' => false, 'message' => 'Customer name is required.'];
    }
    if (preg_match('/^.{1,120}$/us', $customerName) !== 1) {
        return ['ok' => false, 'message' => 'Customer name must be 120 characters or fewer.'];
    }
    if (preg_match('/^\p{L}[\p{L}\p{M}]*(?: +\p{L}[\p{L}\p{M}]*)*$/u', $customerName) !== 1) {
        return ['ok' => false, 'message' => 'Customer name can contain letters and spaces only.'];
    }
    if (preg_match('/^.{0,40}$/us', $customerPhone) !== 1) {
        return ['ok' => false, 'message' => 'Phone must be 40 characters or fewer.'];
    }
    if ($customerPhone !== '' && !preg_match('/^\+?(?=.*\p{Nd})[\p{Nd} ()\-.]+$/u', $customerPhone)) {
        return ['ok' => false, 'message' => 'Enter a valid phone number or leave it blank.'];
    }
    if (preg_match('/^.{0,255}$/us', $note) !== 1) {
        return ['ok' => false, 'message' => 'Note must be 255 characters or fewer.'];
    }
    if ($displayedPrice === '') {
        // Without JavaScript the first submission fills the read-only price.
        return ['ok' => false, 'message' => 'No sale was recorded. Review the unit price below and submit again to confirm.'];
    }

    try {
        $sale = recordSale(
            $pdo,
            (int)$pid,
            (int)$qty,
            $customerName,
            $customerPhone,
            $note,
            date('Y-m-d'),
            $_SESSION['username'] ?? 'admin',
            moneyToCents($displayedPrice)
        );
    } catch (DomainException $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }

    return ['ok' => true, 'message' => 'Sale recorded. Bill No: ' . $sale['bill_no'] . '.'];
}
