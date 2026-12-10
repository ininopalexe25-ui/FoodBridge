<?php if (!isset($isLanding) || !$isLanding): ?>
</div>
<?php endif; ?>
</main>

<footer class="site-footer">
    <div class="jp-wrap">
        <div class="footer-top">
            <div>
                <a class="footer-brand" href="<?= base_url('index.php') ?>">
                    <span class="brand-mark-svg" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <rect x="2" y="2.5" width="20" height="5.5" rx="2.75"/>
                            <rect x="2" y="9.25" width="14" height="5.5" rx="2.75"/>
                            <rect x="2" y="16" width="8" height="5.5" rx="2.75"/>
                        </svg>
                    </span>
                    <span>JalurPangan</span>
                </a>
                <p class="footer-desc">
                    Sistem pencatatan surplus makanan, antrean klaim panti, dan penentuan rute pengantaran relawan untuk mendukung SDG 2 Tanpa Kelaparan.
                </p>
            </div>
            <div class="footer-cols">
                <div class="footer-col">
                    <h3>Akses</h3>
                    <ul>
                        <li><a href="<?= base_url('index.php') ?>">Beranda</a></li>
                        <li><a href="<?= base_url('auth/login.php') ?>">Masuk</a></li>
                        <li><a href="<?= base_url('auth/register.php') ?>">Buat Akun</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Peran</h3>
                    <ul>
                        <li><a href="<?= base_url('auth/login.php') ?>">Donatur Surplus</a></li>
                        <li><a href="<?= base_url('auth/login.php') ?>">Penerima / Panti</a></li>
                        <li><a href="<?= base_url('auth/login.php') ?>">Relawan Pengantar</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Akademik</h3>
                    <ul>
                        <li>Struktur Data · S1 PTI</li>
                        <li>Universitas Negeri Surabaya</li>
                        <li>SDG 2 · Zero Hunger</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> JalurPangan (FoodBridge)</span>
            <span>PHP Native OOP · PostgreSQL (Neon) · Vercel</span>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/winter.js') ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/winter.js') ?>" defer></script>
</body>
</html>
