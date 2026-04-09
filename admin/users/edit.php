<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

require_role('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'admin/users/index.php');
    exit;
}

$stmt = db()->prepare('SELECT id, username, email, role FROM users WHERE id=?');
$stmt->execute([$id]);
$userRow = $stmt->fetch();
if (!$userRow) {
    flash_set('global', 'Pengguna tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/users/index.php');
    exit;
}

$errors = [];
$data = [
    'username' => (string)$userRow['username'],
    'email' => (string)$userRow['email'],
    'role' => (string)$userRow['role'],
    'password' => '',
    'password2' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid.';
    }
    $data['username'] = trim((string)($_POST['username'] ?? ''));
    $data['email'] = trim((string)($_POST['email'] ?? ''));
    $data['role'] = (string)($_POST['role'] ?? 'customer');
    $data['password'] = (string)($_POST['password'] ?? '');
    $data['password2'] = (string)($_POST['password2'] ?? '');

    if ($data['username'] === '') {
        $errors['username'] = 'Username wajib diisi.';
    } elseif (strlen($data['username']) < 3) {
        $errors['username'] = 'Username minimal 3 karakter.';
    }
    if ($data['email'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email tidak valid.';
    }
    if (!in_array($data['role'], ['admin', 'customer'], true)) {
        $errors['role'] = 'Role tidak valid.';
    }
    if ($data['password'] !== '' || $data['password2'] !== '') {
        if (strlen($data['password']) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        }
        if ($data['password'] !== $data['password2']) {
            $errors['password2'] = 'Konfirmasi password tidak sama.';
        }
    }

    if (!$errors) {
        try {
            if ($data['password'] !== '') {
                $hash = password_hash($data['password'], PASSWORD_BCRYPT);
                $upd = db()->prepare('UPDATE users SET username=?, email=?, role=?, password=? WHERE id=?');
                $upd->execute([$data['username'], $data['email'], $data['role'], $hash, $id]);
            } else {
                $upd = db()->prepare('UPDATE users SET username=?, email=?, role=? WHERE id=?');
                $upd->execute([$data['username'], $data['email'], $data['role'], $id]);
            }

            $me = current_user();
            if ($me && (int)$me['id'] === $id) {
                $_SESSION['user']['username'] = $data['username'];
                $_SESSION['user']['email'] = $data['email'];
                $_SESSION['user']['role'] = $data['role'];
            }

            flash_set('global', 'Data pengguna berhasil diperbarui.', 'success');
            header('Location: ' . BASE_URL . 'admin/users/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menyimpan. Username atau email mungkin sudah dipakai.';
        }
    }
}

$title = 'Edit Pengguna';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Edit Pengguna</div>
          <div class="text-secondary small">ID #<?= (int)$id ?> — kosongkan password jika tidak ingin mengganti.</div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/users/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>
          <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label class="form-label">Username</label>
                <input class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" name="username" value="<?= htmlspecialchars($data['username']) ?>" autocomplete="username">
                <?php if (isset($errors['username'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['username']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label">Email</label>
                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" name="email" value="<?= htmlspecialchars($data['email']) ?>" autocomplete="email">
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label">Role</label>
                <select class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>" name="role">
                  <option value="customer" <?= $data['role'] === 'customer' ? 'selected' : '' ?>>customer</option>
                  <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                </select>
                <?php if (isset($errors['role'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['role']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6"></div>
              <div class="col-12 col-md-6">
                <label class="form-label">Password baru (opsional)</label>
                <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" name="password" autocomplete="new-password">
                <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label">Ulangi password baru</label>
                <input type="password" class="form-control <?= isset($errors['password2']) ? 'is-invalid' : '' ?>" name="password2" autocomplete="new-password">
                <?php if (isset($errors['password2'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['password2']) ?></div><?php endif; ?>
              </div>
            </div>
            <div class="d-flex gap-2 mt-4">
              <button class="btn btn-dark rounded-pill" type="submit">Simpan</button>
              <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/users/index.php">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>
