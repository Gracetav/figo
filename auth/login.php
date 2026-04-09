<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$errors = [];
$usernameOrEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = trim((string)($_POST['username_or_email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($usernameOrEmail === '') {
        $errors['username_or_email'] = 'Username/Email wajib diisi.';
    }
    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id, username, email, password, role FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors['global'] = 'Login gagal. Cek kembali username/email dan password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            flash_set('global', 'Berhasil login.', 'success');
            header('Location: ' . BASE_URL . 'index.php');
            exit;
        }
    }
}

$title = 'Login';
$body_class = 'login-page';
require_once __DIR__ . '/../includes/layout_top.php';
?>
<div class="login-page-inner min-vh-100 d-flex flex-column position-relative">
  <div class="login-page-bg" aria-hidden="true"></div>

  <header class="login-page-header position-relative py-3 px-3 px-md-4">
    <div class="container">
      <div class="d-flex align-items-center gap-2 text-white text-opacity-90">
        <span class="login-page-mark rounded-3 d-inline-flex align-items-center justify-content-center">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M12 2L4 6v6c0 5 3.5 9.5 8 11 4.5-1.5 8-6 8-11V6l-8-4z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </span>
        <span class="fw-semibold tracking-tight">Kelereng Sparepart</span>
      </div>
    </div>
  </header>

  <main class="flex-grow-1 d-flex align-items-center py-4 py-md-5 position-relative">
    <div class="container">
      <div class="row justify-content-center align-items-center g-4 g-xl-5">
        <div class="col-12 col-lg-5 col-xl-5 d-none d-lg-block text-white">
              <p class="text-uppercase small fw-semibold text-white text-opacity-50 login-letter-spacing mb-2">Sistem Informasi</p>
          <h1 class="display-6 fw-bold lh-sm mb-3">Sparepart mobil &amp; motor dalam satu dashboard.</h1>
          <p class="text-white text-opacity-75 mb-4 lead fs-6">
            Kelola stok, transaksi, dan konfirmasi pembelian dengan tampilan yang rapi dan mudah dipahami.
          </p>
          <ul class="list-unstyled small text-white text-opacity-80 mb-0">
            <li class="d-flex align-items-start gap-2 mb-2">
              <span class="login-check mt-1">✓</span>
              <span>Role Admin &amp; Customer terpisah</span>
            </li>
            <li class="d-flex align-items-start gap-2 mb-2">
              <span class="login-check mt-1">✓</span>
              <span>Katalog sparepart dengan foto &amp; detail</span>
            </li>
            <li class="d-flex align-items-start gap-2">
              <span class="login-check mt-1">✓</span>
              <span>Pantau status pembelian secara real-time</span>
            </li>
          </ul>
        </div>

        <div class="col-12 col-md-10 col-lg-6 col-xl-5">
          <div class="login-card card border-0 shadow-lg">
            <div class="card-body p-4 p-sm-5">
              <div class="text-center text-lg-start mb-4">
                <h2 class="h3 fw-bold mb-1">Selamat datang</h2>
                <p class="text-secondary mb-0">Masuk untuk melanjutkan ke akun Anda.</p>
              </div>

              <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-danger border-0 rounded-3 d-flex align-items-start gap-2 py-3" role="alert">
                  <svg class="flex-shrink-0 mt-0" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                  </svg>
                  <span><?= htmlspecialchars($errors['global']) ?></span>
                </div>
              <?php endif; ?>

              <form method="post" novalidate class="login-form">
                <div class="mb-3">
                  <label class="form-label fw-medium" for="username_or_email">Username atau email</label>
                  <div class="input-group login-input-group">
                    <span class="input-group-text border-end-0 bg-transparent text-secondary">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </span>
                    <input id="username_or_email" type="text"
                           class="form-control border-start-0 ps-0 <?= isset($errors['username_or_email']) ? 'is-invalid' : '' ?>"
                           name="username_or_email" value="<?= htmlspecialchars($usernameOrEmail) ?>" placeholder="contoh@email.com"
                           autocomplete="username">
                  </div>
                  <?php if (isset($errors['username_or_email'])): ?>
                    <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['username_or_email']) ?></div>
                  <?php endif; ?>
                </div>

                <div class="mb-4">
                  <label class="form-label fw-medium" for="password">Password</label>
                  <div class="input-group login-input-group">
                    <span class="input-group-text border-end-0 bg-transparent text-secondary">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <input id="password" type="password"
                           class="form-control border-start-0 ps-0 <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           name="password" placeholder="••••••••" autocomplete="current-password">
                  </div>
                  <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['password']) ?></div>
                  <?php endif; ?>
                </div>

                <button class="btn btn-login w-100 py-3 rounded-3 fw-semibold" type="submit">Masuk</button>
              </form>
            </div>
          </div>

          <p class="text-center small text-white text-opacity-50 mt-4 mb-0">
            © <?= date('Y') ?> Kelereng Sparepart
          </p>
        </div>
      </div>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
