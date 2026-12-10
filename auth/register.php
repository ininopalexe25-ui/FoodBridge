<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$username = '';
$nama = '';
$role = 'donatur';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');
    $role = (string) ($_POST['role'] ?? 'donatur');

    if ($username === '' || $nama === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $error = 'Username 3–50 karakter, hanya huruf, angka, titik, garis bawah, atau tanda hubung.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (!in_array($role, ['donatur', 'penerima', 'relawan'], true)) {
        $error = 'Role tidak valid.';
    } else {
        try {
            $existing = getDb()->selectOne('users', 'id', ['username' => $username]);

            if ($existing !== null) {
                $error = 'Username sudah digunakan. Silakan pilih username lain.';
            } else {
                getDb()->insert('users', [
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => $role,
                    'nama' => $nama,
                ]);

                setFlash('success', 'Register berhasil! Silakan login dengan akun baru Anda.');
                redirect('auth/login.php');
            }
        } catch (DatabaseException $e) {
            $error = 'Register gagal. Silakan coba lagi atau gunakan username lain.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center py-4 py-lg-5">
    <div class="col-xl-10">
        <div class="auth-shell">
            <aside class="auth-side">
                <div>
                    <span class="badge-soft mb-3">🌱 Bergabung</span>
                    <h2 class="mb-3">Ambil peran, mulai berbagi.</h2>
                    <p class="mb-0">
                        Buat akun sesuai peran Anda. Satu akun cukup untuk mengakses dashboard
                        dan seluruh fitur JalurPangan.
                    </p>
                </div>
                <ul class="auth-side-list">
                    <li><span class="check">✓</span><span>Gratis dan tanpa biaya.</span></li>
                    <li><span class="check">✓</span><span>Data paket tersimpan rapi di PostgreSQL (Neon).</span></li>
                    <li><span class="check">✓</span><span>Alur klaim dan pengiriman lebih adil.</span></li>
                </ul>
                <div class="p-3 rounded-4" style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);">
                    <div style="font-size:.74rem;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.6);">Sudah punya akun?</div>
                    <a href="<?= base_url('auth/login.php') ?>" class="fw-semibold d-inline-block mt-1" style="color:#d8ffe8;">
                        Login di sini →
                    </a>
                </div>
            </aside>

            <div class="auth-main">
                <div class="mb-4">
                    <span class="section-eyebrow">Registrasi</span>
                    <h3 class="section-title mb-2">Buat akun JalurPangan</h3>
                    <p class="text-muted-soft mb-0">Isi data berikut untuk mulai menggunakan aplikasi.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= base_url('auth/register.php') ?>">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= htmlspecialchars($username) ?>" placeholder="Contoh: donatur_budi"
                               minlength="3" maxlength="50" autocomplete="username" required>
                        <div class="form-text">3–50 karakter, tanpa spasi.</div>
                    </div>
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Lengkap / Nama Instansi</label>
                        <input type="text" class="form-control" id="nama" name="nama"
                               value="<?= htmlspecialchars($nama) ?>" placeholder="Contoh: Panti Harapan Sejahtera"
                               autocomplete="organization" required>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">Daftar Sebagai</label>
                        <select class="form-select" id="role" name="role">
                            <option value="donatur" <?= $role === 'donatur' ? 'selected' : '' ?>>Donatur — pengirim surplus makanan</option>
                            <option value="penerima" <?= $role === 'penerima' ? 'selected' : '' ?>>Penerima — panti / komunitas</option>
                            <option value="relawan" <?= $role === 'relawan' ? 'selected' : '' ?>>Relawan — pengantar bantuan</option>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   minlength="6" autocomplete="new-password" required>
                            <div class="form-text">Minimal 6 karakter.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password"
                                   minlength="6" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 mt-4">Buat Akun</button>
                </form>

                <p class="text-center text-muted-soft mt-4 mb-0" style="font-size:.88rem;">
                    Sudah punya akun? <a href="<?= base_url('auth/login.php') ?>" class="fw-semibold">Login di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
