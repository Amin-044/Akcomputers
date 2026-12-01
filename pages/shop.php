<?php
require_once __DIR__ . '/../app/app.php';

/* ---------------------------------------------------------------- public views */
function view_home(): string {
  global $pdo;
  $featured = $pdo->query('SELECT c.*, cat.name AS category_name FROM components c
                           JOIN categories cat ON cat.id = c.category_id
                           WHERE c.is_active = 1 AND c.stock > 0 ORDER BY c.id ASC LIMIT 8')->fetchAll();
  $prebuilt = $pdo->query('SELECT * FROM builds WHERE is_prebuilt = 1 ORDER BY id LIMIT 2')->fetchAll();
  $cats = array_slice(categories(), 0, 8);
  $partCount = (int)$pdo->query('SELECT COUNT(*) FROM components WHERE is_active = 1')->fetchColumn();
  $buildCount = (int)$pdo->query('SELECT COUNT(*) FROM builds WHERE is_prebuilt = 1')->fetchColumn();
  ob_start(); ?>
  <section class="hero hero-home">
    <div class="hero-copy">
      <div class="eyebrow">Custom PC Builder &amp; Parts Store</div>
      <h1>Build your dream PC with confidence.</h1>
      <p>Choose compatible parts, track live pricing and power estimates, save your build, and order everything in one place.</p>
      <div class="row hero-actions">
        <a class="btn" href="<?= url('builder') ?>">Start Building</a>
        <a class="btn btn-ghost" href="<?= url('products') ?>">Browse Components</a>
      </div>
      <div class="hero-trust">
        <span class="trust-pill"><span class="trust-dot"></span>Live compatibility checks</span>
        <span class="trust-pill"><span class="trust-dot"></span>Transparent pricing</span>
        <span class="trust-pill"><span class="trust-dot"></span>Save &amp; share builds</span>
      </div>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <div class="hero-panel">
        <div class="hero-panel-top">
          <span class="hero-panel-title">Build Summary</span>
          <span class="badge badge-ok">Ready to customize</span>
        </div>
        <div class="hero-panel-rows">
          <div class="hero-panel-row"><span>CPU</span><span>Selected</span></div>
          <div class="hero-panel-row"><span>GPU</span><span>Selected</span></div>
          <div class="hero-panel-row"><span>RAM</span><span>Selected</span></div>
          <div class="hero-panel-row"><span>Power estimate</span><span>650W</span></div>
        </div>
        <div class="hero-panel-total"><span>Estimated total</span><strong><?= e(money(0)) ?></strong></div>
        <div class="hero-panel-bar"><span style="width:72%"></span></div>
        <div class="small muted mt-1">Pick parts step by step and checkout when ready.</div>
      </div>

    </div>
  </section>

  <section class="feature-strip">
    <article class="feature-card">
      <div class="feature-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7l-8 10-4-4"/><circle cx="12" cy="12" r="9"/></svg>
      </div>
      <h3>Smart Compatibility</h3>
      <p>Get warnings and checks while you pick parts, so your build works together.</p>
    </article>
    <article class="feature-card">
      <div class="feature-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
      </div>
      <h3>Live Pricing</h3>
      <p>See your total update instantly as you choose components and quantities.</p>
    </article>
    <article class="feature-card">
      <div class="feature-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v7a1 1 0 001 1h14a1 1 0 001-1v-7"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v13"/></svg>
      </div>
      <h3>Save &amp; Share</h3>
      <p>Save builds, print quotations, and share a link with friends or clients.</p>
    </article>
    <article class="feature-card">
      <div class="feature-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 20h8"/></svg>
      </div>
      <h3>Easy Ordering</h3>
      <p>Add a full build to cart or buy now when you're ready to place your order.</p>
    </article>
  </section>

  <section class="home-section">
    <div class="section-head">
      <div>
        <div class="eyebrow">Shop by category</div>
        <h2>Find the right parts faster</h2>
      </div>
      <a href="<?= url('products') ?>">Browse all parts &rarr;</a>
    </div>
    <div class="category-grid">
      <?php foreach ($cats as $cat): ?>
        <a class="category-card" href="<?= url('products', ['cat' => $cat['slug']]) ?>">
          <span class="category-name"><?= e($cat['name']) ?></span>
          <span class="category-link">Explore &rarr;</span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="home-section">
    <div class="section-head">
      <div>
        <div class="eyebrow">Featured components</div>
        <h2>Popular parts picked for builders</h2>
      </div>
      <a href="<?= url('products') ?>">View all products &rarr;</a>
    </div>
    <div class="grid product-grid"><?php foreach ($featured as $p) echo part_card($p); ?></div>
  </section>

  <section class="home-section">
    <div class="section-head">
      <div>
        <div class="eyebrow">Ready-made systems</div>
        <h2>Popular pre-built PCs</h2>
      </div>
      <a href="<?= url('prebuilt') ?>">See all pre-built PCs &rarr;</a>
    </div>
    <div class="grid grid-2">
      <?php foreach ($prebuilt as $b): $parts = build_items((int)$b['id']); $total = 0;
        foreach ($parts as $part) $total += (float)$part['price'] * (int)$part['quantity']; ?>
        <article class="card prebuilt-card home-prebuilt">
          <img src="assets/images/prebuilt.jpg" alt="">
          <div class="prebuilt-body">
            <div class="spread">
              <h3><?= e($b['name']) ?></h3>
              <span class="badge">Pre-built</span>
            </div>
            <p class="muted small"><?= count($parts) ?> parts &middot; estimated <?= (int)$b['total_wattage'] ?> W</p>
            <div class="spread mt-2">
              <div class="price" style="color:var(--accent);font-size:22px;font-weight:800;"><?= e(money($total)) ?></div>
              <a class="btn btn-sm" href="<?= url('prebuilt') ?>">View details</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$prebuilt): ?>
        <div class="card"><p class="muted" style="margin:0;">No pre-built PCs available yet. Start with the custom builder.</p></div>
      <?php endif; ?>
    </div>
  </section>

  <section class="cta-banner">
    <div>
      <div class="eyebrow">Ready to start?</div>
      <h2>Create a PC build that fits your budget.</h2>
      <p>Use the PC Builder to compare parts, estimate wattage, and order with confidence.</p>
    </div>
    <div class="row">
      <a class="btn" href="<?= url('builder') ?>">Build Your PC</a>
      <a class="btn btn-ghost" href="<?= url('products') ?>">Shop Parts</a>
    </div>
  </section>
  <?php return ob_get_clean();
}

