<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(dashboardPathForRole((string) ($_SESSION['role'] ?? '')));
}

$username = '';
$error = '';
$flashSuccess = consumeFlash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    try {
        $user = getUserByUsername($username);
    } catch (DatabaseException $e) {
        $error = 'Koneksi/database belum siap: ' . $e->getMessage()
            . ' — pastikan DATABASE_URL Neon benar dan database.sql sudah dijalankan di Neon SQL Editor, lalu coba lagi.';
        $user = null;
    }

    if ($user !== null && password_verify($password, (string) $user['password'])) {
        // Cegah session fixation dan langsung arahkan ke dashboard sesuai role.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = (string) $user['role'];
        $_SESSION['nama'] = (string) $user['nama'];
        redirect(dashboardPathForRole((string) $user['role']));
    }

    if ($error === '') {
        $error = 'Login gagal! Username atau password salah.';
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
                        <span>JalurPangan</span>
                    </div>
                    <h2>Masuk sesuai peran Anda</h2>
                    <p>
                        Akses ruang kerja donatur, panti penerima, atau relawan pengantar dalam satu alur distribusi surplus makanan.
                    </p>
                </div>

                <ul class="auth-side-list">
                    <li>
                        <span class="check" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.2 6.3l2.4 2.4 5.2-5.2"/></svg>
                        </span>
                        <span>Donatur mencatat surplus dan membatalkan aksi terakhir.</span>
                    </li>
                    <li>
                        <span class="check" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.2 6.3l2.4 2.4 5.2-5.2"/></svg>
                        </span>
                        <span>Penerima memfilter kategori dan mengajukan klaim paket.</span>
                    </li>
                    <li>
                        <span class="check" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.2 6.3l2.4 2.4 5.2-5.2"/></svg>
                        </span>
                        <span>Relawan memproses antrean dan mengecek rute terpendek.</span>
                    </li>
                </ul>

                <div class="auth-demo-box">
                    <div class="auth-demo-label">Akun demo siap pakai</div>
                    <div>
                        <code>donatur</code> · <code>penerima</code> · <code>relawan</code>
                        <div class="mt-1" style="font-size:13px;color:var(--p-inv-muted);">
                            Password semua akun: <code style="color:#ffffff;">123456</code>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="auth-main">
                <div class="mb-4">
                    <span class="section-eyebrow">Autentikasi</span>
                    <h1 class="section-title mb-2" style="font-size:clamp(26px, 2.5vw, 32px);">Masuk ke JalurPangan</h1>
                    <p class="text-muted-soft mb-0">Masukkan username dan password akun Anda.</p>
                </div>

                <?php if ($flashSuccess !== null): ?>
                    <div class="alert alert-success" role="alert"><?= htmlspecialchars($flashSuccess) ?></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= base_url('auth/login.php') ?>">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= htmlspecialchars($username) ?>"
                               placeholder="Masukkan username" autocomplete="username"
                               maxlength="50" spellcheck="false" autofocus required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Masukkan password" autocomplete="current-password"
                               maxlength="255" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Login</button>
                </form>

                <div class="d-flex align-items-center gap-3 my-4">
                    <hr class="flex-grow-1 my-0">
                    <span class="t-label" style="white-space:nowrap;">Isi cepat akun demo</span>
                    <hr class="flex-grow-1 my-0">
                </div>

                <div class="demo-login-grid">
                    <button type="button" class="btn btn-outline-secondary w-100 demo-fill" data-username="donatur">Donatur</button>
                    <button type="button" class="btn btn-outline-secondary w-100 demo-fill" data-username="penerima">Penerima</button>
                    <button type="button" class="btn btn-outline-secondary w-100 demo-fill" data-username="relawan">Relawan</button>
                </div>
                <p class="text-center text-muted-soft mt-2 mb-0" style="font-size:13px;">
                    Pilih peran di atas untuk mengisi form otomatis, lalu tekan <strong>Login</strong>.
                </p>

                <script>
                document.querySelectorAll('.demo-fill').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var username = document.getElementById('username');
                        var password = document.getElementById('password');

                        if (username) {
                            username.value = button.getAttribute('data-username') || '';
                            username.focus();
                        }
                        if (password) {
                            password.value = '123456';
                        }
                    });
                });
                </script>

                <p class="text-center text-muted-soft mt-4 mb-0" style="font-size:14.5px;">
                    Belum punya akun? <a href="<?= base_url('auth/register.php') ?>" class="jp-link">Daftar di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
