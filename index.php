<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect(dashboardPathForRole((string) ($_SESSION['role'] ?? '')));
}

$flashError = consumeFlash('error');

require_once __DIR__ . '/includes/header.php';
?>
<?php if ($flashError !== null): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flashError) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<section class="hero mb-4">
    <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-7">
            <span class="badge-soft mb-3">🌱 SDG 2 · Tanpa Kelaparan</span>
            <p class="mb-2" style="font-size:.8rem;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.68);">
                JalurPangan · Sistem Distribusi Surplus Makanan
            </p>
            <h1 class="mb-3">Surplus makanan<br>jadi bantuan yang tepat sasaran.</h1>
            <p class="lead mb-4">
                JalurPangan menghubungkan donatur, panti asuhan, dan relawan dalam satu alur digital:
                catat surplus, klaim secara adil, lalu antar melalui rute terpendek.
            </p>
            <div class="hero-cta">
                <a href="<?= base_url('auth/login.php') ?>" class="btn btn-light btn-lg px-4">Masuk ke Aplikasi</a>
                <a href="<?= base_url('auth/register.php') ?>" class="btn btn-outline-light btn-lg px-4">Buat Akun</a>
            </div>
            <div class="d-flex flex-wrap gap-3 mt-4 pt-2" style="font-size:.8rem;color:rgba(255,255,255,.72);">
                <span>✓ PHP Native OOP</span>
                <span>✓ Neon (PostgreSQL)</span>
                <span>✓ Antrean adil</span>
                <span>✓ Rute efisien</span>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="hero-panel">
                <div class="hero-panel-inner">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong style="font-size:.86rem;">Alur JalurPangan</strong>
                        <span class="badge bg-success">Live</span>
                    </div>
                    <div class="flow-item">
                        <span class="flow-icon">🏪</span>
                        <div><strong>Donatur mencatat surplus</strong><span>Data tersimpan rapi dan riwayat aksi dapat dibatalkan.</span></div>
                    </div>
                    <div class="flow-item">
                        <span class="flow-icon">🏠</span>
                        <div><strong>Panti memilih & mengklaim</strong><span>Kategori ditelusuri bertingkat, klaim masuk antrean.</span></div>
                    </div>
                    <div class="flow-item">
                        <span class="flow-icon">🚚</span>
                        <div><strong>Relawan mengantar</strong><span>Antrean diproses berurutan, rute dihitung otomatis.</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Peran Pengguna</div>
            <div class="metric-value">3</div>
            <div class="metric-note">Donatur · Penerima · Relawan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Rute Pengantaran</div>
            <div class="metric-value">Otomatis</div>
            <div class="metric-note">Diurutkan berdasarkan jarak terdekat</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Fokus Dampak</div>
            <div class="metric-value">SDG 2</div>
            <div class="metric-note">Mengurangi food waste, menambah akses pangan</div>
        </div>
    </div>
</div>

<div class="text-center my-5">
    <span class="section-eyebrow">Satu platform, tiga peran</span>
    <h2 class="section-title">Dirancang untuk setiap pihak</h2>
    <p class="text-muted-soft mb-0">Setiap dashboard memiliki tugas dan alur kerja yang berbeda.</p>
</div>

<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="feature-card">
            <div class="feature-icon">🏪</div>
            <h5>Donatur</h5>
            <p>Catat paket surplus, cari dan hapus data, serta batalkan aksi terakhir melalui riwayat aktivitas.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="feature-card">
            <div class="feature-icon">🏠</div>
            <h5>Penerima / Panti</h5>
            <p>Telusuri kategori pangan, lihat total porsi, lalu ajukan klaim paket yang tersedia.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="feature-card">
            <div class="feature-icon">🚚</div>
            <h5>Relawan</h5>
            <p>Proses antrean pengiriman berurutan dan tentukan rute tercepat menuju lokasi penerima.</p>
        </div>
    </div>
</div>

<div class="row g-4 align-items-center mb-5">
    <div class="col-lg-5">
        <span class="section-eyebrow">Cara kerja</span>
        <h2 class="section-title mb-3">Dari surplus ke panti dalam empat langkah</h2>
        <p class="text-muted-soft">Alur sederhana dan transparan, dari pencatatan surplus sampai pengantaran ke panti.</p>
        <a href="<?= base_url('auth/login.php') ?>" class="btn btn-success mt-2">Mulai Sekarang</a>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <div class="step-card">
                    <span class="step-number">1</span>
                    <div><h6>Input paket surplus</h6><p>Donatur mengisi nama paket, kategori, dan jumlah porsi.</p></div>
                </div>
                <div class="step-card">
                    <span class="step-number">2</span>
                    <div><h6>Pilih kategori</h6><p>Penerima memilih kategori pangan dan melihat paket yang tersedia.</p></div>
                </div>
                <div class="step-card">
                    <span class="step-number">3</span>
                    <div><h6>Klaim paket</h6><p>Klaim masuk ke antrean agar diproses sesuai urutan.</p></div>
                </div>
                <div class="step-card pb-0">
                    <span class="step-number">4</span>
                    <div><h6>Antar & selesaikan</h6><p>Relawan memproses antrean terdepan dan memakai rute terpendek.</p></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body p-4 p-lg-5 text-center">
        <span class="section-eyebrow">Mulai berkontribusi</span>
        <h3 class="section-title mb-3">Siap mengurangi food waste bersama?</h3>
        <p class="text-muted-soft mb-4">
            Bergabung sebagai donatur, panti, atau relawan dan bantu salurkan surplus makanan
            ke pihak yang membutuhkan.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="<?= base_url('auth/register.php') ?>" class="btn btn-success px-4">Buat Akun</a>
            <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline-success px-4">Masuk</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
