<?php
require_once __DIR__ . '/app.php';

/* ---------------------------------------------------------------- JSON endpoints */
if (isset($_GET['ajax'])) {
  header('Content-Type: application/json; charset=utf-8');
  $ajax = (string)$_GET['ajax'];
  try {
    if ($ajax === 'parts') {
      $slug = (string)input('category', 'cpu');
      $search = trim((string)input('search', ''));
      $brand = (string)input('brand', '');
      $sort = (string)input('sort', 'name');
      $rawBuild = input('build', []);
      $build = normalize_build(is_string($rawBuild) ? json_decode($rawBuild, true) : $rawBuild);
      $where = ['cat.slug = ?', 'c.is_active = 1'];
      $params = [$slug];
      if ($search !== '') {
        $where[] = '(c.name LIKE ? OR c.brand LIKE ? OR c.description LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
      }
      if ($brand !== '') { $where[] = 'c.brand = ?'; $params[] = $brand; }
      $orders = [
        'name' => 'c.name ASC', 'price_asc' => 'c.price ASC', 'price_desc' => 'c.price DESC', 'stock' => 'c.stock DESC'
      ];
      $order = $orders[$sort] ?? $orders['name'];
      $stmt = $pdo->prepare('SELECT c.*, cat.slug AS category_slug, cat.name AS category_name
                             FROM components c JOIN categories cat ON cat.id = c.category_id
                             WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order);
      $stmt->execute($params);
      $parts = [];
      foreach ($stmt->fetchAll() as $p) {
        $selected = isset($build[$slug]) && (int)$build[$slug]['id'] === (int)$p['id'];
        $qty = isset($build[$slug]['qty']) ? (int)$build[$slug]['qty'] : (int)input('qty', 2);
        $needQty = in_array($slug, ['ram', 'storage'], true) ? max(1, min(4, $qty)) : 1;
        $compatible = (int)$p['stock'] >= $needQty;
        $parts[] = [
          'id' => (int)$p['id'], 'name' => $p['name'], 'brand' => $p['brand'],
          'price' => (float)$p['price'], 'stock' => (int)$p['stock'],
          'image' => $p['image'] ?: PLACEHOLDER, 'specs' => specs_lines($p['specs_json']),
          'selected' => $selected, 'compatible' => $compatible,
          'reason' => $compatible ? '' : 'Only ' . (int)$p['stock'] . ' available' . ($needQty > 1 ? ' for ' . $needQty . ' selected' : '')
        ];
      }
      json_out(['ok' => true, 'parts' => $parts]);
    } elseif ($ajax === 'check') {
      json_out(check_build($pdo, normalize_build(input('build', []))));
    } elseif ($ajax === 'save') {
      require_login(); check_csrf();
      $name = trim((string)input('name', ''));
      if ($name === '' || strlen($name) > 100) json_error('Enter a build name (max 100 characters).');
      $saved = save_build(uid(), $name, normalize_build(input('build', [])), (int)input('build_id', 0));
      json_out([
        'ok' => true, 'build_id' => $saved['build_id'], 'share_token' => $saved['share_token'],
        'message' => 'Build saved successfully.'
      ]);
    } elseif ($ajax === 'cart') {
      require_login(); check_csrf();
      $action = (string)input('action', '');
      $message = 'Unknown cart action.';
      if ($action === 'add_component') $message = cart_add_component($pdo, uid(), (int)input('id', 0), (int)input('qty', 1));
      elseif ($action === 'add_build') $message = cart_add_build($pdo, uid(), (int)input('build_id', 0), normalize_build(input('build', [])), (string)input('name', ''));
      elseif ($action === 'update') {
        $cartId = (int)input('id', 0); $qty = max(1, min(4, (int)input('qty', 1)));
        $stmt = $pdo->prepare('SELECT ci.component_id, c.stock FROM cart_items ci
                               LEFT JOIN components c ON c.id = ci.component_id
                               WHERE ci.id = ? AND ci.user_id = ?');
        $stmt->execute([$cartId, uid()]);
        $row = $stmt->fetch();
        if (!$row) json_error('Cart item not found.');
        if ($row['component_id'] !== null && $qty > (int)$row['stock']) json_error('Only ' . (int)$row['stock'] . ' available.');
        $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$qty, $cartId]);
        $message = 'Quantity updated.';
      } elseif ($action === 'remove') {
        $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([(int)input('id', 0), uid()]);
        $message = 'Item removed.';
      }
      json_out(['ok' => true, 'message' => $message, 'cart_count' => cart_count($pdo, uid())]);
    } elseif ($ajax === 'count') {
      json_out(['ok' => true, 'count' => user() ? cart_count($pdo, uid()) : 0]);
    } elseif ($ajax === 'export_orders') {
      require_admin();
      header('Content-Type: text/csv; charset=utf-8');
      header('Content-Disposition: attachment; filename="ak-orders.csv"');
      $out = fopen('php://output', 'w');
      fputcsv($out, ['Order ID', 'Date', 'Customer', 'Total', 'Status', 'Payment']);
      $stmt = $pdo->query('SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC');
      foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, [$row['id'], $row['created_at'], $row['customer'], $row['total'], $row['status'], $row['payment_status']]);
      }
      fclose($out);
      exit;
    } else {
      json_error('Unknown request.', 404);
    }
  } catch (Throwable $ex) {
    json_error('Unexpected error: ' . $ex->getMessage(), 500);
  }
  exit;
}

