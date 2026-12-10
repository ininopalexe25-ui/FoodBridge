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
<div class="row justify-content-center py-4 py-lg-5">
    <div class="col-xl-10">
        <div class="auth-shell">
            <aside class="auth-side">
                <div>
                    <span class="badge-soft mb-3">🍛 JalurPangan</span>
                    <h2 class="mb-3">Satu akun, satu peran, satu tujuan.</h2>
                    <p class="mb-0">
                        Masuk sesuai peran Anda untuk mencatat surplus, mengklaim paket,
                        atau mengantar bantuan ke panti asuhan.
                    </p>
                </div>
                <ul class="auth-side-list">
                    <li><span class="check">✓</span><span>Donatur mencatat surplus makanan.</span></li>
                    <li><span class="check">✓</span><span>Penerima mengklaim paket secara adil.</span></li>
                    <li><span class="check">✓</span><span>Relawan memproses antrean pengiriman.</span></li>
                </ul>
                <div class="p-3 rounded-4" style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);">
                    <div style="font-size:.74rem;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.6);">Akun demo</div>
                    <div class="mt-1" style="font-size:.86rem;">
                        <code style="color:#d8ffe8;">donatur</code> ·
                        <code style="color:#d8ffe8;">penerima</code> ·
                        <code style="color:#d8ffe8;">relawan</code><br>
                        <span style="color:rgba(255,255,255,.72);">Password semua akun: <strong>123456</strong></span>
                    </div>
                </div>
            </aside>

            <div class="auth-main">
                <div class="mb-4">
                    <span class="section-eyebrow">Selamat datang kembali</span>
                    <h3 class="section-title mb-2">Login ke JalurPangan</h3>
                    <p class="text-muted-soft mb-0">Gunakan username dan password akun Anda.</p>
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
                    <button type="submit" class="btn btn-success w-100 py-2">Login</button>
                </form>

                <div class="d-flex align-items-center gap-3 my-4">
                    <hr class="flex-grow-1 my-0">
                    <span class="text-muted-soft" style="font-size:.75rem;white-space:nowrap;">isi cepat akun demo</span>
                    <hr class="flex-grow-1 my-0">
                </div>

                <div class="demo-login-grid">
                    <button type="button" class="btn btn-outline-success w-100 demo-fill" data-username="donatur">🏪 Donatur</button>
                    <button type="button" class="btn btn-outline-success w-100 demo-fill" data-username="penerima">🏠 Penerima</button>
                    <button type="button" class="btn btn-outline-success w-100 demo-fill" data-username="relawan">🚚 Relawan</button>
                </div>
                <p class="text-center text-muted-soft mt-2 mb-0" style="font-size:.78rem;">
                    Klik tombol untuk mengisi username dan password demo, lalu tekan <strong>Login</strong>.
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

                <p class="text-center text-muted-soft mt-4 mb-0" style="font-size:.88rem;">
                    Belum punya akun? <a href="<?= base_url('auth/register.php') ?>" class="fw-semibold">Register di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
