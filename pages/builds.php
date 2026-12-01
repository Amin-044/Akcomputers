<?php
require_once __DIR__ . '/../app/app.php';

function view_builder(): string {
  global $pdo;
  $cats = categories();
  $items = []; $buildId = 0; $buildName = 'My Custom Build';
  $id = (int)input('id', 0);
  if ($id > 0 && user()) {
    $stmt = $pdo->prepare('SELECT * FROM builds WHERE id = ? AND user_id = ? AND is_prebuilt = 0');
    $stmt->execute([$id, uid()]);
    if ($row = $stmt->fetch()) {
      $buildId = (int)$row['id']; $buildName = $row['name'];
      foreach (build_items($buildId) as $part) {
        $items[(string)$part['category_slug']] = ['id' => (int)$part['id'], 'qty' => (int)$part['quantity']];
      }
    }
  }
  ob_start(); ?>
  <div class="spread mb-3">
    <div><h1>PC Builder</h1><p class="muted">Any parts can be combined. Only stock is checked.</p></div>
    <?php if ($buildId): ?><span class="badge badge-ok">Editing: <?= e($buildName) ?></span><?php endif; ?>
  </div>
  <div id="builderData"
       data-categories="<?= e(json_encode($cats)) ?>"
       data-build="<?= e(json_encode($items)) ?>"
       data-logged-in="<?= user() ? '1' : '0' ?>"
       data-build-id="<?= $buildId ?>"
       data-build-name="<?= e($buildName) ?>"></div>
  <div class="builder-layout">
    <aside class="card builder-panel"><h3>Steps</h3><div id="stepList" class="step-list"></div></aside>
    <section class="card">
      <div class="spread"><div><h2 id="stepTitle">Choose a part</h2><div class="small muted" id="stepHint"></div></div></div>
      <div class="parts-head mt-2">
        <input id="partSearch" placeholder="Search parts...">
        <select id="brandFilter"><option value="">All brands</option></select>
        <select id="sortFilter">
          <option value="name">Name</option><option value="price_asc">Price low</option>
          <option value="price_desc">Price high</option><option value="stock">Stock</option>
        </select>
      </div>
      <div id="qtyPicker" class="qty-picker" hidden>
        <label class="small" for="stepQty"><span id="qtyLabel">Quantity</span></label>
        <select id="stepQty">
          <option value="1">1</option><option value="2">2</option>
          <option value="3">3</option><option value="4">4</option>
        </select>
        <span class="small muted" id="qtyHint"></span>
      </div>
      <div id="partsArea"><div class="spinner">Loading parts...</div></div>
    </section>
    <aside class="card summary-panel">
      <h3>Summary <span class="badge" id="stepCount">0/8</span></h3>
      <div class="progress"><span id="progressBar" style="width:0%"></span></div>
      <ul class="summary-list" id="summaryList"></ul>
      <div class="summary-total"><span>Total</span><span id="summaryTotal"><?= e(money(0)) ?></span></div>
      <div class="small muted mt-1" id="powerInfo">Select a CPU or GPU to estimate power.</div>
      <div id="buildMessages" class="mt-2"></div>
      <div class="summary-actions">
        <button class="btn btn-sm" id="saveBuild" type="button">Save</button>
        <button class="btn btn-sm btn-ghost" id="addBuildCart" type="button">Add to cart</button>
        <button class="btn btn-sm" id="buyBuild" type="button" hidden>Buy now</button>
        <button class="btn btn-sm btn-ghost" id="printQuotation" type="button">Quotation</button>
        <button class="btn btn-sm btn-ghost" id="shareBuild" type="button">Share</button>
      </div>
      <button class="btn btn-sm btn-danger btn-block mt-2" id="clearBuild" type="button">Clear build</button>
    </aside>
  </div>
  <?php return ob_get_clean();
}

function view_prebuilt(): string {
  global $pdo;
  $builds = $pdo->query('SELECT * FROM builds WHERE is_prebuilt = 1 ORDER BY id')->fetchAll();
  ob_start(); ?>
  <h1 class="mb-3">Pre-built PCs</h1>
  <?php if (!$builds): ?><div class="card">No pre-built PCs yet.</div><?php endif; ?>
  <div class="grid grid-2">
    <?php foreach ($builds as $b): $parts = build_items((int)$b['id']); $total = 0;
      foreach ($parts as $part) $total += (float)$part['price'] * (int)$part['quantity']; ?>
      <article class="card">
        <img src="assets/images/prebuilt.jpg" alt="" style="width:100%;height:170px;object-fit:cover;border-radius:12px;">
        <h2><?= e($b['name']) ?></h2>
        <p class="muted small"><?= count($parts) ?> parts &middot; <?= (int)$b['total_wattage'] ?> W estimated</p>
        <div class="table-wrap"><table><tbody><?php foreach ($parts as $part): ?>
          <tr><td><?= e($part['name']) ?></td><td>&times;<?= (int)$part['quantity'] ?></td><td><?= e(money((float)$part['price'] * (int)$part['quantity'])) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <div class="summary-total"><span>Total</span><span><?= e(money($total)) ?></span></div>
        <div class="mt-2">
          <?php if (user()): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cart_add_build">
              <input type="hidden" name="build_id" value="<?= (int)$b['id'] ?>">
              <button class="btn" type="submit">Add to cart</button></form>
          <?php else: ?>
            <a class="btn" href="<?= url('login', ['redirect' => 'p=prebuilt']) ?>">Login to buy</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php return ob_get_clean();
}