function view_products(): string {
  global $pdo;
  $q = trim((string)input('q', ''));
  $brand = (string)input('brand', '');
  $cat = (string)input('cat', '');
  $min = input('min', ''); $max = input('max', '');
  $sort = (string)input('sort', 'name');
  $page = max(1, (int)input('page', 1));
  $where = ['c.is_active = 1']; $params = [];
  if ($q !== '') {
    $where[] = '(c.name LIKE ? OR c.brand LIKE ? OR c.description LIKE ?)';
    $like = '%' . $q . '%'; array_push($params, $like, $like, $like);
  }
  if ($brand !== '') { $where[] = 'c.brand = ?'; $params[] = $brand; }
  if ($cat !== '') { $where[] = 'cat.slug = ?'; $params[] = $cat; }
  if ($min !== '') { $where[] = 'c.price >= ?'; $params[] = (float)$min; }
  if ($max !== '') { $where[] = 'c.price <= ?'; $params[] = (float)$max; }
  $orders = ['name' => 'c.name ASC', 'price_asc' => 'c.price ASC', 'price_desc' => 'c.price DESC', 'stock' => 'c.stock DESC'];
  $order = $orders[$sort] ?? $orders['name'];
  $sql = 'SELECT c.*, cat.name AS category_name FROM components c JOIN categories cat ON cat.id = c.category_id
          WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE);
  $stmt = $pdo->prepare($sql); $stmt->execute($params);
  $parts = $stmt->fetchAll();
  $countStmt = $pdo->prepare('SELECT COUNT(*) FROM components c JOIN categories cat ON cat.id = c.category_id WHERE ' . implode(' AND ', $where));
  $countStmt->execute($params);
  $total = (int)$countStmt->fetchColumn();
  $pages = max(1, (int)ceil($total / PER_PAGE));
  $brands = $pdo->query('SELECT DISTINCT brand FROM components WHERE brand IS NOT NULL AND brand != "" ORDER BY brand')->fetchAll();
  ob_start(); ?>
  <h1 class="mb-2">Parts</h1>
  <form class="card filters mb-3" method="get" action="index.php">
    <input type="hidden" name="p" value="products">
    <div><label>Search</label><input name="q" value="<?= e($q) ?>" placeholder="Name or brand"></div>
    <div><label>Brand</label><select name="brand"><option value="">All brands</option>
      <?php foreach ($brands as $row): ?><option value="<?= e($row['brand']) ?>" <?= $brand === $row['brand'] ? 'selected' : '' ?>><?= e($row['brand']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Min price</label><input name="min" type="number" min="0" value="<?= e($min) ?>"></div>
    <div><label>Max price</label><input name="max" type="number" min="0" value="<?= e($max) ?>"></div>
    <div><label>Sort</label><select name="sort">
      <?php foreach (['name' => 'Name', 'price_asc' => 'Price: low', 'price_desc' => 'Price: high', 'stock' => 'Stock'] as $key => $label): ?>
        <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select></div>
    <button class="btn" type="submit">Filter</button>
  </form>
  <p class="muted small mb-2"><?= $total ?> part(s) found</p>
  <?php if (!$parts): ?><div class="card">No parts found.</div><?php endif; ?>
  <div class="grid product-grid"><?php foreach ($parts as $p) echo part_card($p); ?></div>
  <?php if ($pages > 1): ?>
    <div class="pagination">
      <?php for ($n = 1; $n <= $pages; $n++):
        $params = ['p' => 'products', 'page' => $n, 'q' => $q, 'brand' => $brand, 'sort' => $sort, 'min' => $min, 'max' => $max];
      ?>
        <a class="<?= $n === $page ? 'current' : '' ?>" href="<?= url('products', $params) ?>"><?= $n ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

function view_product(): string {
  global $pdo;
  $part = component((int)input('id', 0));
  ob_start();
  if (!$part): ?>
    <div class="card"><h1>Part not found</h1><a class="btn" href="<?= url('products') ?>">Back to parts</a></div>
  <?php else: ?>
    <div class="grid grid-2 product-detail">
      <div class="card text-center"><img src="<?= e($part['image'] ?: PLACEHOLDER) ?>" alt="" style="max-height:360px;margin:auto;"></div>
      <div class="card">
        <div class="small muted"><?= e($part['category_name']) ?> &middot; <?= e($part['brand']) ?></div>
        <h1><?= e($part['name']) ?></h1>
        <div class="price" style="color:var(--accent-2);font-size:28px;font-weight:700;"><?= e(money($part['price'])) ?></div>
        <p class="mt-2"><?= e($part['description']) ?></p>
        <div><?= stock_badge((int)$part['stock']) ?></div>
        <?php $specs = specs_lines($part['specs_json']); if ($specs): ?>
          <ul class="small muted mt-2"><?php foreach ($specs as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <div class="mt-3">
          <?php if (user()): ?>
            <form method="post" class="row">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cart_add">
              <input type="hidden" name="id" value="<?= (int)$part['id'] ?>">
              <input type="hidden" name="back" value="p=product&amp;id=<?= (int)$part['id'] ?>">
              <select name="qty" aria-label="Quantity">
                <?php for ($n = 1; $n <= min(4, max(1, (int)$part['stock'])); $n++): ?>
                  <option value="<?= $n ?>"><?= $n ?></option>
                <?php endfor; ?>
              </select>
              <button class="btn" type="submit" <?= (int)$part['stock'] < 1 ? 'disabled' : '' ?>>Add to cart</button>
            </form>
          <?php else: ?>
            <a class="btn" href="<?= url('login', ['redirect' => 'p=product&id=' . (int)$part['id']]) ?>">Login to buy</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

