<?php

/* ---------------------------------------------------------------- bootstrap */
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
  'lifetime' => 0, 'path' => '/', 'domain' => '',
  'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'
]);
session_start();

/* Local defaults work on WAMP/XAMPP. On shared hosting, copy
   app/config.example.php to app/config.php and fill in your details. */
$configFile = __DIR__ . '/config.php';
if (is_file($configFile)) require $configFile;

$dsn = $dsn ?? 'mysql:host=localhost;dbname=pc_shop;charset=utf8mb4';
$dbUser = $dbUser ?? 'root';
$dbPass = $dbPass ?? '';
try {
  $pdo = new PDO($dsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
} catch (PDOException $ex) {
  http_response_code(500);
  exit('<h1>Database not available</h1><p>Start MySQL and import <code>database.sql</code>. ' .
       'Then check the settings at the top of <code>app/app.php</code>.</p>');
}

define('SITE_NAME', 'AK Computers');
define('CURRENCY', '₹');
define('PLACEHOLDER', 'assets/images/placeholder.svg');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('UPLOAD_URL', 'uploads/');
define('PER_PAGE', 12);

$JSON = [];
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $decoded = json_decode(file_get_contents('php://input'), true);
  if (is_array($decoded)) $JSON = $decoded;
}

/* ---------------------------------------------------------------- helpers */
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($amount): string { return CURRENCY . number_format((float)$amount, 2); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function input(string $key, $default = '') {
  global $JSON;
  if (array_key_exists($key, $JSON)) return $JSON[$key];
  if (isset($_POST[$key])) return $_POST[$key];
  if (isset($_GET[$key])) return $_GET[$key];
  return $default;
}
function url(string $page = 'home', array $params = []): string {
  if ($page === 'home' && !$params) return 'index.php';
  $params = array_merge(['p' => $page], $params);
  return 'index.php?' . http_build_query($params);
}
function redirect(string $to): void { header('Location: ' . $to); exit; }
function safe_target($target): string {
  $target = trim((string)$target);
  if ($target === '') return url('home');
  if (preg_match('/^index\.php/', $target)) return $target;
  if (preg_match('/^p=/', $target)) return 'index.php?' . $target;
  return url($target);
}
function set_flash(string $message, string $type = 'success'): void {
  $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}
function get_flash(): array {
  $messages = $_SESSION['flash'] ?? [];
  unset($_SESSION['flash']);
  return $messages;
}
function old(string $key, string $default = ''): string {
  return e($_SESSION['old'][$key] ?? $default);
}
function clear_old(): void { unset($_SESSION['old']); }
function csrf_token(): string {
  if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf_token'];
}
function csrf_field(): void {
  echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function check_csrf(): void {
  global $JSON;
  $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($JSON['csrf_token'] ?? '');
  if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    http_response_code(419);
    exit('Invalid security token. Please refresh the page and try again.');
  }
}
function user(): ?array {
  static $cache = null;
  static $loaded = false;
  if ($loaded) return $cache;
  $loaded = true;
  global $pdo;
  if (empty($_SESSION['user_id'])) return null;
  $stmt = $pdo->prepare('SELECT id, name, email, phone, role, is_blocked FROM users WHERE id = ?');
  $stmt->execute([(int)$_SESSION['user_id']]);
  $row = $stmt->fetch();
  if (!$row || (int)$row['is_blocked'] === 1) {
    unset($_SESSION['user_id']);
    return null;
  }
  $cache = $row;
  return $cache;
}
function uid(): int { return (int)(user()['id'] ?? 0); }
function require_login(): void {
  if (!user()) redirect(url('login', ['redirect' => $_SERVER['REQUEST_URI'] ?? '']));
}
function require_admin(): void {
  if (!user()) redirect(url('login'));
  if (user()['role'] !== 'admin') {
    http_response_code(403);
    exit('<h1>403 - Access denied</h1><p>Admin only.</p><a href="' . url('home') . '">Go home</a>');
  }
}
function login_locked(): bool {
  $until = (int)($_SESSION['login_lock_until'] ?? 0);
  if ($until > time()) return true;
  unset($_SESSION['login_lock_until'], $_SESSION['login_fails']);
  return false;
}
function login_fail(): void {
  $_SESSION['login_fails'] = (int)($_SESSION['login_fails'] ?? 0) + 1;
  if ((int)$_SESSION['login_fails'] >= 5) {
    $_SESSION['login_lock_until'] = time() + 15 * 60;
    unset($_SESSION['login_fails']);
  }
}
function json_out(array $data, int $code = 200): void {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
}
function json_error(string $message, int $code = 400): void { json_out(['ok' => false, 'error' => $message], $code); }

/* ---------------------------------------------------------------- data helpers */
function categories(): array {
  global $pdo;
  return $pdo->query('SELECT * FROM categories ORDER BY build_order, id')->fetchAll();
}
function component(int $id): ?array {
  global $pdo;
  $stmt = $pdo->prepare('SELECT c.*, cat.slug AS category_slug, cat.name AS category_name
                         FROM components c JOIN categories cat ON cat.id = c.category_id
                         WHERE c.id = ? AND c.is_active = 1');
  $stmt->execute([$id]);
  return $stmt->fetch() ?: null;
}
function build_items(int $buildId): array {
  global $pdo;
  $stmt = $pdo->prepare('SELECT bi.quantity, c.*, cat.slug AS category_slug, cat.name AS category_name
                         FROM build_items bi
                         JOIN components c ON c.id = bi.component_id
                         JOIN categories cat ON cat.id = c.category_id
                         WHERE bi.build_id = ? ORDER BY cat.build_order, c.name');
  $stmt->execute([$buildId]);
  return $stmt->fetchAll();
}
function normalize_build($items): array {
  $result = [];
  if (!is_array($items)) return $result;
  foreach ($items as $key => $value) {
    if (is_array($value)) {
      $id = (int)($value['id'] ?? 0);
      $qty = (int)($value['qty'] ?? 1);
      $slug = (string)($value['category_slug'] ?? $key);
    } else {
      $id = (int)$value; $qty = 1; $slug = (string)$key;
    }
    if ($id > 0) $result[$slug] = ['id' => $id, 'qty' => max(1, min(4, $qty))];
  }
  return $result;
}
function check_build(PDO $pdo, array $items): array {
  $errors = []; $warnings = []; $selected = [];
  foreach ($items as $key => $value) {
    $id = (int)(is_array($value) ? ($value['id'] ?? 0) : $value);
    $qty = (int)(is_array($value) ? ($value['qty'] ?? 1) : 1);
    if ($id <= 0) continue;
    $part = component($id);
    if (!$part) { $errors[] = 'Part #' . $id . ' is no longer available.'; continue; }
    $selected[(string)$part['category_slug']] = ['component' => $part, 'qty' => max(1, min(4, $qty))];
  }
  $total = 0;
  foreach ($selected as $row) {
    $part = $row['component']; $qty = $row['qty'];
    if ((int)$part['stock'] <= 0) $errors[] = $part['name'] . ' is out of stock.';
    elseif ($qty > (int)$part['stock']) $errors[] = 'Only ' . (int)$part['stock'] . ' units of ' . $part['name'] . ' are available.';
    if ($qty < 1 || $qty > 4) $errors[] = 'Quantity for ' . $part['name'] . ' must be 1 to 4.';
    $total += (float)$part['price'] * $qty;
  }
  $cpu = $selected['cpu']['component'] ?? null;
  $gpu = $selected['gpu']['component'] ?? null;
  $ram = $selected['ram']['component'] ?? null;
  $ramQty = (int)($selected['ram']['qty'] ?? 0);
  $psu = $selected['psu']['component'] ?? null;
  $cooler = $selected['cooler']['component'] ?? null;
  $power = ($cpu || $gpu) ? (int)($cpu['tdp'] ?? 0) + (int)($gpu['tdp'] ?? 0) + 100 : 0;
  $recommended = $power > 0 ? (int)ceil($power * 1.2) : 0;
  if ($psu && $recommended > 0 && (int)$psu['wattage'] < $recommended) {
    $warnings[] = 'PSU has less than 20% headroom. ' . $recommended . ' W or more is recommended.';
  }
  if ($selected && !isset($selected['storage'])) $warnings[] = 'No storage drive selected.';
  if ($ram && $ramQty < 2) $warnings[] = 'Only one RAM stick selected. Dual channel is recommended.';
  if ($cpu && !$cooler) $warnings[] = 'No cooler selected with your CPU.';
  return [
    'ok' => true, 'errors' => $errors, 'warnings' => $warnings, 'total' => round($total, 2),
    'wattage' => $power, 'recommended_psu' => $recommended, 'items' => $selected
  ];
}
function save_build(int $userId, string $name, array $items, int $buildId = 0): array {
  global $pdo;
  $result = check_build($pdo, $items);
  if ($result['errors']) throw new RuntimeException(implode(' ', $result['errors']));
  $pdo->beginTransaction();
  try {
    if ($buildId > 0) {
      $stmt = $pdo->prepare('UPDATE builds SET name = ?, total_price = ?, total_wattage = ?
                             WHERE id = ? AND user_id = ? AND is_prebuilt = 0');
      $stmt->execute([$name, $result['total'], $result['wattage'], $buildId, $userId]);
      $check = $pdo->prepare('SELECT share_token FROM builds WHERE id = ? AND user_id = ?');
      $check->execute([$buildId, $userId]);
      $token = $check->fetchColumn();
      if (!$token) throw new RuntimeException('Build not found.');
      $pdo->prepare('DELETE FROM build_items WHERE build_id = ?')->execute([$buildId]);
    } else {
      $token = bin2hex(random_bytes(16));
      $stmt = $pdo->prepare('INSERT INTO builds (user_id, name, total_price, total_wattage, share_token, is_prebuilt)
                             VALUES (?, ?, ?, ?, ?, 0)');
      $stmt->execute([$userId, $name, $result['total'], $result['wattage'], $token]);
      $buildId = (int)$pdo->lastInsertId();
    }
    $insert = $pdo->prepare('INSERT INTO build_items (build_id, component_id, quantity) VALUES (?, ?, ?)');
    foreach ($result['items'] as $row) $insert->execute([$buildId, (int)$row['component']['id'], (int)$row['qty']]);
    $pdo->commit();
    return ['build_id' => $buildId, 'share_token' => $token, 'result' => $result];
  } catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $ex;
  }
}
function cart_count(PDO $pdo, int $userId): int {
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM cart_items WHERE user_id = ?');
  $stmt->execute([$userId]);
  return (int)$stmt->fetchColumn();
}
function cart_add_component(PDO $pdo, int $userId, int $componentId, int $qty): string {
  $part = component($componentId);
  if (!$part) return 'That part is no longer available.';
  if ((int)$part['stock'] < 1) return 'Sorry, ' . $part['name'] . ' is out of stock.';
  $wanted = max(1, min(4, min($qty, (int)$part['stock'])));
  $stmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND component_id = ? AND build_id IS NULL');
  $stmt->execute([$userId, $componentId]);
  $row = $stmt->fetch();
  if ($row) {
    $newQty = min((int)$part['stock'], (int)$row['quantity'] + $wanted);
    $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, (int)$row['id']]);
    return 'Cart quantity updated.';
  }
  $pdo->prepare('INSERT INTO cart_items (user_id, component_id, build_id, quantity) VALUES (?, ?, NULL, ?)')
      ->execute([$userId, $componentId, $wanted]);
  return 'Part added to cart.';
}
function cart_add_build(PDO $pdo, int $userId, int $buildId, array $items = [], string $name = ''): string {
  if ($buildId > 0) {
    $stmt = $pdo->prepare('SELECT id FROM builds WHERE id = ? AND (user_id = ? OR is_prebuilt = 1)');
    $stmt->execute([$buildId, $userId]);
    if (!$stmt->fetch()) return 'That build is not available.';
  } else {
    $name = trim($name) ?: 'My Custom Build';
    $saved = save_build($userId, $name, $items);
    $buildId = $saved['build_id'];
  }
  $pdo->prepare('INSERT INTO cart_items (user_id, component_id, build_id, quantity) VALUES (?, NULL, ?, 1)')
      ->execute([$userId, $buildId]);
  return 'Build added to cart.';
}
function cart_lines(PDO $pdo, int $userId): array {
  $errors = []; $lines = [];
  $stmt = $pdo->prepare('SELECT id, component_id, build_id, quantity FROM cart_items WHERE user_id = ? ORDER BY id');
  $stmt->execute([$userId]);
  $rows = $stmt->fetchAll();
  if (!$rows) $errors[] = 'Your cart is empty.';
  $add = static function (array $part, int $qty) use (&$lines): void {
    $id = (int)$part['id'];
    if (isset($lines[$id])) $lines[$id]['qty'] += $qty;
    else $lines[$id] = [
      'component_id' => $id, 'name' => (string)$part['name'], 'price' => (float)$part['price'],
      'qty' => $qty, 'stock' => (int)$part['stock']
    ];
  };
  foreach ($rows as $row) {
    if ($row['component_id'] !== null) {
      $part = component((int)$row['component_id']);
      if (!$part) { $errors[] = 'A part in your cart is no longer available.'; continue; }
      $add($part, max(1, min(4, (int)$row['quantity'])));
      continue;
    }
    if ($row['build_id'] !== null) {
      $stmt = $pdo->prepare('SELECT id, name FROM builds WHERE id = ? AND (user_id = ? OR is_prebuilt = 1)');
      $stmt->execute([(int)$row['build_id'], $userId]);
      $build = $stmt->fetch();
      if (!$build) { $errors[] = 'A build in your cart is no longer available.'; continue; }
      $items = [];
      foreach (build_items((int)$build['id']) as $part) {
        $items[(string)$part['category_slug']] = ['id' => (int)$part['id'], 'qty' => (int)$part['quantity']];
      }
      $result = check_build($pdo, $items);
      if ($result['errors']) {
        foreach ($result['errors'] as $error) $errors[] = $build['name'] . ': ' . $error;
        continue;
      }
      foreach ($result['items'] as $selected) $add($selected['component'], (int)$selected['qty']);
    }
  }
  foreach ($lines as $line) {
    if ($line['qty'] > $line['stock']) $errors[] = 'Only ' . $line['stock'] . ' of ' . $line['name'] . ' available.';
  }
  $total = 0;
  foreach ($lines as $line) $total += $line['price'] * $line['qty'];
  return ['lines' => array_values($lines), 'total' => round($total, 2), 'errors' => array_values(array_unique($errors))];
}
function cart_display(PDO $pdo, int $userId): array {
  $stmt = $pdo->prepare('SELECT ci.id AS cart_id, ci.quantity, ci.component_id, ci.build_id,
                                c.name AS component_name, c.price AS component_price, c.stock, c.image,
                                b.name AS build_name
                         FROM cart_items ci
                         LEFT JOIN components c ON c.id = ci.component_id
                         LEFT JOIN builds b ON b.id = ci.build_id
                         WHERE ci.user_id = ? ORDER BY ci.id DESC');
  $stmt->execute([$userId]);
  $out = []; $total = 0;
  foreach ($stmt->fetchAll() as $row) {
    if ($row['component_id'] !== null) {
      $price = (float)$row['component_price'];
      $lineTotal = $price * (int)$row['quantity'];
      $total += $lineTotal;
      $out[] = [
        'type' => 'component', 'cart_id' => (int)$row['cart_id'], 'name' => $row['component_name'],
        'image' => $row['image'] ?: PLACEHOLDER, 'price' => $price, 'qty' => (int)$row['quantity'],
        'stock' => (int)$row['stock'], 'line_total' => $lineTotal, 'parts' => []
      ];
    } elseif ($row['build_id'] !== null) {
      $parts = build_items((int)$row['build_id']);
      $buildTotal = 0;
      foreach ($parts as $part) $buildTotal += (float)$part['price'] * (int)$part['quantity'];
      $total += $buildTotal;
      $out[] = [
        'type' => 'build', 'cart_id' => (int)$row['cart_id'], 'name' => $row['build_name'] ?: 'Build',
        'image' => PLACEHOLDER, 'price' => $buildTotal, 'qty' => 1, 'stock' => 0,
        'line_total' => $buildTotal, 'parts' => $parts
      ];
    }
  }
  return ['rows' => $out, 'total' => $total];
}
function specs_lines($json): array {
  $data = json_decode((string)$json, true);
  if (!is_array($data)) return [];
  $lines = [];
  foreach ($data as $key => $value) $lines[] = $key . ': ' . $value;
  return $lines;
}
function stock_badge(int $stock): string {
  if ($stock <= 0) return '<span class="badge badge-out">Out of stock</span>';
  if ($stock < 5) return '<span class="badge badge-low">Low stock (' . $stock . ')</span>';
  return '<span class="badge badge-ok">In stock</span>';
}
function part_card(array $p): string {
  return '<article class="card part-card">' .
    '<a href="' . url('product', ['id' => (int)$p['id']]) . '"><img src="' . e($p['image'] ?: PLACEHOLDER) . '" alt=""></a>' .
    '<div class="small muted">' . e($p['category_name'] ?? '') . '</div>' .
    '<a class="part-name" href="' . url('product', ['id' => (int)$p['id']]) . '">' . e($p['name']) . '</a>' .
    '<div class="price">' . e(money($p['price'])) . '</div>' .
    '<div class="small">' . stock_badge((int)$p['stock']) . '</div>' .
    '<a class="btn btn-sm btn-ghost" href="' . url('product', ['id' => (int)$p['id']]) . '">View</a>' .
  '</article>';
}
function upload_image(string $field): ?string {
  if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
  $file = $_FILES[$field];
  if ($file['size'] > 2 * 1024 * 1024) return null;
  $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']);
  if (!isset($allowed[$mime])) return null;
  if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
  $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
  return move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name) ? UPLOAD_URL . $name : null;
}
function parse_specs(string $text): string {
  $specs = [];
  foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
    if (trim($line) === '' || strpos($line, ':') === false) continue;
    [$key, $value] = explode(':', $line, 2);
    $specs[trim($key)] = trim($value);
  }
  return json_encode($specs, JSON_UNESCAPED_UNICODE);
}

