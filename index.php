<?php
if (!defined('DG_STATIC_BUILD')) {
    require_once __DIR__ . '/includes/auth.php';
    dg_start_session();
}

$products = require __DIR__ . '/data/products.php';
$cardTypes = ['tall', 'wide', 'offset', 'editorial'];
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isSecure ? 'https' : 'http';
$host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$siteUrl = $scheme . '://' . $host . ($scriptDir ? $scriptDir : '');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#0a0a09">
  <meta name="description" content="DG Essentials — considered menswear cut from exceptional cloth.">
  <meta property="og:type" content="website">
  <meta property="og:title" content="DG Essentials — Form Is Feeling">
  <meta property="og:description" content="Permanent forms for considered living. The Autumn / Winter 2026 collection.">
  <meta property="og:url" content="<?= htmlspecialchars($siteUrl . '/index.php') ?>">
  <meta property="og:image" content="<?= htmlspecialchars($siteUrl . '/assets/dg-og.png') ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="DG Essentials — Form Is Feeling">
  <meta name="twitter:description" content="Permanent forms for considered living.">
  <meta name="twitter:image" content="<?= htmlspecialchars($siteUrl . '/assets/dg-og.png') ?>">
  <title>DG Essentials — Form, Considered</title>
  <link rel="preload" href="assets/dg-hero.png" as="image">
  <script>document.documentElement.classList.add('js');</script>
  <link rel="stylesheet" href="styles.css?v=<?= filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body class="home-page" id="top">
  <a class="skip-link" href="#main">Skip to content</a>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main id="main">
    <section class="hero" aria-labelledby="hero-title">
      <div class="hero-film" aria-hidden="true">
        <img class="hero-film__frame hero-film__frame--a" src="assets/dg-hero.png" alt="">
        <img class="hero-film__frame hero-film__frame--b" src="assets/dg-hero.png" alt="">
        <span class="hero-film__grain"></span>
        <span class="hero-film__shade"></span>
      </div>

      <div class="hero-copy">
        <p class="eyebrow">Autumn / Winter 2026</p>
        <h1 id="hero-title">Form<br><em>is</em> feeling.</h1>
      </div>

      <div class="hero-foot">
        <p>Essentials with architectural intent.<br>Cut slowly. Worn instinctively.</p>
        <a class="circle-link" href="#collection" aria-label="Enter the collection">
          <span>Enter</span><span aria-hidden="true">↘</span>
        </a>
        <p class="hero-index">Campaign film<br>DG / 01</p>
      </div>
      <div class="scroll-cue" aria-hidden="true"><span></span>Scroll to explore</div>
    </section>

    <section class="manifesto section-pad reveal" aria-labelledby="manifesto-title">
      <p class="section-marker">01 / Point of view</p>
      <div class="manifesto-copy">
        <h2 id="manifesto-title">Less, but <em>considered.</em></h2>
        <p>We reduce the wardrobe to its most essential forms, then obsess over every remaining line. Weight, proportion and touch become the design.</p>
        <a class="text-link" href="#philosophy">Read our philosophy <span aria-hidden="true">→</span></a>
      </div>
      <div class="manifesto-note" aria-hidden="true">
        <span>01</span>
        <span>Study in restraint</span>
      </div>
    </section>

    <section class="collection section-pad" id="collection" aria-labelledby="collection-title">
      <header class="collection-head reveal">
        <p class="section-marker">02 / The permanent collection</p>
        <h2 id="collection-title">Objects for<br><em>every day.</em></h2>
        <div class="filters" aria-label="Filter products">
          <button type="button" data-filter="all" class="active">All <sup>04</sup></button>
          <button type="button" data-filter="tops">Tops <sup>02</sup></button>
          <button type="button" data-filter="bottoms">Trousers <sup>02</sup></button>
        </div>
      </header>

      <div class="product-layout" id="productGrid">
        <?php foreach ($products as $index => $p): ?>
        <article class="product-card product-card--<?= $cardTypes[$index % count($cardTypes)] ?> reveal" data-category="<?= htmlspecialchars($p['category']) ?>" data-id="<?= htmlspecialchars($p['id']) ?>">
          <div class="product-visual">
            <button class="product-open" type="button" aria-label="View <?= htmlspecialchars($p['title']) ?> details">
              <img class="product-image product-image--detail" src="<?= htmlspecialchars($p['image']) ?>" alt="Detail of <?= htmlspecialchars($p['title']) ?>">
              <img class="product-image product-image--look" src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['title']) ?> styled on model" loading="lazy">
              <span class="product-number">0<?= $index + 1 ?></span>
              <span class="product-view">View piece <i aria-hidden="true">↗</i></span>
            </button>
            <div class="product-tools" aria-label="Quick add <?= htmlspecialchars($p['title']) ?>">
              <div class="size-list" role="group" aria-label="Choose size">
                <?php foreach ($p['sizes'] as $sizeIndex => $size): ?>
                  <button type="button" class="size-option<?= $sizeIndex === 1 ? ' selected' : '' ?>" data-size="<?= htmlspecialchars($size) ?>" aria-pressed="<?= $sizeIndex === 1 ? 'true' : 'false' ?>"><?= htmlspecialchars($size) ?></button>
                <?php endforeach; ?>
              </div>
              <button class="quick-add" type="button" data-product-id="<?= htmlspecialchars($p['id']) ?>" aria-label="Add <?= htmlspecialchars($p['title']) ?> to bag"><span>+</span></button>
            </div>
          </div>
          <footer class="product-meta">
            <div>
              <h3><?= htmlspecialchars($p['title']) ?></h3>
              <p><?= htmlspecialchars($p['material']) ?></p>
            </div>
            <p class="price"><?= htmlspecialchars($p['price']) ?></p>
          </footer>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="materials" id="materials" aria-labelledby="materials-title">
      <header class="materials-head section-pad reveal">
        <p class="section-marker">03 / Material studies</p>
        <h2 id="materials-title">The reason<br><em>is in the cloth.</em></h2>
        <p>Trace the weave. See the weight. Each fabric is selected for the way it changes with wear, not for the way it performs on a shelf.</p>
      </header>

      <div class="material-rail" aria-label="Fabric studies — scroll horizontally">
        <article class="material-card material-card--cotton">
          <div class="material-image" role="img" aria-label="Macro view of heavyweight obsidian cotton"></div>
          <div class="material-copy">
            <p class="material-index">01 / 03</p>
            <h3>Long-staple<br>cotton</h3>
            <p>400 GSM / Compact jersey</p>
            <p class="material-description">Dense enough to hold its line. Soft enough to learn the body.</p>
          </div>
        </article>
        <article class="material-card material-card--knit">
          <div class="material-image" role="img" aria-label="Macro view of structured charcoal knit"></div>
          <div class="material-copy">
            <p class="material-index">02 / 03</p>
            <h3>Structured<br>knit</h3>
            <p>14 gauge / Dry handle</p>
            <p class="material-description">Knitted for clarity. A compact surface with natural movement.</p>
          </div>
        </article>
        <article class="material-card material-card--wool">
          <div class="material-image" role="img" aria-label="Macro view of taupe superfine wool"></div>
          <div class="material-copy">
            <p class="material-index">03 / 03</p>
            <h3>Superfine<br>wool</h3>
            <p>18.5 micron / Responsible mill</p>
            <p class="material-description">Supple, matte and thermoregulating. Tailoring without stiffness.</p>
          </div>
        </article>
      </div>
      <p class="rail-hint section-pad"><span aria-hidden="true">←</span> Drag to study the cloth <span aria-hidden="true">→</span></p>
    </section>

    <section class="editorial section-pad" id="editorial" aria-labelledby="editorial-title">
      <div class="editorial-visual reveal">
        <img src="assets/dg-bone-tee.png" alt="Bone Tailored Tee styled with relaxed black trousers" loading="lazy">
        <p>Look 04 / The quiet uniform</p>
      </div>
      <div class="editorial-story reveal">
        <p class="section-marker">04 / Editorial</p>
        <h2 id="editorial-title">The discipline<br><em>of less.</em></h2>
        <p class="editorial-deck">A study in proportion, built around one tee, one trouser and the space between them.</p>
        <blockquote>“Clothes should hold a presence without asking for attention.”</blockquote>

        <div class="shop-look">
          <div class="shop-look__image"><img src="assets/dg-charcoal-polo.png" alt="Charcoal Minimal Polo" loading="lazy"></div>
          <div class="shop-look__copy">
            <p>Shop the story</p>
            <h3><?= htmlspecialchars($products[1]['title']) ?></h3>
            <span><?= htmlspecialchars($products[1]['price']) ?></span>
            <button class="editorial-add" type="button" data-product-id="<?= htmlspecialchars($products[1]['id']) ?>">Add to bag <i aria-hidden="true">+</i></button>
          </div>
        </div>
      </div>
    </section>

    <section class="philosophy section-pad" id="philosophy" aria-labelledby="philosophy-title">
      <p class="section-marker reveal">05 / Our standard</p>
      <h2 id="philosophy-title" class="reveal">Four forms.<br><em>No filler.</em></h2>
      <div class="principles">
        <article class="reveal"><span>01</span><h3>Fewer, better</h3><p>A permanent collection refined over seasons, never replaced for novelty.</p></article>
        <article class="reveal"><span>02</span><h3>Weight with purpose</h3><p>Fabric selected for structure, recovery and the dignity of repeated wear.</p></article>
        <article class="reveal"><span>03</span><h3>Made to remain</h3><p>Considered seams, repairable construction and finishes that improve with time.</p></article>
      </div>
    </section>

    <section class="journal-signup section-pad reveal" id="journal">
      <p class="section-marker">Private notes / Edition 01</p>
      <h2>Occasional studies<br>in cloth and form.</h2>
      <form class="signup-form" action="#" method="post">
        <label class="sr-only" for="email">Email address</label>
        <input id="email" type="email" name="email" placeholder="Your email address" required>
        <button type="submit">Join the journal <span aria-hidden="true">→</span></button>
      </form>
    </section>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <div class="product-sheet" id="productSheet" aria-hidden="true">
    <button class="product-sheet__scrim" type="button" data-sheet-close aria-label="Close product details"></button>
    <aside class="product-sheet__panel" role="dialog" aria-modal="true" aria-labelledby="sheetTitle">
      <button class="sheet-close" type="button" data-sheet-close><span>Close</span><i aria-hidden="true">×</i></button>
      <div id="productSheetBody"></div>
    </aside>
  </div>

  <div class="toast" id="cartToast" role="status" aria-live="polite"></div>
  <script>window.DG_PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;</script>
</body>
</html>