/* ---------------------------------------------------------------- form actions */
if (is_post()) {
  check_csrf();
  $action = (string)input('action', '');
  try {
    if ($action === 'login') {
      if (login_locked()) {
        set_flash('Too many failed attempts. Try again in 15 minutes.', 'error');
        redirect(url('login', ['redirect' => input('redirect', '')]));
      }
      $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
      $stmt->execute([trim((string)input('email', ''))]);
      $row = $stmt->fetch();
      if ($row && password_verify((string)input('password', ''), $row['password_hash']) && !(int)$row['is_blocked']) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['id'];
        unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
        $targetRedirect = input('redirect', '');
        if ($targetRedirect === '' && $row['role'] === 'admin') {
          redirect(url('admin'));
        }
        redirect(safe_target($targetRedirect));
      }
      login_fail();
      set_flash('Invalid email or password.', 'error');
      redirect(url('login', ['redirect' => input('redirect', '')]));
    } elseif ($action === 'register') {
      $name = trim((string)input('name', ''));
      $email = trim((string)input('email', ''));
      $password = (string)input('password', '');
      if ($name === '' || $email === '' || strlen($password) < 6) {
        set_flash('Enter a name, email and a password of at least 6 characters.', 'error');
        redirect(url('register'));
      }
      $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
      $check->execute([$email]);
      if ($check->fetch()) {
        set_flash('That email is already registered.', 'error');
        redirect(url('register'));
      }
      $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, "customer")');
      $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), trim((string)input('phone', ''))]);
      session_regenerate_id(true);
      $_SESSION['user_id'] = (int)$pdo->lastInsertId();
      set_flash('Welcome to AK Computers!');
      redirect(url('home'));
    } elseif ($action === 'profile') {
      require_login();
      $name = trim((string)input('name', ''));
      $email = trim((string)input('email', ''));
      $phone = trim((string)input('phone', ''));
      $password = (string)input('password', '');
      if ($name === '' || $email === '') {
        set_flash('Name and email are required.', 'error');
        redirect(url('profile'));
      }
      $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?');
      $stmt->execute([$name, $email, $phone, uid()]);
      if ($password !== '') {
        if (strlen($password) < 6) {
          set_flash('New password must be at least 6 characters.', 'error');
          redirect(url('profile'));
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), uid()]);
      }
      set_flash('Profile updated.');
      redirect(url('profile'));
    } elseif ($action === 'cart_add') {
      require_login();
      set_flash(cart_add_component($pdo, uid(), (int)input('id', 0), (int)input('qty', 1)));
      redirect(url((string)input('back', 'cart')));
    } elseif ($action === 'cart_add_build') {
      require_login();
      set_flash(cart_add_build($pdo, uid(), (int)input('build_id', 0)));
      redirect(url('cart'));
    } elseif ($action === 'cart_update') {
      require_login();
      $cartId = (int)input('id', 0); $qty = max(1, min(4, (int)input('qty', 1)));
      $stmt = $pdo->prepare('SELECT ci.component_id, c.stock FROM cart_items ci
                             LEFT JOIN components c ON c.id = ci.component_id
                             WHERE ci.id = ? AND ci.user_id = ?');
      $stmt->execute([$cartId, uid()]);
      $row = $stmt->fetch();
      if (!$row) set_flash('Cart item not found.', 'error');
      elseif ($row['component_id'] !== null && $qty > (int)$row['stock']) set_flash('Only ' . (int)$row['stock'] . ' available.', 'error');
      else {
        $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$qty, $cartId]);
        set_flash('Quantity updated.');
      }
      redirect(url('cart'));
    } elseif ($action === 'cart_remove') {
      require_login();
      $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([(int)input('id', 0), uid()]);
      set_flash('Item removed from cart.');
      redirect(url('cart'));
    } elseif ($action === 'cart_clear') {
      require_login();
      $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([uid()]);
      set_flash('Cart cleared.');
      redirect(url('cart'));
    } elseif ($action === 'duplicate_build') {
      require_login();
      $stmt = $pdo->prepare('SELECT name FROM builds WHERE id = ? AND user_id = ? AND is_prebuilt = 0');
      $stmt->execute([(int)input('id', 0), uid()]);
      $name = $stmt->fetchColumn();
      if (!$name) set_flash('Build not found.', 'error');
      else {
        $items = [];
        foreach (build_items((int)input('id', 0)) as $part) {
          $items[(string)$part['category_slug']] = ['id' => (int)$part['id'], 'qty' => (int)$part['quantity']];
        }
        $saved = save_build(uid(), $name . ' (copy)', $items);
        set_flash('Build duplicated.');
        redirect(url('builder', ['id' => $saved['build_id']]));
      }
      redirect(url('builds'));
    } elseif ($action === 'delete_build') {
      require_login();
      $pdo->prepare('DELETE FROM builds WHERE id = ? AND user_id = ? AND is_prebuilt = 0')->execute([(int)input('id', 0), uid()]);
      set_flash('Build deleted.');
      redirect(url('builds'));
    } elseif ($action === 'place_order') {
      require_login();
      $name = trim((string)input('name', ''));
      $phone = trim((string)input('phone', ''));
      $addr = trim((string)input('address', ''));
      $payment = (string)input('payment_method', 'cod');
      if ($name === '' || $phone === '' || $addr === '' || !in_array($payment, ['cod', 'online'], true)) {
        $_SESSION['old'] = $_POST;
        set_flash('Please fill in all delivery details.', 'error');
        redirect(url('checkout'));
      }
      $checkout = cart_lines($pdo, uid());
      if ($checkout['errors']) {
        set_flash(implode(' ', $checkout['errors']), 'error');
        redirect(url('cart'));
      }
      $pdo->beginTransaction();
      try {
        $stmt = $pdo->prepare('INSERT INTO orders
          (user_id, total, status, payment_method, payment_status, shipping_name, shipping_phone, shipping_address)
          VALUES (?, ?, "pending", ?, "unpaid", ?, ?, ?)');
        $stmt->execute([uid(), $checkout['total'], $payment, $name, $phone, $addr]);
        $orderId = (int)$pdo->lastInsertId();
        $insert = $pdo->prepare('INSERT INTO order_items (order_id, component_id, quantity, price) VALUES (?, ?, ?, ?)');
        $reduce = $pdo->prepare('UPDATE components SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($checkout['lines'] as $line) {
          $insert->execute([$orderId, $line['component_id'], $line['qty'], $line['price']]);
          $reduce->execute([$line['qty'], $line['component_id'], $line['qty']]);
          if ($reduce->rowCount() !== 1) throw new RuntimeException('Stock changed while ordering.');
        }
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([uid()]);
        $pdo->commit();
        clear_old();
      } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('Could not place your order. Please check your cart and try again.', 'error');
        redirect(url('cart'));
      }
      redirect($payment === 'online' ? url('pay', ['id' => $orderId]) : url('success', ['id' => $orderId]));
    } elseif ($action === 'pay') {
      require_login();
      $pdo->prepare('UPDATE orders SET payment_status = "paid" WHERE id = ? AND user_id = ?')->execute([(int)input('id', 0), uid()]);
      set_flash('Demo payment successful.');
      redirect(url('success', ['id' => (int)input('id', 0)]));
    } elseif ($action === 'cancel_order') {
      require_login();
      $orderId = (int)input('id', 0);
      $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ?');
      $stmt->execute([$orderId, uid()]);
      if ($stmt->fetchColumn() === 'pending') {
        $pdo->beginTransaction();
        $items = $pdo->prepare('SELECT component_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $restore = $pdo->prepare('UPDATE components SET stock = stock + ? WHERE id = ?');
        foreach ($items->fetchAll() as $item) $restore->execute([(int)$item['quantity'], (int)$item['component_id']]);
        $pdo->prepare('UPDATE orders SET status = "cancelled" WHERE id = ?')->execute([$orderId]);
        $pdo->commit();
        set_flash('Order cancelled. Stock has been restored.');
      } else set_flash('Only pending orders can be cancelled.', 'error');
      redirect(url('orders'));
    } elseif ($action === 'save_category') {
      require_admin();
      $id = (int)input('id', 0);
      $name = trim((string)input('name', ''));
      $slug = trim((string)input('slug', ''));
      $order = (int)input('build_order', 0);
      if ($name === '' || $slug === '') set_flash('Name and slug are required.', 'error');
      elseif ($id > 0) {
        $pdo->prepare('UPDATE categories SET name = ?, slug = ?, build_order = ? WHERE id = ?')->execute([$name, $slug, $order, $id]);
        set_flash('Category updated.');
      } else {
        $pdo->prepare('INSERT INTO categories (name, slug, build_order) VALUES (?, ?, ?)')->execute([$name, $slug, $order]);
        set_flash('Category added.');
      }
      redirect(url('admin', ['tab' => 'categories']));
    } elseif ($action === 'delete_category') {
      require_admin();
      try {
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)input('id', 0)]);
        set_flash('Category deleted.');
      } catch (Throwable $ex) { set_flash('Cannot delete a category that still has parts.', 'error'); }
      redirect(url('admin', ['tab' => 'categories']));
    } elseif ($action === 'save_component') {
      require_admin();
      $id = (int)input('id', 0);
      $data = [
        (int)input('category_id', 0), trim((string)input('name', '')), trim((string)input('brand', '')),
        (float)input('price', 0), (int)input('stock', 0), trim((string)input('description', '')),
        trim((string)input('socket', '')), trim((string)input('ram_type', '')), trim((string)input('form_factor', '')),
        (int)input('tdp', 0), (int)input('wattage', 0), (int)input('gpu_length_mm', 0),
        (int)input('cooler_height_mm', 0), trim((string)input('storage_interface', '')),
        parse_specs((string)input('specs_text', '')), (int)input('is_active', 0)
      ];
      $image = upload_image('image');
      if ($data[1] === '' || $data[0] <= 0) set_flash('Category and name are required.', 'error');
      elseif ($id > 0) {
        $sql = 'UPDATE components SET category_id=?, name=?, brand=?, price=?, stock=?, description=?, socket=?, ram_type=?, form_factor=?, tdp=?, wattage=?, gpu_length_mm=?, cooler_height_mm=?, storage_interface=?, specs_json=?, is_active=?';
        if ($image) { $sql .= ', image=?'; $data[] = $image; }
        $sql .= ' WHERE id=?'; $data[] = $id;
        $pdo->prepare($sql)->execute($data);
        set_flash('Component updated.');
      } else {
        $sql = 'INSERT INTO components (category_id, name, brand, price, stock, description, socket, ram_type, form_factor, tdp, wattage, gpu_length_mm, cooler_height_mm, storage_interface, specs_json, is_active, image)';
        $sql .= ' VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $data[] = $image ?: PLACEHOLDER;
        $pdo->prepare($sql)->execute($data);
        set_flash('Component added.');
      }
      redirect(url('admin', ['tab' => 'components']));
    } elseif ($action === 'delete_component') {
      require_admin();
      $pdo->prepare('DELETE FROM components WHERE id = ?')->execute([(int)input('id', 0)]);
      set_flash('Component deleted.');
      redirect(url('admin', ['tab' => 'components']));
    } elseif ($action === 'order_status') {
      require_admin();
      $orderId = (int)input('id', 0); $status = (string)input('status', 'pending');
      $allowed = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
      if (!in_array($status, $allowed, true)) { set_flash('Invalid status.', 'error'); redirect(url('admin', ['tab' => 'orders'])); }
      $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
      $stmt->execute([$orderId]);
      $old = $stmt->fetchColumn();
      $pdo->beginTransaction();
      if ($status === 'cancelled' && $old !== 'cancelled') {
        $items = $pdo->prepare('SELECT component_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $restore = $pdo->prepare('UPDATE components SET stock = stock + ? WHERE id = ?');
        foreach ($items->fetchAll() as $item) $restore->execute([(int)$item['quantity'], (int)$item['component_id']]);
      } elseif ($old === 'cancelled' && $status !== 'cancelled') {
        $items = $pdo->prepare('SELECT component_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $reduce = $pdo->prepare('UPDATE components SET stock = stock - ? WHERE id = ?');
        foreach ($items->fetchAll() as $item) $reduce->execute([(int)$item['quantity'], (int)$item['component_id']]);
      }
      $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
      $pdo->commit();
      set_flash('Order status updated.');
      redirect(url('admin', ['tab' => 'order', 'id' => $orderId]));
    } elseif ($action === 'toggle_block') {
      require_admin();
      $pdo->prepare('UPDATE users SET is_blocked = 1 - is_blocked WHERE id = ? AND role != "admin"')->execute([(int)input('id', 0)]);
      set_flash('User updated.');
      redirect(url('admin', ['tab' => 'users']));
    } elseif ($action === 'save_prebuilt') {
      require_admin();
      $name = trim((string)input('name', ''));
      $items = normalize_build(input('items', []));
      if ($name === '' || !$items) { set_flash('Enter a name and select at least one part.', 'error'); }
      else {
        $result = check_build($pdo, $items);
        if ($result['errors']) set_flash(implode(' ', $result['errors']), 'error');
        else {
          $token = 'prebuilt' . bin2hex(random_bytes(8));
          $pdo->beginTransaction();
          $pdo->prepare('INSERT INTO builds (user_id, name, total_price, total_wattage, share_token, is_prebuilt)
                         VALUES (NULL, ?, ?, ?, ?, 1)')
              ->execute([$name, $result['total'], $result['wattage'], $token]);
          $buildId = (int)$pdo->lastInsertId();
          $insert = $pdo->prepare('INSERT INTO build_items (build_id, component_id, quantity) VALUES (?, ?, ?)');
          foreach ($result['items'] as $row) $insert->execute([$buildId, (int)$row['component']['id'], (int)$row['qty']]);
          $pdo->commit();
          set_flash('Pre-built PC added.');
        }
      }
      redirect(url('admin', ['tab' => 'prebuilt']));
    } elseif ($action === 'delete_prebuilt') {
      require_admin();
      $pdo->prepare('DELETE FROM builds WHERE id = ? AND is_prebuilt = 1')->execute([(int)input('id', 0)]);
      set_flash('Pre-built PC deleted.');
      redirect(url('admin', ['tab' => 'prebuilt']));
    } else {
      set_flash('Unknown action.', 'error');
      redirect(url((string)input('p', 'home')));
    }
  } catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('Something went wrong. Please try again.', 'error');
    redirect(url((string)input('p', 'home')));
  }
  exit;
}

