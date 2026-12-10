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
<div class="row justify-content-center py-3 py-lg-4">
    <div class="col-xl-10">
        <div class="auth-shell">
            <aside class="auth-side">
                <div>
                    <div class="auth-side-badge">
                        <span class="brand-mark-svg" style="width:16px;height:16px;color:#79c996;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor" style="width:16px;height:16px;">
                                <rect x="2" y="2.5" width="20" height="5.5" rx="2.75"/>
                                <rect x="2" y="9.25" width="14" height="5.5" rx="2.75"/>
                                <rect x="2" y="16" width="8" height="5.5" rx="2.75"/>
                            </svg>
                        </span>
                        <span>Pendaftaran Akun</span>
                    </div>
                    <h2>Pilih peran dan mulai berbagi</h2>
                    <p>
                        Satu akun membuka ruang kerja khusus sesuai peran Anda di JalurPangan: donatur, penerima, atau relawan.
                    </p>
                </div>

                <ul class="auth-side-list">
                    <li>
                        <span class="check" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.2 6.3l2.4 2.4 5.2-5.2"/></svg>
                        </span>
                        <span>Tanpa biaya untuk donatur, panti, dan relawan.</span>
                    </li>
                    <li>
                        <span class="check" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.2 6.3l2.4 2.4 5.2-5.2"/></svg>
                        </span>
                        <span>Data paket tersimpan di PostgreSQL (Neon).</span>
                    </li>
                    <li>
                        <span class="check" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.2 6.3l2.4 2.4 5.2-5.2"/></svg>
                        </span>
                        <span>Klaim diproses sesuai urutan antrean.</span>
                    </li>
                </ul>

                <div class="auth-demo-box">
                    <div class="auth-demo-label">Sudah memiliki akun?</div>
                    <a href="<?= base_url('auth/login.php') ?>" style="color:#8ee0aa;font-weight:500;text-decoration:none;">
                        Masuk ke halaman login →
                    </a>
                </div>
            </aside>

            <div class="auth-main">
                <div class="mb-4">
                    <span class="section-eyebrow">Registrasi</span>
                    <h1 class="section-title mb-2" style="font-size:clamp(26px, 2.5vw, 32px);">Buat akun JalurPangan</h1>
                    <p class="text-muted-soft mb-0">Lengkapi data berikut untuk mendaftarkan akun baru.</p>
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
                    <button type="submit" class="btn btn-success w-100 mt-4">Buat Akun</button>
                </form>

                <p class="text-center text-muted-soft mt-4 mb-0" style="font-size:14.5px;">
                    Sudah punya akun? <a href="<?= base_url('auth/login.php') ?>" class="jp-link">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
