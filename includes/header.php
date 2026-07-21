<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart_store.php';

if (!defined('DG_STATIC_BUILD')) dg_start_session();
$cartCount = dg_cart_count($_SESSION['cart'] ?? []);
$isAdmin = !empty($_SESSION['is_admin']);
$isCustomer = !empty($_SESSION['user_id']) && !$isAdmin;
$username = $_SESSION['user'] ?? null;
$inAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;
$basePath = $inAdmin ? '../' : '';
$csrfToken = defined('DG_STATIC_BUILD') ? '' : dg_csrf_token();
?>
<script>window.DG_BASE_PATH = <?= json_encode($basePath) ?>; window.DG_CSRF_TOKEN = <?= json_encode($csrfToken) ?>;</script>
<header class="site-header" data-header>
  <a class="wordmark" href="<?= $basePath ?>index.php" aria-label="DG Essentials home">
    <span class="wordmark__monogram">DG</span>
    <span class="wordmark__name">Essentials</span>
  </a>

  <nav class="story-nav" aria-label="Primary navigation">
    <a href="<?= $basePath ?>index.php#collection">Collection</a>
    <a href="<?= $basePath ?>index.php#editorial">Editorial</a>
    <a href="<?= $basePath ?>index.php#materials">Materials</a>
    <a href="<?= $basePath ?>index.php#philosophy">Philosophy</a>
  </nav>

  <div class="utility-nav">
    <?php if ($isAdmin): ?>
      <a class="utility-link" href="<?= $basePath ?>admin/dashboard.php">Studio / <?= htmlspecialchars($username) ?></a>
    <?php elseif ($isCustomer): ?>
      <a class="utility-link" href="<?= $basePath ?>account.php">Account / <?= htmlspecialchars($username) ?></a>
    <?php else: ?>
      <a class="utility-link" href="<?= $basePath ?>login.php">Sign in</a>
    <?php endif; ?>
    <a class="bag-link" href="<?= $basePath ?>cart.php">Bag <span data-cart-count><?= str_pad((string)$cartCount, 2, '0', STR_PAD_LEFT) ?></span></a>
    <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-controls="navDrawer" aria-expanded="false">
      <span>Menu</span><i aria-hidden="true"></i>
    </button>
  </div>
</header>

<div class="nav-drawer" id="navDrawer" aria-hidden="true">
  <button class="nav-drawer__scrim" type="button" data-menu-close aria-label="Close menu"></button>
  <aside class="nav-drawer__panel" aria-label="Menu">
    <div class="nav-drawer__top">
      <span>DG / Navigation</span>
      <button type="button" data-menu-close>Close <i aria-hidden="true">×</i></button>
    </div>
    <nav class="nav-drawer__links">
      <a href="<?= $basePath ?>index.php#collection"><span>01</span>Collection</a>
      <a href="<?= $basePath ?>index.php#editorial"><span>02</span>Editorial</a>
      <a href="<?= $basePath ?>index.php#materials"><span>03</span>Materials</a>
      <a href="<?= $basePath ?>index.php#philosophy"><span>04</span>Philosophy</a>
    </nav>
    <div class="nav-drawer__foot">
      <p>Flagship / Singapore<br>By appointment</p>
      <div>
        <?php if ($isAdmin): ?>
          <a href="<?= $basePath ?>admin/logout.php">Sign out</a>
        <?php elseif ($isCustomer): ?>
          <a href="<?= $basePath ?>account.php">Your account</a>
          <a href="<?= $basePath ?>cart.php">Saved bag / <?= str_pad((string)$cartCount, 2, '0', STR_PAD_LEFT) ?></a>
        <?php else: ?>
          <a href="<?= $basePath ?>login.php">Client sign in</a>
          <a href="<?= $basePath ?>register.php">Create account</a>
        <?php endif; ?>
        <a href="<?= $basePath ?>admin/login.php">Private studio</a>
      </div>
    </div>
  </aside>
</div>
