<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_store.php';
require_once __DIR__ . '/../config/database.php';

dg_start_session();
header('Content-Type: application/json; charset=utf-8');

$products = require __DIR__ . '/../data/products.php';
$productIndex = dg_product_index($products);
$cart = dg_session_cart($products);
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

if ($method === 'POST') {
    if (!dg_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
        exit;
    }

    $id = trim((string) ($_POST['id'] ?? ''));
    $quantity = isset($_POST['qty']) ? (int) $_POST['qty'] : 1;
    $requestedSize = trim((string) ($_POST['size'] ?? ''));
    $redirect = (string) ($_POST['redirect'] ?? '');
    $originalCart = $cart;

    if ($action !== 'clear' && !isset($productIndex[$id])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Unknown product.']);
        exit;
    }

    if ($action === 'clear') {
        $cart = [];
    } else {
        $size = dg_product_size($productIndex[$id], $requestedSize ?: null);
        $key = dg_cart_item_key($id, $size);

        if ($action === 'add') {
            $cart[$key] = min(99, ($cart[$key] ?? 0) + max(1, $quantity));
        } elseif ($action === 'remove') {
            unset($cart[$key]);
        } elseif ($action === 'update') {
            if ($quantity <= 0) {
                unset($cart[$key]);
            } else {
                $cart[$key] = min(99, $quantity);
            }
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Unknown cart action.']);
            exit;
        }
    }

    $_SESSION['cart'] = $cart;

    if (dg_customer_is_logged_in()) {
        try {
            dg_save_customer_cart(db(), (int) $_SESSION['user_id'], $cart);
        } catch (Throwable $exception) {
            $_SESSION['cart'] = $originalCart;
            http_response_code(500);
            echo json_encode(['ok' => false, 'message' => 'The saved bag could not be updated.']);
            exit;
        }
    }

    if ($redirect === '../cart.php') {
        header('Location: ../cart.php');
        exit;
    }

    echo json_encode(['ok' => true, 'count' => dg_cart_count($cart), 'cart' => $cart]);
    exit;
}

echo json_encode(['ok' => true, 'count' => dg_cart_count($cart), 'cart' => $cart]);
