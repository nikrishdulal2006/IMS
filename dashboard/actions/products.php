<?php
/**
 * dashboard/actions/products.php - Product POST actions.
 * Extracted from dashboard.php; runs inside the POST branch of handlers.php.
 * Do not open directly - included by dashboard.php → dashboard/handlers.php.
 *
 * Helper functions used: getProduct(), logMovement(),
 *                        checkStockNotification(),                checkProductCountNotification()
 *
 * @var PDO    $pdo            Database connection (config/db.php)
 * @var string $action         POST action name (dashboard/handlers.php)
 * @var string $view           Active view slug (dashboard/bootstrap.php)
 * @var string $errorMessage   Feedback rendered by views/messages.php
 * @var string $successMessage Feedback rendered by views/messages.php
 * @var array|null $detailProduct
 * @var array|null $editProduct
 */

if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

function productNumberError(string $price, ?string $quantity = null): ?string
{
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $price)) {
        return 'Price must be a non-negative amount with up to 2 decimal places.';
    }
    if ($quantity !== null && !preg_match('/^\d+$/', $quantity)) {
        return 'Quantity must be a whole number of 0 or more.';
    }
    if ($quantity !== null && (float)$quantity > 2147483647) {
        return 'Quantity cannot exceed 2,147,483,647.';
    }

    return null;
}

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $productId = trim($_POST['product_id'] ?? '');
    $cat = trim($_POST['category'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $qty = trim($_POST['quantity'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($name === '' || $productId === '' || $price === '' || $qty === '') {
        $errorMessage = 'Name, Product-ID, price, and quantity are required.';
        $view = 'add';
    } elseif (($numberError = productNumberError($price, $qty)) !== null) {
        $errorMessage = $numberError;
        $view = 'add';
    } else {
        $q = (int)$qty;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ? FOR UPDATE');
            $stmt->execute([$productId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $oldQty = (int)$existing['quantity'];
                $newQty = $oldQty + $q;
                $c = $cat !== '' ? $cat : $existing['category'];
                $pdo->prepare('UPDATE products SET quantity = quantity + ?, category = ?, price = ? WHERE id = ?')
                    ->execute([$q, $c, round((float)$price, 2), $existing['id']]);
                if ($q > 0) {
                    logMovement($pdo, $productId, 'in', $q, $newQty, 'Stock in via Add Product');
                }
                checkStockNotification($pdo, array_merge($existing, ['quantity' => $newQty]), $oldQty, $newQty);
                $successMessage = "'{$existing['name']}' already exists: added {$q} units. New quantity: {$newQty}.";
            } else {
                $c = $cat !== '' ? $cat : 'General';
                $pdo->prepare('INSERT INTO products (name, product_id, category, price, quantity, description) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$name, $productId, $c, round((float)$price, 2), $q, $desc]);

                if ($q > 0) {
                    logMovement($pdo, $productId, 'in', $q, $q, 'Initial stock');
                }
                $newProduct = [
                    'name' => $name,
                    'product_id' => $productId,
                    'quantity' => $q,
                ];
                checkStockNotification($pdo, $newProduct, LOW_STOCK_THRESHOLD + 1, $q);
                checkProductCountNotification($pdo, (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn());
                $successMessage = 'Product added successfully.';
            }
            $pdo->commit();
            $view = 'list';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    $price = trim($_POST['price'] ?? '');
    $qty = trim(is_scalar($_POST['quantity'] ?? null) ? (string)$_POST['quantity'] : '');
    $desc = trim($_POST['description'] ?? '');

    $editProduct = getProduct($pdo, $id);
    if ($editProduct && $qty !== '') {
        $editProduct['quantity'] = $qty;
    }

    if (!$editProduct) {
        $errorMessage = 'Product not found.';
        $view = 'list';
    } elseif ($price === '') {
        $errorMessage = 'Price is required.';
        $view = 'edit';
    } elseif ($qty === '') {
        $errorMessage = 'Quantity is required.';
        $view = 'edit';
    } elseif (($numberError = productNumberError($price, $qty)) !== null) {
        $errorMessage = $numberError;
        $view = 'edit';
    } else {
        $newQuantity = (int)$qty;
        $pdo->beginTransaction();
        try {
            $productStatement = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            $productStatement->execute([$id]);
            $product = $productStatement->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                $pdo->rollBack();
                $errorMessage = 'Product not found.';
                $view = 'list';
                $editProduct = null;
            } else {
                $oldQuantity = (int)$product['quantity'];
                $quantityDelta = $newQuantity - $oldQuantity;

                $pdo->prepare('UPDATE products SET price = ?, quantity = ?, description = ? WHERE id = ?')
                    ->execute([round((float)$price, 2), $newQuantity, $desc, $id]);

                if ($quantityDelta !== 0) {
                    $movementNote = $desc !== '' ? $desc : 'Quantity adjusted via Edit Product';
                    logMovement(
                        $pdo,
                        (string)$product['product_id'],
                        $quantityDelta > 0 ? 'in' : 'out',
                        abs($quantityDelta),
                        $newQuantity,
                        $movementNote
                    );
                    checkStockNotification(
                        $pdo,
                        $product,
                        $oldQuantity,
                        $newQuantity
                    );
                }

                $pdo->commit();
                $successMessage = 'Product updated successfully.';
                if ($quantityDelta !== 0) {
                    $successMessage .= ' New quantity: ' . number_format($newQuantity) . ' units.';
                }
                $view = 'list';
                $editProduct = null;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if ($action === 'stock_in' || $action === 'stock_out') {
    $id = (int)($_POST['id'] ?? 0);
    $amt = trim($_POST['amount'] ?? '');
    $ret = $_POST['return_view'] ?? 'list';
    if (!preg_match('/^\d+$/', $amt) || (int)$amt < 1) {
        $errorMessage = 'Enter a valid amount (minimum 1).';
        $view = $ret === 'inventory' ? 'inventory' : 'list';
        $detailProduct = $view === 'inventory' ? getProduct($pdo, $id) : null;
    } else {
        $amount = (int)$amt;
        $view = $ret === 'inventory' ? 'inventory' : 'list';
        $updated = null;
        $pdo->beginTransaction();
        try {
            $productStatement = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            $productStatement->execute([$id]);
            $product = $productStatement->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new DomainException('Product not found.');
            }

            $oldQuantity = (int)$product['quantity'];
            if ($action === 'stock_out' && $amount > $oldQuantity) {
                throw new DomainException('Not enough stock. Available: ' . $oldQuantity . '.');
            }
            $stockUpdate = $action === 'stock_in'
                ? $pdo->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?')
                : $pdo->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?');
            $stockUpdate->execute($action === 'stock_in'
                ? [$amount, $id]
                : [$amount, $id, $amount]);
            if ($stockUpdate->rowCount() !== 1) {
                throw new DomainException('Stock changed while saving. Review the quantity and try again.');
            }

            $newQuantity = $action === 'stock_in'
                ? $oldQuantity + $amount
                : $oldQuantity - $amount;
            logMovement(
                $pdo,
                (string)$product['product_id'],
                $action === 'stock_in' ? 'in' : 'out',
                $amount,
                $newQuantity,
                $action === 'stock_in' ? 'Stock input' : 'Stock output'
            );
            $updated = array_merge($product, ['quantity' => $newQuantity]);
            if ($action === 'stock_out') {
                checkStockNotification($pdo, $updated, $oldQuantity, $newQuantity);
            }
            $pdo->commit();
        } catch (DomainException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errorMessage = $e->getMessage();
            $detailProduct = $view === 'inventory' ? getProduct($pdo, $id) : null;
            if ($view === 'inventory' && !$detailProduct) {
                $view = 'list';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        if ($errorMessage === '' && $updated !== null) {
            $successMessage = 'Stock ' . ($action === 'stock_in' ? 'added: +' : 'removed: -') . $amount . ' ' . ($action === 'stock_in' ? 'to' : 'from') . ' "' . $updated['name'] . '".';
            $detailProduct = $view === 'inventory' ? $updated : null;
        }
    }
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $productStatement = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
        $productStatement->execute([$id]);
        $row = $productStatement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Product not found.');
        }

        $historyStatement = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM sales WHERE product_id = ?) +
                (SELECT COUNT(*) FROM movements WHERE product_id = ?)'
        );
        $historyStatement->execute([$row['product_id'], $row['product_id']]);
        if ((int)$historyStatement->fetchColumn() > 0) {
            throw new DomainException('This product has sales or stock history and cannot be deleted.');
        }

        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        $pdo->commit();
        $successMessage = 'Product "' . $row['name'] . '" deleted.';
    } catch (DomainException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    $view = 'list';
}