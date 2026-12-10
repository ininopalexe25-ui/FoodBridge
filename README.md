# JalurPangan: Sistem Distribusi Surplus Makanan Berbasis Web untuk Mendukung SDG 2 Tanpa Kelaparan

Aplikasi web distribusi surplus makanan dari donatur (restoran, warung, toko roti) kepada panti asuhan dan komunitas yang membutuhkan. Proyek ini dibuat untuk tugas akhir mata kuliah **Struktur Data**, Program Studi S1 Pendidikan Teknologi Informasi, Fakultas Teknik, Universitas Negeri Surabaya, dengan fokus **SDG 2: Tanpa Kelaparan (Zero Hunger)**. Folder proyek: `FoodBridge`.

---

## 1. Latar Belakang dan Keterkaitan dengan SDG 2

Setiap hari warung, restoran, dan toko roti menghasilkan makanan berlebih yang masih layak konsumsi. Di sisi lain, banyak panti asuhan dan komunitas kurang mampu kesulitan mendapatkan makanan bergizi. Tanpa sistem pencatatan yang rapi, surplus makanan sering terbuang, sedangkan bantuan tidak tersalurkan tepat waktu.

JalurPangan menjawab masalah tersebut dengan:

- Mencatat paket surplus makanan dari donatur.
- Menampilkan stok berdasarkan hierarki kategori pangan.
- Mengelola antrean klaim panti secara adil (FIFO).
- Membantu relawan menentukan rute pengiriman terpendek.
- Menyediakan riwayat aksi yang dapat dibatalkan (Undo).

Pihak yang terdampak dan memperoleh manfaat:

| Pihak | Manfaat |
|---|---|
| Donatur | Surplus makanan tercatat rapi dan tidak terbuang percuma. |
| Panti / komunitas | Mendapat akses makanan secara lebih adil dan transparan. |
| Relawan | Mendapat antrean pengiriman dan estimasi rute yang jelas. |
| Masyarakat | Mengurangi food waste dan mendukung SDG 2. |

---

## 2. Fitur Utama

### Donatur
- Login dengan role `donatur`.
- Menambah paket surplus.
- Melihat stok aktif dalam bentuk tabel.
- Mencari dan menghapus paket.
- **Membatalkan aksi terakhir** (tambah maupun hapus).
- Halaman **Daftar Paket** untuk pencarian/penghapusan dan **Riwayat Aktivitas** untuk membatalkan aksi.

### Penerima (Panti)
- Login dengan role `penerima`.
- Memfilter paket berdasarkan kategori (termasuk seluruh subkategori).
- Melihat total porsi per kategori secara otomatis.
- Klaim paket dan memantau status klaim yang menunggu diproses.

### Relawan
- Login dengan role `relawan`.
- Melihat antrean pengiriman dari seluruh klaim panti.
- Memproses antrean terdepan sesuai urutan klaim.
- Mencari rute pengantaran tercepat beserta total jarak dan estimasi waktu.

### Catatan tampilan
Seluruh struktur data dipakai di balik layar. Halaman aplikasi tidak menampilkan
panel, monitor, pointer trace, trace BFS, atau tabel adjacency; yang tampil hanya
fitur yang memanfaatkan struktur tersebut.

---

## 3. Tech Stack

- **Backend:** PHP Native OOP (tanpa framework).
- **Database:** Neon (PostgreSQL) melalui PHP PDO (`pdo_pgsql`) — lihat `config/database.php` (`PostgresClient`: `select`/`selectOne`/`insert`/`upsert`/`update`/`delete`). Kredensial dibaca dari environment variable (`DATABASE_URL` atau `POSTGRES_URL`) atau file `.env` lokal. Login memakai tabel `users` sendiri + `password_hash()`, dan di Vercel sesi PHP disimpan ke tabel `public.sessions` agar bertahan antar invocation serverless.
- **Deployment:** Vercel dengan runtime komunitas `vercel-php@0.9.0` (`vercel.json` + `api/index.php` + `package.json`).
- **Frontend:** HTML5, CSS ringan, Bootstrap 5.3 melalui CDN.
- **Kompatibilitas:** PHP 8.0–8.5 (lokal via XAMPP/Laragon/`php -S`, produksi via Vercel).

---

## 4. Struktur Folder

```text
FoodBridge/
├── database.sql
├── debug.php
├── index.php
├── README.md
├── TEMPLATE_ARTIKEL_SINTA.md
├── assets/
│   └── css/
│       └── style.css
├── config/
│   └── database.php
├── includes/
│   ├── functions.php
│   ├── header.php
│   └── footer.php
├── structures/
│   ├── LinkedList.php
│   ├── Stack.php
│   ├── Queue.php
│   ├── Tree.php
│   └── Graph.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
└── pages/
    ├── dashboard_donatur.php
    ├── linked_list.php
    ├── stack.php
    ├── dashboard_panti.php
    ├── dashboard_relawan.php
    └── uji_performa.php
```

