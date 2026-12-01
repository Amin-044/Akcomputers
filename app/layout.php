<?php
require_once __DIR__ . '/app.php';

/* ---------------------------------------------------------------- layout */
function render(string $title, string $content, bool $admin = false): void {
  global $pdo;
  $u = user();
  $cart = $u ? cart_count($pdo, (int)$u['id']) : 0;
  $page = (string)($_GET['p'] ?? 'home');
  ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - <?= e(SITE_NAME) ?></title>
  <link rel="stylesheet" href="assets/style.css?v=7">
</head>
<body<?= $admin ? ' class="admin-body"' : '' ?>>
<?php if ($admin): ?>
  <div class="admin-layout">
    <aside class="admin-sidebar">
      <a class="brand" href="<?= url('home') ?>">AK<span>Computers</span></a>
      <nav>
        <?php
        $tabs = [
          'dashboard' => 'Dashboard', 'categories' => 'Categories', 'components' => 'Components',
          'orders' => 'Orders', 'users' => 'Users', 'prebuilt' => 'Pre-built PCs'
        ];
        $tab = (string)($_GET['tab'] ?? 'dashboard');
        foreach ($tabs as $key => $label): ?>
          <a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= url('admin', ['tab' => $key]) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= url('home') ?>">View site</a>
        <a href="<?= url('logout') ?>">Logout</a>
      </nav>
    </aside>
    <main class="admin-main">
      <?php foreach (get_flash() as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
<?php else: ?>
  <header class="site-header">
    <div class="container nav-wrap">
      <a class="brand" href="<?= url('home') ?>">AK<span>Computers</span></a>
      <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false">&#9776;</button>
      <nav class="main-nav" id="mainNav">
        <a class="<?= $page === 'home' ? 'active' : '' ?>" href="<?= url('home') ?>">Home</a>
        <a class="<?= $page === 'products' || $page === 'product' ? 'active' : '' ?>" href="<?= url('products') ?>">Parts</a>
        <a class="<?= $page === 'builder' ? 'active' : '' ?>" href="<?= url('builder') ?>">Build PC</a>
        <a class="<?= $page === 'prebuilt' ? 'active' : '' ?>" href="<?= url('prebuilt') ?>">Pre-built</a>
        <?php if ($u): ?>
          <a class="<?= $page === 'builds' ? 'active' : '' ?>" href="<?= url('builds') ?>">My Builds</a>
          <a class="<?= $page === 'orders' || $page === 'order' ? 'active' : '' ?>" href="<?= url('orders') ?>">Orders</a>
        <?php endif; ?>
        <a class="<?= $page === 'cart' ? 'active' : '' ?>" href="<?= url('cart') ?>">Cart
          <?php if ($cart): ?><span class="badge badge-ok"><?= $cart ?></span><?php endif; ?>
        </a>
        <?php if ($u && $u['role'] === 'admin'): ?>
          <a class="<?= $page === 'admin' ? 'active' : '' ?>" href="<?= url('admin') ?>">Admin</a>
        <?php endif; ?>
        <?php if ($u): ?>
          <a class="<?= $page === 'profile' ? 'active' : '' ?>" href="<?= url('profile') ?>"><?= e($u['name']) ?></a>
          <a href="<?= url('logout') ?>">Logout</a>
        <?php else: ?>
          <a class="btn" href="<?= url('login') ?>">Login</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <main class="container site-main">
    <?php foreach (get_flash() as $flash): ?>
      <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
  <footer class="site-footer">
    <div class="container spread">
      <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> - simple PHP shop</span>
      <span>Build any combination. Stock is the only limit.</span>
    </div>
  </footer>
<?php endif; ?>
<div id="toastBox" class="toast-box"></div>
<script>window.AK = { csrf: <?= json_encode(csrf_token()) ?>, loggedIn: <?= json_encode((bool)$u) ?> };</script>
<script src="assets/app.js?v=7"></script>
</body>
</html>
<?php
}