function view_builds(): string {
  global $pdo;
  require_login();
  $stmt = $pdo->prepare('SELECT * FROM builds WHERE user_id = ? AND is_prebuilt = 0 ORDER BY id DESC');
  $stmt->execute([uid()]);
  $builds = $stmt->fetchAll();
  ob_start(); ?>
  <div class="spread mb-3"><h1>My Builds</h1><a class="btn" href="<?= url('builder') ?>">New build</a></div>
  <?php if (!$builds): ?><div class="card">You have no saved builds yet.</div><?php endif; ?>
  <div class="grid grid-2">
    <?php foreach ($builds as $b): $parts = build_items((int)$b['id']); ?>
      <div class="card">
        <div class="spread"><h3><?= e($b['name']) ?></h3><span class="badge"><?= count($parts) ?> parts</span></div>
        <p class="muted small"><?= e(money($b['total_price'])) ?> &middot; <?= (int)$b['total_wattage'] ?> W</p>
        <div class="row mt-2">
          <a class="btn btn-sm" href="<?= url('builder', ['id' => (int)$b['id']]) ?>">Edit</a>
          <a class="btn btn-sm btn-ghost" href="<?= url('quote', ['build_id' => (int)$b['id']]) ?>">Quotation</a>
          <a class="btn btn-sm btn-ghost" href="<?= url('shared', ['token' => $b['share_token']]) ?>">Share</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cart_add_build">
            <input type="hidden" name="build_id" value="<?= (int)$b['id'] ?>">
            <button class="btn btn-sm btn-ghost" type="submit">Add to cart</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="duplicate_build">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <button class="btn btn-sm btn-ghost" type="submit">Duplicate</button></form>
          <form method="post" data-confirm="Delete this build?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_build">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php return ob_get_clean();
}

function view_shared(): string {
  global $pdo;
  $stmt = $pdo->prepare('SELECT * FROM builds WHERE share_token = ?');
  $stmt->execute([(string)input('token', '')]);
  $build = $stmt->fetch();
  ob_start();
  if (!$build): ?>
    <div class="card"><h1>Shared build not found</h1></div>
  <?php else: $parts = build_items((int)$build['id']); $total = 0;
    foreach ($parts as $part) $total += (float)$part['price'] * (int)$part['quantity']; ?>
    <div class="print-sheet">
      <h1><?= e($build['name']) ?></h1>
      <p class="muted">Shared build &middot; <?= (int)$build['total_wattage'] ?> W estimated</p>
      <div class="table-wrap"><table><thead><tr><th>Category</th><th>Part</th><th>Qty</th><th>Amount</th></tr></thead><tbody>
        <?php foreach ($parts as $part): ?>
          <tr><td><?= e($part['category_name']) ?></td><td><?= e($part['name']) ?></td>
            <td>&times;<?= (int)$part['quantity'] ?></td><td><?= e(money((float)$part['price'] * (int)$part['quantity'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <div class="summary-total"><span>Total</span><span><?= e(money($total)) ?></span></div>
    </div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

function view_quote(): string {
  global $pdo;
  $stmt = $pdo->prepare('SELECT * FROM builds WHERE id = ? AND (user_id = ? OR is_prebuilt = 1)');
  $stmt->execute([(int)input('build_id', 0), uid()]);
  $build = $stmt->fetch();
  ob_start();
  if (!$build): ?>
    <div class="card"><h1>Build not found</h1></div>
  <?php else: $parts = build_items((int)$build['id']); $total = 0;
    foreach ($parts as $part) $total += (float)$part['price'] * (int)$part['quantity']; ?>
    <div class="print-sheet">
      <div class="spread"><div><h1><?= e(SITE_NAME) ?></h1><p class="muted">Quotation</p></div>
        <div style="text-align:right;"><strong><?= e($build['name']) ?></strong><br><span class="muted"><?= date('d M Y') ?></span></div></div>
      <div class="table-wrap"><table class="mt-3"><thead><tr><th>Category</th><th>Part</th><th>Qty</th><th>Price</th><th>Amount</th></tr></thead><tbody>
        <?php foreach ($parts as $part): ?>
          <tr><td><?= e($part['category_name']) ?></td><td><?= e($part['name']) ?></td>
            <td>&times;<?= (int)$part['quantity'] ?></td><td><?= e(money($part['price'])) ?></td>
            <td><?= e(money((float)$part['price'] * (int)$part['quantity'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <div class="summary-total"><span>Grand total</span><span><?= e(money($total)) ?></span></div>
      <p class="small muted mt-3">This is an estimate. Prices are confirmed at checkout.</p>
    </div>
    <div class="no-print"><button class="btn" onclick="window.print()" type="button">Print quotation</button></div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

