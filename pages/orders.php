<?php
require_once __DIR__ . '/../app/app.php';

function view_cart(): string {
  global $pdo;
  require_login();
  $cart = cart_display($pdo, uid());
  ob_start(); ?>
  <h1 class="mb-2">Your Cart</h1>
  <?php if (!$cart['rows']): ?>
    <div class="card text-center"><h2>Your cart is empty</h2>
      <div class="row mt-2" style="justify-content:center;">
        <a class="btn" href="<?= url('products') ?>">Shop parts</a>
        <a class="btn btn-ghost" href="<?= url('builder') ?>">Build a PC</a>
      </div>
    </div>
  <?php else: ?>
    <div class="card">
      <div class="table-wrap"><table><thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr></thead><tbody>
        <?php foreach ($cart['rows'] as $item): ?>
          <tr>
            <td><div class="row"><img class="thumb" src="<?= e($item['image']) ?>" alt=""><div>
              <strong><?= e($item['name']) ?></strong>
              <div class="small muted"><?= $item['type'] === 'build' ? count($item['parts']) . ' part(s)' : stock_badge($item['stock']) ?></div>
              <?php if ($item['type'] === 'build' && $item['parts']): ?>
                <details class="mt-1"><summary class="small">Show parts</summary><ul class="small muted">
                  <?php foreach ($item['parts'] as $part): ?><li><?= e($part['name']) ?> &times;<?= (int)$part['quantity'] ?></li><?php endforeach; ?>
                </ul></details>
              <?php endif; ?>
            </div></div></td>
            <td><?= e(money($item['price'])) ?></td>
            <td>
              <?php if ($item['type'] === 'component'): ?>
                <form method="post" class="row" style="gap:6px;"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="cart_update"><input type="hidden" name="id" value="<?= $item['cart_id'] ?>">
                  <select name="qty"><?php for ($n = 1; $n <= max(1, min(4, $item['stock'])); $n++): ?>
                    <option value="<?= $n ?>" <?= $n === $item['qty'] ? 'selected' : '' ?>><?= $n ?></option><?php endfor; ?></select>
                  <button class="btn btn-sm btn-ghost" type="submit">Update</button></form>
              <?php else: ?>1 build<?php endif; ?>
            </td>
            <td><strong><?= e(money($item['line_total'])) ?></strong></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cart_remove">
              <input type="hidden" name="id" value="<?= $item['cart_id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Remove</button></form></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <div class="spread mt-3">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cart_clear">
          <button class="btn btn-sm btn-danger" type="submit">Clear cart</button></form>
        <div style="text-align:right;"><div class="muted small">Grand total</div>
          <div style="font-size:24px;font-weight:700;"><?= e(money($cart['total'])) ?></div></div>
      </div>
    </div>
    <div class="row mt-3" style="justify-content:flex-end;"><a class="btn" href="<?= url('checkout') ?>">Checkout</a></div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

function view_checkout(): string {
  global $pdo;
  require_login();
  $checkout = cart_lines($pdo, uid());
  $u = user();
  ob_start(); ?>
  <h1 class="mb-3">Checkout</h1>
  <?php if ($checkout['errors']): ?>
    <div class="card"><div class="alert alert-error">
      <?php foreach ($checkout['errors'] as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
    </div><a class="btn" href="<?= url('cart') ?>">Back to cart</a></div>
  <?php else: ?>
    <div class="grid grid-2">
      <div class="card">
        <h2 class="mb-2">Delivery details</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="place_order">
          <div class="form-group"><label>Full name</label><input name="name" required value="<?= old('name', (string)$u['name']) ?>"></div>
          <div class="form-group"><label>Phone</label><input name="phone" required value="<?= old('phone', (string)($u['phone'] ?? '')) ?>"></div>
          <div class="form-group"><label>Address</label><textarea name="address" rows="3" required><?= old('address') ?></textarea></div>
          <div class="form-group"><label>Payment</label>
            <div class="checkbox-label"><input id="cod" type="radio" name="payment_method" value="cod" checked><label for="cod" style="margin:0;">Cash on Delivery</label></div>
            <div class="checkbox-label mt-1"><input id="online" type="radio" name="payment_method" value="online"><label for="online" style="margin:0;">Online payment</label></div>
          </div>
          <button class="btn btn-block" type="submit">Place order</button>
        </form>
      </div>
      <aside class="card">
        <h2 class="mb-2">Order summary</h2>
        <div class="table-wrap"><table><tbody><?php foreach ($checkout['lines'] as $line): ?>
          <tr><td><?= e($line['name']) ?></td><td>&times;<?= (int)$line['qty'] ?></td><td><?= e(money($line['price'] * $line['qty'])) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <div class="summary-total"><span>Total</span><span><?= e(money($checkout['total'])) ?></span></div>
      </aside>
    </div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

function view_pay(): string {
  global $pdo;
  require_login();
  $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_method = "online"');
  $stmt->execute([(int)input('id', 0), uid()]);
  $order = $stmt->fetch();
  ob_start();
  if (!$order): ?><div class="card"><h1>Order not found</h1></div><?php else: ?>
    <div class="card text-center" style="max-width:520px;margin:auto;">
      <h1>Online Payment</h1>
      <p class="muted">Order #<?= (int)$order['id'] ?> &middot; <?= e(money($order['total'])) ?></p>
      <p class="small muted">Click the button to mark this payment as paid.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay">
        <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
        <button class="btn btn-block" type="submit">Pay <?= e(money($order['total'])) ?></button></form>
    </div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

function view_success(): string {
  global $pdo;
  require_login();
  $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
  $stmt->execute([(int)input('id', 0), uid()]);
  $order = $stmt->fetch();
  ob_start(); ?>
  <div class="card text-center">
    <h1>Order placed!</h1>
    <?php if ($order): ?><p class="muted">Order #<?= (int)$order['id'] ?> &middot; <?= e(money($order['total'])) ?></p><?php endif; ?>
    <div class="row mt-3" style="justify-content:center;">
      <a class="btn" href="<?= url('orders') ?>">View orders</a>
      <a class="btn btn-ghost" href="<?= url('home') ?>">Continue shopping</a>
    </div>
  </div>
  <?php return ob_get_clean();
}

function view_orders(): string {
  global $pdo;
  require_login();
  $stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
  $stmt->execute([uid()]);
  $orders = $stmt->fetchAll();
  ob_start(); ?>
  <h1 class="mb-3">Your Orders</h1>
  <?php if (!$orders): ?><div class="card">No orders yet.</div><?php else: ?>
  <div class="card"><div class="table-wrap"><table><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
    <?php foreach ($orders as $o): ?>
      <tr><td>#<?= (int)$o['id'] ?></td><td><?= e($o['created_at']) ?></td><td><?= e(money($o['total'])) ?></td>
        <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
        <td><?= e($o['payment_status']) ?></td>
        <td><a class="btn btn-sm btn-ghost" href="<?= url('order', ['id' => (int)$o['id']]) ?>">View</a></td></tr>
    <?php endforeach; ?>
  </tbody></table></div></div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

function view_order(): string {
  global $pdo;
  require_login();
  $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
  $stmt->execute([(int)input('id', 0), uid()]);
  $order = $stmt->fetch();
  ob_start();
  if (!$order): ?><div class="card"><h1>Order not found</h1></div><?php else:
    $items = $pdo->prepare('SELECT oi.*, c.name FROM order_items oi JOIN components c ON c.id = oi.component_id WHERE oi.order_id = ?');
    $items->execute([(int)$order['id']]);
  ?>
    <div class="print-sheet">
      <div class="spread"><h1>Invoice #<?= (int)$order['id'] ?></h1><span class="badge badge-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></div>
      <p class="muted"><?= e($order['created_at']) ?> &middot; <?= e($order['payment_method']) ?> &middot; <?= e($order['payment_status']) ?></p>
      <p><strong><?= e($order['shipping_name']) ?></strong><br><?= e($order['shipping_phone']) ?><br><?= e($order['shipping_address']) ?></p>
      <div class="table-wrap"><table><thead><tr><th>Part</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>
        <?php foreach ($items->fetchAll() as $item): ?>
          <tr><td><?= e($item['name']) ?></td><td>&times;<?= (int)$item['quantity'] ?></td>
            <td><?= e(money($item['price'])) ?></td><td><?= e(money((float)$item['price'] * (int)$item['quantity'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <div class="summary-total"><span>Grand total</span><span><?= e(money($order['total'])) ?></span></div>
    </div>
    <div class="row mt-3 no-print">
      <button class="btn" type="button" onclick="window.print()">Print invoice</button>
      <?php if ($order['status'] === 'pending'): ?>
        <form method="post" data-confirm="Cancel this order?"><?= csrf_field() ?>
          <input type="hidden" name="action" value="cancel_order"><input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
          <button class="btn btn-danger" type="submit">Cancel order</button></form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <?php return ob_get_clean();
}

