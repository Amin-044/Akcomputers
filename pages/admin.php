<?php
require_once __DIR__ . '/../app/app.php';

/* ---------------------------------------------------------------- admin views */
function admin_header(string $title): string {
  return '<div class="admin-topbar"><h1>' . e($title) . '</h1></div>';
}

function view_admin(): string {
  require_admin();
  global $pdo;
  $tab = (string)($_GET['tab'] ?? 'dashboard');
  ob_start();
  if ($tab === 'categories') {
    $rows = $pdo->query('SELECT * FROM categories ORDER BY build_order, id')->fetchAll();
    echo admin_header('Categories');
    ?>
    <div class="grid grid-2">
      <div class="card"><h2>Add category</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_category">
          <div class="form-group"><label>Name</label><input name="name" required></div>
          <div class="form-group"><label>Slug</label><input name="slug" required placeholder="cpu"></div>
          <div class="form-group"><label>Build order</label><input name="build_order" type="number" value="9"></div>
          <button class="btn" type="submit">Add</button>
        </form>
      </div>
      <div class="card"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Order</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?>
          <tr><td><?= e($row['name']) ?></td><td><?= (int)$row['build_order'] ?></td><td>
            <form method="post" data-confirm="Delete this category?"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_category"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
          </td></tr>
        <?php endforeach; ?>
      </tbody></table></div></div>
    </div>
    <?php
  } elseif ($tab === 'components') {
    $rows = $pdo->query('SELECT c.*, cat.name AS category_name FROM components c JOIN categories cat ON cat.id = c.category_id ORDER BY cat.build_order, c.name')->fetchAll();
    echo admin_header('Components');
    ?>
    <div class="spread mb-2"><a class="btn" href="<?= url('admin', ['tab' => 'component']) ?>">Add component</a>
      <span class="muted small"><?= count($rows) ?> parts</span></div>
    <div class="card"><div class="table-wrap"><table><thead><tr><th>Part</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $row): ?>
        <tr><td><div class="row"><img class="thumb" src="<?= e($row['image'] ?: PLACEHOLDER) ?>" alt=""><?= e($row['name']) ?></div></td>
          <td><?= e($row['category_name']) ?></td><td><?= e(money($row['price'])) ?></td><td><?= (int)$row['stock'] ?></td>
          <td><div class="row">
            <a class="btn btn-sm btn-ghost" href="<?= url('admin', ['tab' => 'component', 'id' => (int)$row['id']]) ?>">Edit</a>
            <form method="post" data-confirm="Delete this part?"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_component"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
          </div></td></tr>
      <?php endforeach; ?>
    </tbody></table></div></div>
    <?php
  } elseif ($tab === 'component') {
    $id = (int)input('id', 0);
    $row = ['category_id' => 1, 'name' => '', 'brand' => '', 'price' => 0, 'stock' => 0, 'image' => '',
            'description' => '', 'socket' => '', 'ram_type' => '', 'form_factor' => '', 'tdp' => 0,
            'wattage' => 0, 'gpu_length_mm' => 0, 'cooler_height_mm' => 0, 'storage_interface' => '',
            'specs_json' => '', 'is_active' => 1];
    if ($id > 0) {
      $stmt = $pdo->prepare('SELECT * FROM components WHERE id = ?');
      $stmt->execute([$id]);
      $found = $stmt->fetch();
      if ($found) $row = $found;
    }
    $cats = categories();
    $specLines = [];
    foreach (specs_lines($row['specs_json']) as $line) $specLines[] = $line;
    echo admin_header($id > 0 ? 'Edit component' : 'Add component');
    ?>
    <div class="card">
      <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
        <input type="hidden" name="action" value="save_component"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-row">
          <div class="form-group"><label>Category</label><select name="category_id" id="categorySelect">
            <?php foreach ($cats as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= (int)$row['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
          </select></div>
          <div class="form-group"><label>Name</label><input name="name" required value="<?= e($row['name']) ?>"></div>
          <div class="form-group"><label>Brand</label><input name="brand" value="<?= e($row['brand']) ?>"></div>
          <div class="form-group"><label>Price</label><input name="price" type="number" step="0.01" value="<?= e($row['price']) ?>"></div>
          <div class="form-group"><label>Stock</label><input name="stock" type="number" value="<?= e($row['stock']) ?>"></div>
          <div class="form-group"><label>Image (optional)</label><input name="image" type="file" accept="image/*"></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="2"><?= e($row['description']) ?></textarea></div>
        <div class="form-row">
          <div class="form-group spec-field" data-spec="socket"><label>Socket</label><input name="socket" value="<?= e($row['socket']) ?>"></div>
          <div class="form-group spec-field" data-spec="ram_type"><label>RAM type</label><input name="ram_type" value="<?= e($row['ram_type']) ?>"></div>
          <div class="form-group spec-field" data-spec="form_factor"><label>Form factor</label><input name="form_factor" value="<?= e($row['form_factor']) ?>"></div>
          <div class="form-group spec-field" data-spec="tdp"><label>TDP (W)</label><input name="tdp" type="number" value="<?= e($row['tdp']) ?>"></div>
          <div class="form-group spec-field" data-spec="wattage"><label>PSU wattage</label><input name="wattage" type="number" value="<?= e($row['wattage']) ?>"></div>
          <div class="form-group spec-field" data-spec="gpu_length_mm"><label>GPU length (mm)</label><input name="gpu_length_mm" type="number" value="<?= e($row['gpu_length_mm']) ?>"></div>
          <div class="form-group spec-field" data-spec="cooler_height_mm"><label>Cooler height (mm)</label><input name="cooler_height_mm" type="number" value="<?= e($row['cooler_height_mm']) ?>"></div>
          <div class="form-group spec-field" data-spec="storage_interface"><label>Storage interface</label><input name="storage_interface" value="<?= e($row['storage_interface']) ?>"></div>
        </div>
        <div class="form-group"><label>Specs (one per line: Key: Value)</label>
          <textarea name="specs_text" rows="4"><?= e(implode("\n", $specLines)) ?></textarea></div>
        <div class="checkbox-label"><input id="active" type="checkbox" name="is_active" value="1" <?= (int)$row['is_active'] === 1 ? 'checked' : '' ?>>
          <label for="active" style="margin:0;">Active</label></div>
        <div class="mt-3"><button class="btn" type="submit">Save component</button></div>
      </form>
    </div>
    <?php
  } elseif ($tab === 'orders') {
    $rows = $pdo->query('SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC')->fetchAll();
    echo admin_header('Orders');
    ?>
    <div class="spread mb-2"><a class="btn btn-ghost" href="index.php?ajax=export_orders">Export CSV</a></div>
    <div class="card"><div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $row): ?>
        <tr><td>#<?= (int)$row['id'] ?></td><td><?= e($row['customer']) ?></td><td><?= e(money($row['total'])) ?></td>
          <td><span class="badge badge-<?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
          <td><?= e($row['payment_status']) ?></td>
          <td><a class="btn btn-sm btn-ghost" href="<?= url('admin', ['tab' => 'order', 'id' => (int)$row['id']]) ?>">Open</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div></div>
    <?php
  } elseif ($tab === 'order') {
    $stmt = $pdo->prepare('SELECT o.*, u.name AS customer, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?');
    $stmt->execute([(int)input('id', 0)]);
    $order = $stmt->fetch();
    echo admin_header('Order #' . (int)input('id', 0));
    if (!$order) { echo '<div class="card">Order not found.</div>'; }
    else {
      $items = $pdo->prepare('SELECT oi.*, c.name FROM order_items oi JOIN components c ON c.id = oi.component_id WHERE oi.order_id = ?');
      $items->execute([(int)$order['id']]);
      ?>
      <div class="grid grid-2">
        <div class="card"><h2>Details</h2>
          <p><?= e($order['customer']) ?> &middot; <?= e($order['email']) ?></p>
          <p><?= e($order['shipping_name']) ?><br><?= e($order['shipping_phone']) ?><br><?= e($order['shipping_address']) ?></p>
          <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="order_status">
            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
            <select name="status">
              <?php foreach (['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $status): ?>
                <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
              <?php endforeach; ?>
            </select><button class="btn btn-sm" type="submit">Update status</button></form>
        </div>
        <div class="card"><div class="table-wrap"><table><thead><tr><th>Part</th><th>Qty</th><th>Total</th></tr></thead><tbody>
          <?php foreach ($items->fetchAll() as $item): ?>
            <tr><td><?= e($item['name']) ?></td><td>&times;<?= (int)$item['quantity'] ?></td>
              <td><?= e(money((float)$item['price'] * (int)$item['quantity'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div><div class="summary-total"><span>Total</span><span><?= e(money($order['total'])) ?></span></div></div>
      </div>
      <?php
    }
  } elseif ($tab === 'users') {
    $rows = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
    echo admin_header('Users');
    ?>
    <div class="card"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $row): ?>
        <tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td><td><?= e($row['role']) ?></td>
          <td><?= (int)$row['is_blocked'] === 1 ? '<span class="badge badge-out">Blocked</span>' : '<span class="badge badge-ok">Active</span>' ?></td>
          <td><?php if ($row['role'] !== 'admin'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_block">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button class="btn btn-sm btn-ghost" type="submit"><?= (int)$row['is_blocked'] === 1 ? 'Unblock' : 'Block' ?></button></form>
          <?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div></div>
    <?php
  } elseif ($tab === 'prebuilt') {
    $rows = $pdo->query('SELECT * FROM builds WHERE is_prebuilt = 1 ORDER BY id DESC')->fetchAll();
    $cats = categories();
    echo admin_header('Pre-built PCs');
    ?>
    <div class="grid grid-2">
      <div class="card"><h2>Add pre-built PC</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_prebuilt">
          <div class="form-group"><label>Name</label><input name="name" required></div>
          <?php foreach ($cats as $cat): ?>
            <div class="form-group"><label><?= e($cat['name']) ?></label><select name="items[<?= e($cat['slug']) ?>]">
              <option value="">None</option>
              <?php
              $stmt = $pdo->prepare('SELECT id, name FROM components WHERE category_id = ? AND is_active = 1 AND stock > 0 ORDER BY name');
              $stmt->execute([(int)$cat['id']]);
              foreach ($stmt->fetchAll() as $part): ?>
                <option value="<?= (int)$part['id'] ?>"><?= e($part['name']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <?php endforeach; ?>
          <button class="btn" type="submit">Add pre-built PC</button>
        </form>
      </div>
      <div class="card"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Total</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?>
          <tr><td><?= e($row['name']) ?></td><td><?= e(money($row['total_price'])) ?></td><td>
            <form method="post" data-confirm="Delete this pre-built PC?"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_prebuilt"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
          </td></tr>
        <?php endforeach; ?>
      </tbody></table></div></div>
    </div>
    <?php
  } else {
    $orders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $sales = (float)$pdo->query('SELECT COALESCE(SUM(total),0) FROM orders WHERE status != "cancelled"')->fetchColumn();
    $users = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $parts = (int)$pdo->query('SELECT COUNT(*) FROM components WHERE is_active = 1')->fetchColumn();
    $low = (int)$pdo->query('SELECT COUNT(*) FROM components WHERE stock < 5')->fetchColumn();
    $lowRows = $pdo->query('SELECT name, stock FROM components WHERE stock < 5 ORDER BY stock, name LIMIT 8')->fetchAll();
    $months = $pdo->query('SELECT DATE_FORMAT(created_at, "%Y-%m") AS ym, SUM(total) AS total
                           FROM orders WHERE status != "cancelled" GROUP BY ym ORDER BY ym DESC LIMIT 6')->fetchAll();
    $months = array_reverse($months);
    $max = 1;
    foreach ($months as $m) $max = max($max, (float)$m['total']);
    echo admin_header('Dashboard');
    ?>
    <div class="stat-grid">
      <div class="stat-card"><div class="label">Orders</div><div class="value"><?= $orders ?></div></div>
      <div class="stat-card"><div class="label">Sales</div><div class="value"><?= e(money($sales)) ?></div></div>
      <div class="stat-card"><div class="label">Users</div><div class="value"><?= $users ?></div></div>
      <div class="stat-card"><div class="label">Parts</div><div class="value"><?= $parts ?></div></div>
      <div class="stat-card danger"><div class="label">Low stock</div><div class="value"><?= $low ?></div></div>
    </div>
    <div class="grid grid-2 mt-3">
      <div class="chart-box"><h2>Recent sales</h2>
        <?php if (!$months): ?><p class="muted">No sales yet.</p><?php endif; ?>
        <?php foreach ($months as $m): $height = max(6, round((float)$m['total'] / $max * 120)); ?>
          <div class="row" style="gap:10px;margin-bottom:6px;">
            <span class="small muted" style="width:64px;flex:0 0 64px;"><?= e($m['ym']) ?></span>
            <div style="background:var(--accent);height:<?= $height ?>px;max-width:<?= $height * 2 ?>px;flex:1;min-width:24px;border-radius:6px;"></div>
            <span class="small" style="white-space:nowrap;"><?= e(money($m['total'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="chart-box"><h2>Low stock</h2>
        <?php if (!$lowRows): ?><p class="muted">Everything is well stocked.</p><?php endif; ?>
        <div class="table-wrap"><table><tbody><?php foreach ($lowRows as $row): ?>
          <tr><td><?= e($row['name']) ?></td><td><span class="badge badge-low"><?= (int)$row['stock'] ?></span></td></tr>
        <?php endforeach; ?></tbody></table></div>
      </div>
    </div>
    <?php
  }
  return ob_get_clean();
}

