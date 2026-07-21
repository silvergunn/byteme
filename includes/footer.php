<?php
$footerInAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;
$footerBase = $footerInAdmin ? '../' : '';
?>
<footer class="site-footer" id="contact">
  <div class="footer-mark">DG</div>
  <div class="footer-main">
    <div>
      <p class="footer-label">DG Essentials</p>
      <p>Permanent forms for<br>considered living.</p>
    </div>
    <nav aria-label="Footer navigation">
      <a href="<?= $footerBase ?>index.php#collection">Collection</a>
      <a href="<?= $footerBase ?>index.php#materials">Materials</a>
      <a href="<?= $footerBase ?>index.php#philosophy">Philosophy</a>
      <a href="<?= $footerBase ?>cart.php">Your bag</a>
    </nav>
    <nav aria-label="Customer service">
      <a href="#">Shipping & returns</a>
      <a href="#">Care guide</a>
      <a href="#">Contact</a>
      <?php if (!empty($_SESSION['is_admin'])): ?>
        <a href="<?= $footerBase ?>admin/logout.php">Admin sign out</a>
      <?php elseif (!empty($_SESSION['user_id'])): ?>
        <a href="<?= $footerBase ?>account.php">Your account</a>
      <?php else: ?>
        <a href="<?= $footerBase ?>login.php">Client sign in</a>
      <?php endif; ?>
    </nav>
  </div>
  <div class="footer-bottom">
    <span>© <?= date('Y') ?> DG Essentials</span>
    <span>Singapore / 01°17'N</span>
    <a href="#top">Back to top ↑</a>
  </div>
</footer>
<script src="<?= $footerBase ?>script.js?v=<?= filemtime(__DIR__ . '/../script.js') ?>"></script>