---

## 5. Cara Menjalankan (Neon + Vercel / Lokal)

Database berada di **Neon** (PostgreSQL). Aplikasi dapat dijalankan di lokal (PHP/XAMPP) maupun dideploy ke **Vercel**.

1. **Buat database & tabel di Neon (sekali saja, atau untuk mereset data demo).**
   - Buat proyek baru di [Neon Console](https://console.neon.tech).
   - Buka **SQL Editor** → tempel seluruh isi **`database.sql`** (tabel `users`, `lokasi`, `kategori`, `paket`, `klaim`, `sessions`, dan data dummy) → **Run**.
   - Klik **Connect** → salin connection string PostgreSQL (**Pooled connection**, format `postgresql://...`) untuk `DATABASE_URL`.

2. **Jalankan di Lokal (opsional):**
   - Pastikan ekstensi `pdo_pgsql` aktif di `php.ini`.
   - Salin `.env.example` menjadi `.env`, lalu isi `DATABASE_URL`. Jangan commit `.env`.
   - Jalankan web server PHP lokal (XAMPP/Laragon Apache, atau `php -S localhost:8000` dari folder proyek).

3. **Deploy ke Vercel (via GitHub):**
   - Push repositori ke GitHub.
   - Import repositori di [Vercel](https://vercel.com/new) (Framework Preset: **Other**, Root Directory: `./`).
   - Tambahkan Environment Variable di Vercel:
     - `DATABASE_URL` = connection string Neon (pooled)
   - Klik **Deploy**, lalu cek `/debug.php` pada domain Vercel Anda untuk memverifikasi koneksi Neon dan kelengkapan tabel.

## 6. Akun Demo

Semua akun memakai password **`123456`**.

| Username | Password | Role | Nama |
|---|---|---|---|
| `donatur` | `123456` | donatur | Pak Budi (Warung Roti Makmur) |
| `penerima` | `123456` | penerima | Panti Harapan Sejahtera |
| `relawan` | `123456` | relawan | Tim Relawan Pengiriman Surabaya |

Tombol isi cepat akun demo tersedia di halaman login; tombol tersebut hanya mengisi username dan password, lalu tekan **Login** untuk masuk.

---

## 7. Alur Penggunaan

1. Login sebagai **donatur**, tambahkan paket surplus. Paket muncul di dashboard dan halaman **Daftar Paket**.
2. Login sebagai **penerima**, pilih kategori, lalu klik **Klaim** pada paket. Klaim masuk antrean dan statusnya terlihat di **Status Klaim Saya**.
3. Login sebagai **relawan**, lihat antrean, lalu klik **Proses Antrean Terdepan**. Paket diproses dan statusnya berubah menjadi habis.
4. Gunakan **Pencarian Rute Pengantaran** untuk melihat urutan jalur, total jarak, dan estimasi waktu.

---

## 8. Implementasi Struktur Data

Seluruh struktur data diimplementasikan manual dan dipakai oleh fitur aplikasi.
Tidak ada panel/monitor struktur data yang ditampilkan pada halaman.

| Struktur Data | File | Operasi Wajib | Digunakan Pada |
|---|---|---|---|
| Linked List | `structures/LinkedList.php` | `insertAkhir()`, `insertAwal()`, `hapusById()`, `cariPaket()`, `tampilkanSemua()` | Daftar paket aktif, pencarian, dan penghapusan |
| Stack (LIFO) | `structures/Stack.php` | `push()`, `pop()`, `peek()`, `isEmpty()`, `getAllFromTop()` | Riwayat aktivitas dan pembatalan aksi donatur |
| Queue (FIFO) | `structures/Queue.php` | `enqueue()`, `dequeue()`, `peek()`, `isEmpty()`, `getAll()` | Antrean klaim panti dan pengiriman relawan |
| Tree | `structures/Tree.php` | `buildFromArray()`, `addChild()`, `getNodeById()`, `getAllNodes()` | Hierarki kategori pangan dari kolom `parent_id` |
| Rekursif | `structures/Tree.php` | `hitungTotalPorsiRekursif()`, `cariNodeRekursif()`, `getDescendantIdsRekursif()` | Total porsi per kategori dan filter seluruh subkategori |
| Graph | `structures/Graph.php` | `tambahVertex()`, `tambahEdge()`, `dijkstraShortestPath()`, `bfsTraversal()` | Rute pengantaran tercepat donatur -> posko -> panti |

### Catatan rekursif Tree

Total porsi dihitung dari bawah ke atas:

```text
total(node) = porsi(node) + total(seluruh anak)
```

Contoh: total porsi "Semua Surplus Pangan" merupakan akumulasi dari "Makanan Siap Saji" dan "Pangan Kering", termasuk seluruh subkategorinya.

### Kompleksitas

| Struktur | Operasi | Big-O |
|---|---|---|
| Linked List | insert akhir, hapus by id, cari | O(n) |
| Stack | push, pop, peek | O(1) |
| Queue | enqueue, dequeue, peek | O(1) |
| Tree | build + hitung total rekursif | O(n) |
| Graph | Dijkstra (implementasi sederhana) | O(V^2) |
| Graph | BFS | O(V + E) |

---

## 9. Keamanan

- Password disimpan dengan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Seluruh query PostgreSQL memakai PDO parameterized prepared statements dan validasi identifier ketat di `PostgresClient` (`config/database.php`); tidak ada interpolasi input pengguna ke SQL. Kredensial `DATABASE_URL` hanya dipakai di server-side PHP, tidak pernah dikirim ke browser.
- Setiap dashboard memanggil `requireRole()` untuk mencegah akses lintas role melalui URL.
- Input ditampilkan dengan `htmlspecialchars()` untuk mengurangi risiko XSS.
- Klaim ganda untuk paket yang sama dicegah.

Catatan: `config/database.php` menampilkan pesan error untuk memudahkan pengembangan. Matikan `display_errors` saat aplikasi dipublikasikan.

---

## 10. Alur Data dan Sinkronisasi

Setiap request memuat data dari PostgreSQL (Neon) ke objek struktur data, melakukan operasi di memori, lalu menyinkronkan hasilnya kembali ke PostgreSQL via PDO (`loadKategoriNamaMap()`, `loadPaketMap()`, agregasi porsi di `loadTreeFromDb()`).

Contoh alur tambah paket donatur:

```text
Form submit
  -> INSERT INTO paket (PostgreSQL via PDO)
  -> LinkedList::insertAkhir()
  -> Stack::push() sebagai riwayat Undo
  -> redirect dan muat ulang data
```

Contoh alur klaim panti:

```text
Klik Klaim
  -> Queue::enqueue()
  -> INSERT INTO klaim (PostgreSQL via PDO)
  -> redirect dan muat ulang antrean
```

Contoh alur relawan:

```text
Klik Dequeue
  -> Queue::dequeue() (hanya elemen FRONT)
  -> UPDATE klaim SET status = 'selesai'
  -> UPDATE paket SET status = 'habis'
```

---

## 11. Halaman Benchmark (khusus pengembangan)

Halaman ini tidak ditautkan pada navigasi aplikasi dan tidak ditampilkan kepada pengguna.
Akses langsung untuk keperluan pengembangan/pengujian:

```text
http://localhost/FoodBridge/pages/uji_performa.php
```

Halaman ini menguji:

- Linked List: insert, cari, hapus, pointer trace.
- Stack: push dan pop.
- Queue: enqueue dan dequeue.
- Tree: build dan hitung total rekursif.
- Graph: Dijkstra dan BFS.

Setiap pengujian dijalankan untuk N = 10, 100, dan 500, lalu menampilkan waktu (ms), memori (KB), dan kompleksitas Big-O.

---

## 12. Troubleshooting

| Gejala | Penyebab Umum | Solusi |
|---|---|---|
| `404 Not Found` | Folder proyek tidak berada di `htdocs` yang dipakai Apache | Pastikan proyek ada di `C:\xampp\htdocs\FoodBridge` (sesuai XAMPP yang berjalan), lalu buka `http://localhost/FoodBridge/` |
| `relation "users" does not exist` | Tabel belum dibuat di Neon | Jalankan `database.sql` di Neon SQL Editor → Run |
| `Gagal terhubung ke PostgreSQL (Neon)` | `DATABASE_URL` kosong/salah atau `pdo_pgsql` mati | Cek `DATABASE_URL` di `.env` / Vercel Env Vars; pastikan `sslmode=require` dan ekstensi `pdo_pgsql` aktif |
| `Parse error` | PHP terlalu lama atau file rusak | Gunakan PHP 7.2+ (disarankan 8.x), jalankan `php -l namafile.php` |
| Data demo hilang/reset | `database.sql` dijalankan ulang | File ini me-drop tabel dan mengisi ulang data dummy — memang untuk reset |
| Halaman blank | Error tidak ditampilkan | Buka `debug.php` atau cek `C:\xampp\apache\logs\error.log` |
| Port 80 dipakai aplikasi lain | Konflik web server | Hentikan service lain atau ubah port Apache / pakai `php -S` |

---

## 13. Sumber dan CDN

- Bootstrap 5.3 CSS: `https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css`
- Bootstrap 5.3 JS Bundle: `https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js`
- Dokumentasi Neon PostgreSQL: `https://neon.tech/docs`
- Dokumentasi PostgreSQL: `https://www.postgresql.org/docs/`
- Dokumentasi Bootstrap: `https://getbootstrap.com/docs/5.3/`
- United Nations, Sustainable Development Goal 2: `https://sdgs.un.org/goals/goal2`

---

## 14. Lisensi dan Kredit

Proyek ini dibuat untuk keperluan akademik. Silakan gunakan dan kembangkan dengan mencantumkan sumber.
