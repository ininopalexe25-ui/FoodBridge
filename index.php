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
    <div class="jp-wrap pt-4">
        <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
            <?= htmlspecialchars($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
<?php endif; ?>

<section class="landing-hero" data-enter aria-labelledby="hero-heading">
    <div class="jp-wrap">
        <div class="hero-centred-head">
            <div class="hero-pill">
                <span class="hero-pill-dot" aria-hidden="true"></span>
                <span>SDG 2 · Tanpa Kelaparan</span>
                <span class="hero-pill-muted">Surabaya · 3 peran terpadu</span>
            </div>

            <h1 id="hero-heading">
                <span class="hero-inline-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <rect x="2" y="2.5" width="20" height="5.5" rx="2.75"/>
                        <rect x="2" y="9.25" width="14" height="5.5" rx="2.75"/>
                        <rect x="2" y="16" width="8" height="5.5" rx="2.75"/>
                    </svg>
                </span>Distribusi surplus pangan untuk panti
            </h1>

            <p class="hero-lead">
                JalurPangan mencatat paket surplus dari warung dan toko roti, menyusun antrean klaim panti secara berurutan, lalu menghitung rute pengantaran terpendek bagi relawan.
            </p>

            <div class="hero-actions">
                <a href="<?= base_url('auth/login.php') ?>" class="btn btn-success btn-lg">
                    Masuk ke Aplikasi
                    <svg class="m-arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                    </svg>
                </a>
                <a href="<?= base_url('auth/register.php') ?>" class="btn btn-outline-secondary btn-lg">Buat Akun</a>
            </div>

            <div class="hero-facts">
                <span>Antrean klaim urut waktu</span>
                <span>Kategori pangan bertingkat</span>
                <span>Rute jarak terpendek</span>
            </div>
        </div>

        <div class="hero-stage" role="img" aria-label="Pratinjau antrean pengiriman dan rute terpendek di JalurPangan">
            <div class="app-window" aria-hidden="true">
                <div class="app-window-bar">
                    <span class="app-window-dots"><i></i><i></i><i></i></span>
                    <span class="app-window-title">JalurPangan · Antrean &amp; Rute Pengiriman</span>
                    <span class="app-window-meta">3 lokasi · Surabaya</span>
                </div>
                <div class="app-window-body">
                    <div class="app-queue-col">
                        <div class="app-col-head">
                            <span>Stok surplus aktif</span>
                            <span class="mono">77 porsi</span>
                        </div>
                        <div class="app-queue-row is-front">
                            <div>
                                <strong>Nasi Kotak Ayam Pedas</strong>
                                <small>Makanan Siap Saji · Klaim #1</small>
                            </div>
                            <span class="mono">25 porsi</span>
                        </div>
                        <div class="app-queue-row">
                            <div>
                                <strong>Roti Suket</strong>
                                <small>Pangan Kering · Roti</small>
                            </div>
                            <span class="mono">12 porsi</span>
                        </div>
                        <div class="app-queue-row">
                            <div>
                                <strong>Sembako Rumah Sakit</strong>
                                <small>Pangan Kering · Sembako</small>
                            </div>
                            <span class="mono">40 porsi</span>
                        </div>
                    </div>

                    <div class="app-dispatch-col">
                        <div class="app-dispatch-head">
                            <strong>Rute pengantaran terdepan</strong>
                            <span>Panti Harapan Sejahtera</span>
                        </div>

                        <div class="app-route-track">
                            <span class="app-route-node">Toko Roti Makmur</span>
                            <span class="app-route-sep">→</span>
                            <span class="app-route-node">Posko Pengiriman 1</span>
                            <span class="app-route-sep">→</span>
                            <span class="app-route-node">Panti Harapan Sejahtera</span>
                        </div>

                        <div class="app-dispatch-stats">
                            <div class="app-stat-box">
                                <small>Total jarak</small>
                                <strong>8,80 km</strong>
                            </div>
                            <div class="app-stat-box">
                                <small>Estimasi tiba</small>
                                <strong>± 18 menit</strong>
                            </div>
                            <div class="app-stat-box">
                                <small>Status klaim</small>
                                <strong>Antrean #1</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-section landing-section--surface" id="peran" aria-labelledby="peran-heading">
    <div class="jp-wrap">
        <div class="landing-head">
            <span class="section-eyebrow">Tiga peran terpisah</span>
            <h2 id="peran-heading">Setiap pihak membuka ruang kerja sendiri. <span class="muted">Satu data surplus bergerak dari awal sampai selesai.</span></h2>
        </div>

        <div class="role-grid">
            <a href="<?= base_url('auth/login.php') ?>" class="role-card">
                <div class="role-card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l1.5-5h15L21 9"/>
                        <path d="M4 9v10a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V9"/>
                        <path d="M9 20v-6h6v6"/>
                    </svg>
                </div>
                <h3>Donatur surplus</h3>
                <p>Mencatat nama paket, kategori, dan jumlah porsi, mencari stok, menghapus data, serta membatalkan aksi terakhir kapan saja.</p>
                <div class="role-card-meta">
                    <span>Daftar paket &amp; Undo</span>
                    <span>Masuk →</span>
                </div>
            </a>

            <a href="<?= base_url('auth/login.php') ?>" class="role-card">
                <div class="role-card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5L12 3l9 7.5"/>
                        <path d="M5 9.5V20h14V9.5"/>
                        <path d="M9.5 20v-5.5h5V20"/>
                    </svg>
                </div>
                <h3>Penerima dan panti</h3>
                <p>Menelusuri paket menurut kategori dan seluruh subkategorinya, melihat akumulasi porsi, lalu mengajukan klaim ke antrean.</p>
                <div class="role-card-meta">
                    <span>Filter kategori &amp; klaim</span>
                    <span>Masuk →</span>
                </div>
            </a>

            <a href="<?= base_url('auth/login.php') ?>" class="role-card">
                <div class="role-card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h11v11H3z"/>
                        <path d="M14 9h4l3 3v5h-7V9z"/>
                        <circle cx="7.5" cy="17.5" r="2"/>
                        <circle cx="17.5" cy="17.5" r="2"/>
                    </svg>
                </div>
                <h3>Relawan pengantar</h3>
                <p>Memproses klaim paling awal secara berurutan dan mengecek rute terpendek beserta total jarak serta estimasi waktu tempuh.</p>
                <div class="role-card-meta">
                    <span>Antrean &amp; rute terpendek</span>
                    <span>Masuk →</span>
                </div>
            </a>
        </div>
    </div>
</section>

<section class="landing-section landing-section--main" id="alur" aria-labelledby="alur-heading">
    <div class="jp-wrap">
        <div class="workflow-split">
            <div>
                <span class="section-eyebrow">Cara kerja</span>
                <div class="landing-head mb-4">
                    <h2 id="alur-heading">Empat langkah dari pencatatan hingga pengantaran</h2>
                    <p>Setiap perubahan stok, klaim, dan pengiriman tercatat langsung di database sehingga tidak ada paket yang diklaim ganda.</p>
                </div>
                <a href="<?= base_url('auth/login.php') ?>" class="btn btn-success">
                    Coba Akun Demo
                    <svg class="m-arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                    </svg>
                </a>
            </div>

            <ol class="jp-rows">
                <li>
                    <span class="jp-row-num">01</span>
                    <div>
                        <h3>Donatur mencatat paket surplus</h3>
                        <p>Isi nama makanan, pilih kategori pangan, dan masukkan jumlah porsi. Jika ada salah input atau hapus, aksi terakhir bisa dibatalkan.</p>
                    </div>
                </li>
                <li>
                    <span class="jp-row-num">02</span>
                    <div>
                        <h3>Panti memfilter kategori pangan</h3>
                        <p>Memilih kategori induk otomatis menampilkan seluruh subkategori di bawahnya beserta total porsi yang masih aktif.</p>
                    </div>
                </li>
                <li>
                    <span class="jp-row-num">03</span>
                    <div>
                        <h3>Klaim masuk ke antrean berurutan</h3>
                        <p>Setiap klaim baru ditambahkan ke belakang antrean dan panti dapat memantau status klaim yang sedang menunggu.</p>
                    </div>
                </li>
                <li>
                    <span class="jp-row-num">04</span>
                    <div>
                        <h3>Relawan memproses dan mengantar</h3>
                        <p>Relawan menyelesaikan klaim paling depan, status paket berubah menjadi habis, dan rute jarak terpendek ditampilkan otomatis.</p>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>

<section class="closing-band" aria-labelledby="closing-heading">
    <div class="jp-wrap">
        <div class="closing-band-inner">
            <div>
                <h2 id="closing-heading">Salurkan surplus makanan hari ini</h2>
                <p>Buat akun baru sesuai peran Anda atau masuk dengan akun demo yang tersedia di halaman login.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('auth/register.php') ?>" class="btn btn-success btn-lg">Buat Akun</a>
                <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline-secondary btn-lg">Masuk ke Aplikasi</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
