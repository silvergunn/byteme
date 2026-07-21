<?php

function dg_cart_item_key(string $productId, string $size): string
{
    return $productId . '|' . str_replace('|', '', $size);
}

function dg_cart_item_parts(string $key): array
{
    $parts = explode('|', $key, 2);

    return [$parts[0], $parts[1] ?? ''];
}

function dg_product_index(array $products): array
{
    $index = [];
    foreach ($products as $product) {
        $index[$product['id']] = $product;
    }

    return $index;
}

function dg_product_size(array $product, ?string $requestedSize): string
{
    $sizes = array_map('strval', $product['sizes'] ?? []);
    if ($requestedSize !== null && in_array($requestedSize, $sizes, true)) {
        return $requestedSize;
    }

    return $sizes[1] ?? $sizes[0] ?? 'One size';
}

function dg_normalize_cart(array $cart, array $products): array
{
    $productIndex = dg_product_index($products);
    $normalized = [];

    foreach ($cart as $key => $quantity) {
        [$productId, $size] = dg_cart_item_parts((string) $key);
        if (!isset($productIndex[$productId])) {
            continue;
        }

        $validSize = dg_product_size($productIndex[$productId], $size ?: null);
        $validQuantity = max(1, min(99, (int) $quantity));
        $normalizedKey = dg_cart_item_key($productId, $validSize);
        $normalized[$normalizedKey] = min(99, ($normalized[$normalizedKey] ?? 0) + $validQuantity);
    }

    return $normalized;
}

function dg_session_cart(array $products): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['cart'] = dg_normalize_cart($_SESSION['cart'] ?? [], $products);

    return $_SESSION['cart'];
}

function dg_cart_count(?array $cart = null): int
{
    $cart = $cart ?? ($_SESSION['cart'] ?? []);

    return array_sum(array_map('intval', $cart));
}

function dg_customer_cart_id(PDO $pdo, int $userId, bool $create = true): ?int
{
    $statement = $pdo->prepare('SELECT id FROM carts WHERE user_id = ? ORDER BY id ASC LIMIT 1');
    $statement->execute([$userId]);
    $cartId = $statement->fetchColumn();

    if ($cartId !== false) {
        return (int) $cartId;
    }

    if (!$create) {
        return null;
    }

    $token = 'customer-' . $userId;
    $statement = $pdo->prepare('INSERT INTO carts (user_id, session_token) VALUES (?, ?)');
    $statement->execute([$userId, $token]);

    return (int) $pdo->lastInsertId();
}

function dg_load_customer_cart(PDO $pdo, int $userId, array $products): array
{
    $cartId = dg_customer_cart_id($pdo, $userId, false);
    if ($cartId === null) {
        return [];
    }

    $statement = $pdo->prepare(
        'SELECT product_id, size, quantity FROM cart_items WHERE cart_id = ? ORDER BY id ASC'
    );
    $statement->execute([$cartId]);
    $cart = [];

    foreach ($statement->fetchAll() as $item) {
        $cart[dg_cart_item_key((string) $item['product_id'], (string) $item['size'])] = (int) $item['quantity'];
    }

    return dg_normalize_cart($cart, $products);
}

function dg_save_customer_cart(PDO $pdo, int $userId, array $cart): void
{
    $cartId = dg_customer_cart_id($pdo, $userId, true);

    $pdo->beginTransaction();
    try {
        $delete = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
        $delete->execute([$cartId]);

        if ($cart) {
            $insert = $pdo->prepare(
                'INSERT INTO cart_items (cart_id, product_id, size, quantity) VALUES (?, ?, ?, ?)'
            );
            foreach ($cart as $key => $quantity) {
                [$productId, $size] = dg_cart_item_parts((string) $key);
                $insert->execute([$cartId, $productId, $size, (int) $quantity]);
            }
        }

        $touch = $pdo->prepare('UPDATE carts SET updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $touch->execute([$cartId]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function dg_merge_customer_cart(PDO $pdo, int $userId, array $products): array
{
    $guestCart = dg_session_cart($products);
    $customerCart = dg_load_customer_cart($pdo, $userId, $products);

    foreach ($guestCart as $key => $quantity) {
        $customerCart[$key] = min(99, ($customerCart[$key] ?? 0) + (int) $quantity);
    }

    $_SESSION['cart'] = $customerCart;
    dg_save_customer_cart($pdo, $userId, $customerCart);

    return $customerCart;
}

