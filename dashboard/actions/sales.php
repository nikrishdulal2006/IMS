<?php
/**
 * dashboard/actions/sales.php - Sale POST actions.
 * Extracted from dashboard.php; runs inside the POST branch of handlers.php.
 * Do not open directly - included by dashboard.php → dashboard/handlers.php.
 *
 * Helper functions used: getProduct(), getSale(), recordSale(), logMovement()
 *
 * @var PDO    $pdo            Database connection (config/db.php)
 * @var string $action         POST action name (dashboard/handlers.php)
 * @var string $view           Active view slug (dashboard/bootstrap.php)
 * @var string $errorMessage   Feedback rendered by views/messages.php
 * @var string $successMessage Feedback rendered by views/messages.php
 */

if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

if ($action === 'sale') {
    $submittedSaleToken = $_POST['sale_form_token'] ?? null;
    if (!consumeSaleFormToken($submittedSaleToken)) {
        $errorMessage = 'This sale form has already been submitted or expired. Review the sale and try again.';
        $view = 'sale_add';
    } else {
        $result = recordSaleFromPost($pdo);
        if ($result['ok']) {
            $_SESSION['ims_flash_success'] = $result['message'];
            header('Location: dashboard.php?view=sales&sales_page=1', true, 303);
            exit;
        }
        $errorMessage = $result['message'];
        $view = 'sale_add';
    }
}

if ($action === 'delete_sale') {
    $sid = (int)($_POST['id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $saleStatement = $pdo->prepare('SELECT * FROM sales WHERE id = ? FOR UPDATE');
        $saleStatement->execute([$sid]);
        $sale = $saleStatement->fetch(PDO::FETCH_ASSOC);
        if (!$sale) {
            throw new DomainException('Sale not found.');
        }

        $code = (string)($sale['product_id'] ?? '');
        if ($code !== '') {
            $productStatement = $pdo->prepare('SELECT * FROM products WHERE product_id = ? FOR UPDATE');
            $productStatement->execute([$code]);
            $product = $productStatement->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new DomainException('The associated product is missing; the sale was not changed.');
            }

            $quantity = (int)$sale['quantity'];
            $restoredQuantity = (int)$product['quantity'] + $quantity;
            $pdo->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?')
                ->execute([$quantity, (int)$product['id']]);
            logMovement($pdo, $code, 'in', $quantity, $restoredQuantity, 'Sale cancelled / stock restored');
        }

        $pdo->prepare('DELETE FROM sales WHERE id = ?')->execute([$sid]);
        $pdo->commit();
        $successMessage = 'Sale deleted and stock restored.';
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
    $view = 'sales';
}