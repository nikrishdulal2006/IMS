<?php
/**
 * dashboard/helpers.php - Lookup & list helpers for the admin dashboard.
 * Extracted from dashboard.php (no side effects, only function definitions).
 * Do not open directly - included by dashboard.php and Staff_dashboard.php
 * (both define DASHBOARD_CONTROLLER before including).
 */

if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

function getProduct($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductByCode($pdo, $code) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id=?");
    $stmt->execute([$code]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getSale($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE id=?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Called after each dashboard's access checks, before loading the sale form.
function handleCustomerSearch(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || ($_GET['view'] ?? '') !== 'sale_add'
        || !isset($_GET['customer_search'])) {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');
    $query = is_string($_GET['customer_search']) ? trim($_GET['customer_search']) : '';
    if (!preg_match('/^\p{L}[\p{L}\p{M} ]{0,119}$/uD', $query)) {
        exit('[]');
    }

    $statement = $pdo->prepare(
        "SELECT customer_name AS name, COALESCE(TRIM(customer_phone), '') AS phone
         FROM sales
         WHERE customer_name <> 'Walk-in Customer' AND LOCATE(?, customer_name) > 0
         GROUP BY customer_name, phone
         ORDER BY (customer_name = ?) DESC, (LOCATE(?, customer_name) = 1) DESC, name, phone DESC
         LIMIT 10"
    );
    $statement->execute([$query, $query, $query]);
    $matches = [];
    $previousName = null;
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        // A sale without a phone should not duplicate an existing named contact.
        if ($row['phone'] === '' && $row['name'] === $previousName) {
            continue;
        }
        $matches[] = $row;
        $previousName = $row['name'];
    }
    echo json_encode($matches, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function getStaff($pdo, $id) {
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id=? AND role='staff'");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function renumberStaff(PDO $pdo): void {
    $staffIds = $pdo->query(
        "SELECT id FROM users WHERE role = 'staff' ORDER BY id"
    )->fetchAll(PDO::FETCH_COLUMN);
    $update = $pdo->prepare(
        "UPDATE users SET staff_number = ? WHERE id = ? AND role = 'staff'"
    );

    foreach ($staffIds as $index => $staffId) {
        $update->execute([$index + 1, $staffId]);
    }
}

function loadLists(PDO $pdo, string $view): array
{
    $productListViews = ['add', 'sale_add', 'sales', 'report'];

    $products = in_array($view, $productListViews, true)
        ? $pdo->query('SELECT * FROM products ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC)
        : [];
    $notifications = $view === 'notifications'
        ? $pdo->query('SELECT * FROM notifications ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC)
        : [];
    $staffUsers = $view === 'staff'
        ? $pdo->query("SELECT id, staff_number, username, created_at FROM users WHERE role='staff' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC)
        : [];

    return [
        $products,
        [],
        $notifications,
        $staffUsers,
    ];
}
