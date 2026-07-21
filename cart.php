<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart_store.php';
$products = require __DIR__ . '/data/products.php';
dg_start_session();
$productIndex = dg_product_index($products);
$cart = dg_session_cart($products);
$isCustomer = dg_customer_is_logged_in();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#090908">
  <title>Your Bag — DG Essentials</title>
  <link rel="stylesheet" href="styles.css?v=<?= filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body id="top">
  <?php include __DIR__ . '/includes/header.php'; ?>
  <main class="container cart-page">
    <p class="section-marker">Selection / Private client</p>
    <h1>Your bag.</h1>
    <div class="cart-account-note">
      <?php if ($isCustomer): ?>
        <span>Saved to <?= htmlspecialchars($_SESSION['user']) ?>’s account</span>
        <a href="account.php">View account →</a>
      <?php else: ?>
        <span>Your selection is saved for this visit.</span>
        <a href="login.php">Sign in to save it to your account →</a>
      <?php endif; ?>
    </div>
    <?php if (empty($cart)): ?>
      <div class="cart-empty">
        <p>Your selection is currently empty. <a href="index.php#collection">Return to the permanent collection →</a></p>
      </div>
    <?php else: ?>
      <div class="cart-list">
        <?php $total = 0; foreach ($cart as $cartKey => $qty):
          [$id, $size] = dg_cart_item_parts((string) $cartKey);
          $prod = $productIndex[$id] ?? null;
          if (!$prod) continue;
          $price = (float)filter_var($prod['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
          $total += $price * $qty;
        ?>
          <article class="cart-item">
            <div class="cart-item__image"><img src="<?= htmlspecialchars($prod['image']) ?>" alt="<?= htmlspecialchars($prod['title']) ?>"></div>
            <div>
              <h2><?= htmlspecialchars($prod['title']) ?></h2>
              <p><?= htmlspecialchars($prod['tone']) ?> / Size <?= htmlspecialchars($size) ?> / <?= htmlspecialchars($prod['material']) ?></p>
              <div class="cart-item__controls">
                <form method="post" action="api/cart.php?action=update">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
                  <input type="hidden" name="size" value="<?= htmlspecialchars($size) ?>">
                  <input type="number" name="qty" value="<?= (int)$qty ?>" min="0" aria-label="Quantity for <?= htmlspecialchars($prod['title']) ?>">
                  <input type="hidden" name="redirect" value="../cart.php">
                  <button class="btn" type="submit">Update</button>
                </form>
                <form method="post" action="api/cart.php?action=remove">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
                  <input type="hidden" name="size" value="<?= htmlspecialchars($size) ?>">
                  <input type="hidden" name="redirect" value="../cart.php">
                  <button class="btn" type="submit">Remove</button>
                </form>
              </div>
            </div>
            <p class="cart-item__price"><?= htmlspecialchars($prod['price']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="cart-summary">
        <div class="cart-summary__inner">
          <p class="cart-total"><span>Total</span><span>$<?= number_format($total, 2) ?></span></p>
          <p class="cart-note">Duties and delivery are calculated at the next step. Complimentary shipping on orders over $250.</p>
          <div class="cart-actions">
            <form method="post" action="api/cart.php?action=clear">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
              <input type="hidden" name="redirect" value="../cart.php">
              <button class="btn" type="submit">Clear bag</button>
            </form>
            <?php if ($isCustomer): ?>
              <button class="btn" type="button">Proceed to checkout</button>
            <?php else: ?>
              <a class="btn" href="login.php">Sign in to continue</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>
  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
