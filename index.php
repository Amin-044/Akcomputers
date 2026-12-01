<?php
require_once __DIR__ . '/app/app.php';        // database, helpers, data functions
require_once __DIR__ . '/app/handlers.php';  // POST forms + JSON endpoints
require_once __DIR__ . '/app/layout.php';    // render()
require_once __DIR__ . '/pages/shop.php';    // home + catalogue
require_once __DIR__ . '/pages/builds.php';  // builder + saved builds
require_once __DIR__ . '/pages/orders.php';  // cart + checkout + orders
require_once __DIR__ . '/pages/account.php'; // login + profile
require_once __DIR__ . '/pages/admin.php';   // admin page

$page = (string)($_GET['p'] ?? 'home');

if ($page === 'logout') {
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
  }
  session_destroy();
  redirect(url('home'));
}

$routes = [
  'home' => ['Home', 'view_home', false],
  'products' => ['Parts', 'view_products', false],
  'product' => ['Part', 'view_product', false],
  'builder' => ['PC Builder', 'view_builder', false],
  'prebuilt' => ['Pre-built PCs', 'view_prebuilt', false],
  'builds' => ['My Builds', 'view_builds', false],
  'shared' => ['Shared Build', 'view_shared', false],
  'quote' => ['Quotation', 'view_quote', false],
  'cart' => ['Cart', 'view_cart', false],
  'checkout' => ['Checkout', 'view_checkout', false],
  'pay' => ['Payment', 'view_pay', false],
  'success' => ['Order Placed', 'view_success', false],
  'orders' => ['Orders', 'view_orders', false],
  'order' => ['Invoice', 'view_order', false],
  'login' => ['Login', 'view_login', false],
  'register' => ['Register', 'view_register', false],
  'profile' => ['Profile', 'view_profile', false],
  'admin' => ['Admin', 'view_admin', true],
];

if (!isset($routes[$page])) $page = 'home';
[$title, $function, $isAdmin] = $routes[$page];
render($title, $function(), $isAdmin);
