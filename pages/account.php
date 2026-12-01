<?php
require_once __DIR__ . '/../app/app.php';

function view_login(): string {
  $redirect = (string)input('redirect', '');
  ob_start(); ?>
  <div class="card" style="max-width:460px;margin:auto;">
    <h1 class="mb-2">Login</h1>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="login">
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
      <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?= old('email') ?>"></div>
      <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
      <button class="btn btn-block" type="submit">Login</button>
    </form>
    <p class="small muted mt-2">No account? <a href="<?= url('register', ['redirect' => $redirect]) ?>">Register</a></p>
   
  </div>
  <?php return ob_get_clean();
}

function view_register(): string {
  ob_start(); ?>
  <div class="card" style="max-width:460px;margin:auto;">
    <h1 class="mb-2">Register</h1>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="register">
      <div class="form-group"><label>Name</label><input name="name" required value="<?= old('name') ?>"></div>
      <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?= old('email') ?>"></div>
      <div class="form-group"><label>Phone</label><input name="phone" value="<?= old('phone') ?>"></div>
      <div class="form-group"><label>Password (min 6)</label><input type="password" name="password" required minlength="6"></div>
      <button class="btn btn-block" type="submit">Create account</button>
    </form>
    <p class="small muted mt-2">Already registered? <a href="<?= url('login') ?>">Login</a></p>
  </div>
  <?php return ob_get_clean();
}

function view_profile(): string {
  require_login();
  $u = user();
  ob_start(); ?>
  <div class="card" style="max-width:560px;margin:auto;">
    <h1 class="mb-2">My Profile</h1>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="form-group"><label>Name</label><input name="name" required value="<?= e($u['name']) ?>"></div>
      <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?= e($u['email']) ?>"></div>
      <div class="form-group"><label>Phone</label><input name="phone" value="<?= e($u['phone'] ?? '') ?>"></div>
      <div class="form-group"><label>New password (leave blank to keep)</label><input type="password" name="password" minlength="6"></div>
      <button class="btn" type="submit">Save changes</button>
    </form>
  </div>
  <?php return ob_get_clean();
}

