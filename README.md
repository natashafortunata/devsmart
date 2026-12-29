# SMART

**System for Management, Approval, Records & Tracking** — aplikasi web untuk pengajuan deviasi transaksi gadai (Deviasi LTV, Limit Transaksi, Rate, Biaya Administrasi, dan One Obligor), dibangun dari *Dokumentasi Analisis Sistem SMART*.

## Teknologi

- **Backend**: Laravel 13 (PHP 8.4) dan PostgreSQL. Seluruh aturan bisnis, validasi, hak akses, rute approval, PDF, dan log audit tetap di Laravel.
- **Frontend**: React 19 lewat [Inertia.js](https://inertiajs.com) (`inertiajs/inertia-laravel` + `@inertiajs/react`), Tailwind CSS v4, dibundel Vite. Controller mengirim data halaman sebagai props (`Inertia::render('Folder/Halaman', [...])`), dan React merender halamannya tanpa API terpisah.
- Struktur frontend: `resources/js/Pages` (satu file per halaman, mis. `Submissions/Show.jsx`), `resources/js/Layouts/AppLayout.jsx` (sidebar, jam, notifikasi, batas waktu idle), `resources/js/Components` (dialog, tanda tangan, SBG, komponen master), dan `resources/js/lib` (format Rupiah/persen, kirim formulir, cek kata sandi). Data bersama (pengguna, menu, notifikasi, pengaturan idle) diisi `app/Http/Middleware/HandleInertiaRequests.php`.
- Bahasa pesan: aplikasi memakai `APP_LOCALE=id`. Pesan validasi bawaan Laravel (mis. "Kata sandi minimal 8 karakter.", "Nama wajib diisi.") berbahasa Indonesia dari `lang/id/validation.php`, beserta `auth.php`, `passwords.php`, dan `pagination.php`; nama isian (`:attribute`) diambil dari nama atribut di setiap controller.
- Blade hanya tersisa untuk kerangka halaman (`resources/views/app.blade.php`) dan PDF pengajuan (`resources/views/pdf/submission.blade.php`).

## Fitur

- **Pengajuan**: draf oleh Teller/Kepala Cabang, evaluasi deviasi langsung dari master, lampiran wajib (foto barang jaminan, KTP, formulir gadai, dan **Validasi Taksasi**), alasan bertingkat. Isian wajib ditandai ***** (termasuk Alasan pengajuan, minimal satu butir); draf tidak dapat disimpan sebelum semuanya terisi, baik dicegah di browser maupun ditolak server.
- **Lampiran**: setiap berkas (PDF/JPG/PNG/WEBP) maks. 10 MB, beberapa berkas dapat diunggah sekaligus (dicek di browser; total satu kali unggah mengikuti `post_max_size` PHP, dengan pesan bila terlampaui). Foto barang jaminan boleh lebih dari satu dan seluruhnya dicetak dalam **satu lembar lampiran** PDF (grid 2–3 kolom); lampiran gambar lain satu per lembar. Di server produksi, set `upload_max_filesize` minimal `10M` dan `post_max_size` cukup besar (mis. `40M`).
- **Approval berjenjang**: Area Manager → Direksi PT (jika sampai level Direktur Utama; semua Direksi perusahaan menandatangani) → GM Sales & Distribution → Direktur Utama (+ Direktur Keuangan bersamaan pada level tertinggi). Setujui memakai tanda tangan tersimpan di profil + kata sandi; Revisi dan Tolak tanpa kata sandi. Akun dikunci setelah 3 kali salah kata sandi. Di halaman detail pengajuan, tombol **Kembalikan**, **Tolak**, dan **Setujui** berada di bagian bawah, setelah isi pengajuan (rute approval, detail, ringkasan), agar approver membaca isinya terlebih dahulu; di atas hanya ada catatan bahwa pengajuan menunggu keputusannya.
- **Tanda tangan tersimpan**: setiap pengguna menyimpan satu gambar tanda tangan (JPG/PNG) di **Pengaturan → Tanda Tangan**. Tanda tangan wajib diunggah sendiri oleh pengguna; Admin tidak dapat mengunggahnya di Master Pengguna, hanya melihat statusnya (daftar pengguna menandai yang belum punya: *Belum ada TTD*). Approver selalu menandatangani dengan tanda tangan tersimpan; tanpa tanda tangan tersimpan, tombol Setujui tidak dapat dipakai. Pengaju (Kepala Cabang atau penerima delegasinya) memilih tanda tangan tersimpan atau **menggambar** langsung saat Ajukan. Setiap penandatanganan menyalin gambarnya, sehingga mengganti tanda tangan di profil tidak mengubah dokumen yang sudah ditandatangani.
- **Pengaturan akun** (menu profil di pojok kanan atas → *Pengaturan*): halaman **Pengaturan** dengan menu di sebelah kiri.
  - **Profil** (`/profil`): ubah **Nama** (wajib, maks. 255 karakter), yang langsung tersimpan ke data pengguna (sama dengan Master Pengguna) dan tercatat di Log Audit. Username, peran, jabatan, perusahaan, area, dan cabang hanya ditampilkan dan diubah oleh Admin.
  - **Tanda Tangan** (`/profil/tanda-tangan`): pratinjau dan unggah/ganti **tanda tangan tersimpan** (PNG/JPG, maks. 5 MB).
  - **Kata Sandi** (`/profil/kata-sandi`): ubah kata sandi sesuai kebijakan di bawah. Pengguna dengan kata sandi sementara diarahkan ke menu ini dan belum dapat mengubah nama atau tanda tangan sebelum menggantinya.
- **Kebijakan kata sandi** (menu Kata Sandi): tombol tampil/sembunyikan, indikator kekuatan (Weak/Medium/Strong), dan pemeriksaan langsung saat mengetik. Kata sandi baru minimal 8 karakter kombinasi huruf, angka, dan simbol (mis. `~ ! * @ , . /`) dengan minimal 1 huruf besar, tidak memuat nama/username, berbeda dari kata sandi sebelumnya, dan sama dengan konfirmasinya (dicek ulang di server). Akun baru atau kata sandi yang direset Admin menjadi **kata sandi sementara**: pengguna wajib menggantinya saat login pertama sebelum dapat membuka menu lain. Setiap perubahan atau reset memberi notifikasi ke pengguna.
- **Batas waktu sesi idle** (menu **Pengaturan Sistem**, khusus Admin): pengguna yang tidak beraktivitas (tidak menggerakkan mouse, mengetik, menyentuh layar, atau menggulir) selama durasi yang diatur Admin otomatis keluar dari menu mana pun dan kembali ke halaman login dengan pesan. Bawaan **5 menit**; dapat diatur 1 menit sampai umur sesi server (`SESSION_LIFETIME`, bawaan 120 menit). Peringatan dengan hitung mundur muncul sebelum waktu habis (60 detik, atau setengah durasi bila durasinya di bawah 2 menit) dengan tombol **Tetap masuk**. Aktivitas di salah satu tab menjaga semua tab SMART di browser yang sama. Selama pengguna aktif tanpa berpindah halaman (mis. mengisi formulir), browser memberi tahu server setiap 30 detik. Server memeriksa ulang di setiap permintaan (kelonggaran 60 detik) sehingga sesi tetap berakhir bila browser tertidur, dan login otomatis lewat **Ingat saya** setelah sesi lama habis juga dikeluarkan. Keluar otomatis tercatat di Log Audit sebagai LOGOUT ("Keluar otomatis: tidak ada aktivitas selama ... menit"). Isian formulir yang belum disimpan akan hilang.
- **Satu akun satu perangkat**: satu akun hanya dapat dipakai di satu perangkat (desktop atau ponsel) pada satu waktu. Login terbaru yang berlaku: bila akun yang sama masuk di perangkat lain, perangkat sebelumnya otomatis keluar dan halaman login menampilkan popup **Tidak dapat mengakses di 2 perangkat**. Halaman yang sedang terbuka di perangkat lama memeriksa setiap 20 detik dan saat tab dibuka kembali, jadi popup muncul tanpa harus berpindah halaman. Pemeriksaan ini tidak dihitung sebagai aktivitas sesi idle dan tidak dicatat di Log Audit. Keluar otomatis tercatat di Log Audit sebagai LOGOUT ("Keluar otomatis: akun masuk di perangkat lain"). Keluar biasa melepaskan perangkat aktif. Token perangkat disimpan di kolom `users.active_device_token` dan tidak ikut tercatat di Log Audit.
- **Direksi PT penandatangan**: setiap Direktur PT aktif (bukan alternatif) milik perusahaan pengajuan ikut menandatangani pengajuan yang sampai level Direktur Utama, bersamaan pada level Direktur PT dan masing-masing di kolomnya sendiri. Contoh GCDA: Suyat (Direktur Utama) dan Litan (Direktur). Jabatan di memo, kolom tanda tangan, dan baris Kepada diambil dari jabatan akun di Master Pengguna. Urutan kolom diatur lewat **Urutan tanda tangan Direksi PT**. Perubahan atau penambahan jabatan Direksi di setiap PT cukup lewat Master Pengguna, tanpa ubah program; daftar Direksi penandatangan tampil di Master Perusahaan.
- **Direktur PT tanpa akses** (GHTS): dilewati di sistem, tanda tangan basah di lembar 1, hasil pindai diunggah Admin ke arsip.
- **PDF final tiga lembar**: memo, persetujuan lanjutan (Holding), lampiran; setiap tanda tangan memiliki QR yang dapat diverifikasi publik di `/verifikasi/{kode}`.
- **Arsip**: tabel berisi Tanggal Pengajuan, Nama Cabang, Nomor Pengajuan, Nama Nasabah, Nomor SBG, dan Jumlah Unduhan. Unduhan Excel (`/arsip/excel`, mengikuti filter yang sedang dipakai) lebih lengkap: Tanggal Pengajuan, Nama PT, Nama Area, Nama Cabang, Nomor Pengajuan, Nama Nasabah, Tanggal Selesai, Nomor SBG, dan Jumlah Unduhan. Nama area dan cabang ditulis tanpa kata "Area" dan "Cabang" (mis. `GHTS Jeneponto`, `Jeneponto`), baik di tabel, pilihan filter, maupun Excel. Filter disusun menurun: tanggal pengajuan (mulai s/d) yang hanya dapat dipilih sampai hari ini (tanggal setelahnya nonaktif di kalender dan ditolak server), nomor pengajuan, Nama PT, Nama Area, Nama Cabang, dan nomor SBG. Pilihan PT, area, dan cabang mengikuti cakupan akses user: user satu cabang hanya melihat cabangnya (beserta area dan PT-nya), Area Manager hanya areanya; area dan cabang menyempit sesuai PT atau area yang dipilih. Pengajuan ditolak diberi label Ditolak di bawah nomornya. Fitur lain: log unduhan, nomor SBG setelah disetujui, pengingat harian SBG, pengingat unduh dokumen final setiap 5 jam sampai diunduh (`SMART_ARCHIVE_REMINDER_HOURS`), penghapusan arsip 1 tahun.
- **Nomor SBG**: diisi Teller, Penaksir, atau Kepala Cabang dari cabang pengaju setelah pengajuan disetujui, lewat popup **Isi Nomor SBG**. Popup terbuka saat nomor pengajuan diklik di kartu Dashboard atau di Arsip, dari tombol **Isi SBG** di Arsip, atau dari tombol **Isi/Ubah Nomor SBG** di detail pengajuan. Bila isian tidak valid, popup terbuka kembali dengan pesannya. Kartu Dashboard **Nomor SBG belum diisi** (dan kolom SBG di ringkasan seluruh perusahaan) tampil untuk Kasir (Teller), Penaksir, Kepala Cabang, Area Manager, Area Operation Manager, Bisnis & Operasional (User Pusat), Internal Control & Audit, dan Administrator (seluruh cabang), masing-masing sesuai cakupan datanya; Direktur PT, Direktur Utama, Direktur Keuangan, Direktur Bisnis & Operasional, dan GM tidak melihatnya. Peran yang tidak mengisi SBG diarahkan ke detail pengajuan saat mengklik nomornya.
- **Master (Admin)**: perusahaan (dengan unggah logo PNG/JPG, maks. 5 MB, untuk kop PDF), Master Area, Master Cabang, pengguna (buka kunci akun), Master Peranan, Master Pinjaman, Master Sewa, Master LTV, Master STLE, Master HPS, delegasi, Log Audit, dan Pengaturan Sistem (batas waktu sesi idle).
- **Menu samping** dibagi dua kelompok, dan label menunya tanpa kata "Master" karena sudah disebut di judul kelompok:
  - **Master** (data acuan): Perusahaan, Area, Cabang, Produk Gadai, Kategori Jaminan, Pinjaman, Sewa, LTV, Biaya Admin, STLE, HPS.
  - **Admin** (pengelolaan dan pengawasan): Pengguna, Peranan, Delegasi, Log Audit, Pengaturan Sistem. Bagi pengguna non-Admin yang mendapat akses (mis. Internal Control & Audit), kelompok ini bernama **Pengawasan** dan hanya berisi menu yang boleh dibukanya.
  - Kelompok tanpa menu yang dapat dibuka pengguna tidak ditampilkan.
  - Scrollbar menu samping tipis, membulat, tanpa tombol panah, dan senada dengan warna sidebar (lebih terang saat kursor berada di menu).
- **Ramah ponsel** (dibuka lewat peramban masing-masing pengguna, tanpa aplikasi terpasang):
  - Semua halaman pas di layar ponsel (lebar mulai 360 px) tanpa geser ke samping. Menu samping menjadi menu geser (tombol ☰), dan tab halaman (Detail pengajuan, Master Peranan) tersusun 2 × 2.
  - Daftar **Pengajuan** dan **Arsip** tampil sebagai kartu di ponsel; tabel tetap dipakai di layar 640 px ke atas. Tabel master yang lebar dapat digeser di dalam kartunya.
  - Kolom isian di ponsel memakai teks 16 px agar Safari iPhone tidak memperbesar halaman saat kolom disentuh. Dialog Setujui/Ajukan muncul dari bawah layar.
  - Bilah alamat peramban ponsel berwarna senada dengan sidebar (`theme-color`).
- **Log Audit**: setiap aktivitas user tercatat, termasuk hanya membuka menu. Tabelnya memuat deskripsi aktivitas, user, aksi (CREATE, VIEW untuk membuka menu atau halaman, UPDATE, DELETE, serta LOGIN/LOGOUT), data lama, data baru, alamat IP, dan tanggal dan waktu. Filter disusun menurun: **Tanggal** (mulai dari s/d sampai dengan; bawaan hari ini, hanya tanggal mulai berarti sejak tanggal itu, dikosongkan keduanya berarti seluruh kejadian, dan tanggal yang terbalik ditukar otomatis; hanya dapat dipilih sampai hari ini), **Username**, **Deskripsi Aktivitas**, dan **Aksi**; hasilnya dapat diunduh ke Excel (.xlsx). Kata sandi tidak pernah disimpan: perubahan kata sandi dicatat tersamar (`*****`) dan baris log tersebut hanya terlihat oleh Administrator.
- **Produk Gadai** dan **Kategori Barang Jaminan**: master tersendiri (tambah, ubah, nonaktifkan, hapus bila belum dipakai pengajuan). Produk/kategori baru langsung muncul di Master Pinjaman, Master Sewa, Master LTV, dan formulir pengajuan. Setiap produk punya dasar taksiran: **STLE** (produk emas) atau **HPS** (centang *Taksiran memakai HPS*, mis. Gadai Elektronik).
- **Barang jaminan lebih dari satu** per pengajuan: setiap barang punya kategori, nama/uraian, jumlah, satuan, karatase (dibatasi per kategori: perhiasan non produk Hartadinata 16-23 karat diisi 16–24, di bawah 16 karat diisi 6–16, logam mulia tetap 24, lainnya 1–24; batasnya diatur Admin di Master Kategori Barang Jaminan), karat maksimal (tetap 24 dan tidak dapat diubah), berat kotor, dan berat bersih. Berat kotor tidak boleh lebih kecil dari berat bersih (isian berat kotor ditandai merah dan draf tidak dapat disimpan; server juga menolaknya). Deviasi LTV dibandingkan per kategori, lalu diambil level tertinggi. Kategori yang ditandai **logam mulia (LM)** di Master Kategori Barang Jaminan memiliki karatase tetap 24 karat (isian terkunci di formulir dan dipaksa 24 oleh server). Barang **Handphone/Laptop** (kategori dengan penilaian HPS) tidak mengisi nama/uraian, karatase, maupun berat: pengaju cukup memilih merk, type, dan spesifikasi dari Master HPS, lalu jumlah dan satuan.
- **Master HPS** (Harga Pasar Setempat): Admin mengunduh format upload Excel yang terpisah untuk **Handphone** (NO, NAMA PT, MERK, TYPE, SERIES, RAM, STORAGE, HARGA) dan **Laptop** (ditambah TYPE STORAGE, VGA, TAHUN), lalu mengupload HPS terbaru. NAMA PT diisi ALL (berlaku semua PT) atau kode PT. Setiap upload menggantikan seluruh HPS jenis yang sama: data lama otomatis nonaktif dan tetap tercatat di riwayat upload. Bila ada baris yang salah, tidak ada yang disimpan dan nomor barisnya ditampilkan. Penilaian setiap kategori (emas atau HPS Handphone/Laptop) diatur di Master Kategori Barang Jaminan.
- **Master Biaya Administrasi** (SE 018/PT. GHA-DIR/IV/2026): tiering biaya administrasi per golongan uang pinjaman, tampil otomatis di formulir (mis. pinjaman Rp 10.000.000 = Rp 50.000). Biaya yang diajukan di bawahnya (mis. 50%) menjadi **Deviasi Biaya Administrasi**, disetujui sampai GM Sales & Distribution.
- **Deviasi One Obligor**: pengaju merinci pinjaman aktif nasabah (tanggal pencairan, nomor SBG, nominal pinjaman). Total pinjaman aktif di atas Rp 250.000.000 (`SMART_ONE_OBLIGOR_LIMIT`, di luar pinjaman baru) menjadi Deviasi One Obligor, disetujui sampai Direktur Utama & Direktur Keuangan. Rinciannya tampil di tab Lampiran dan dicetak sebagai lampiran PDF.
- **Taksiran dihitung sistem, mengikuti produk gadai** (produk dipilih di awal bagian Barang jaminan): produk emas memakai STLE, taksiran barang = (karat / karat maksimal) × STLE × berat bersih, dengan STLE dari Master STLE perusahaan. Produk gadai elektronik memakai **HPS** seperti STLE: kategori yang dapat dipilih hanya Handphone/Laptop, taksiran = harga HPS saat pengajuan × jumlah, dan STLE tidak dipakai. Mengganti produk ke dasar taksiran lain mengosongkan barang yang kategorinya tidak sesuai. Server juga menolak produk dan kategori yang tidak cocok. Harga HPS disimpan di pengajuan, jadi pembaruan HPS tidak mengubah pengajuan yang sudah dibuat. Total taksiran = jumlah taksiran semua barang.
- **Checklist jenis deviasi**: di formulir pengajuan, jenis deviasi dipilih lewat dropdown checklist (boleh lebih dari satu): Biaya Administrasi, Sewa (Rate), Limit Transaksi, LTV, dan One Obligor. Isian setiap deviasi hanya muncul bila dicentang. Sistem tetap membandingkan nilai dengan master; simpan/ajukan ditolak bila centang tidak sesuai hasil perhitungan (dicentang tetapi masih normal, atau melewati batas tetapi tidak dicentang). **STLE** tampil sebagai *Ditunda* sampai ada keputusan manajemen.
- **Default LTV dan default rate**: nilai normal dari Master LTV dan Master Sewa ditampilkan sebagai kolom Default LTV (%) dan Default rate (%) di formulir, halaman detail, dan memo PDF. LTV dan rate yang tidak dicentang memakai nilai default tersebut.
- **Pembiayaan yang diajukan dan Maksimal Pembiayaan**: kolom pencairan baru / UP bernama *Pembiayaan yang diajukan*. *Maksimal Pembiayaan* dihitung sistem = total taksiran × LTV yang diajukan (Deviasi LTV), atau × default LTV bila tidak mengajukan Deviasi LTV; tampil di formulir, halaman detail, dan memo PDF.
- **Kepada** pada memo ditulis berurutan sesuai rute, mis. setiap Direksi PT dengan jabatan dan nama perusahaannya (Direktur Utama PT. ..., Direktur PT. ...) dan Direktur Utama dengan nama Holding (`SMART_HOLDING_NAME`, bawaan PT. Gemilang Hartadinata Abadi).
- **Master Peranan** (khusus Admin) punya empat tab:
  - **Daftar peran**: tempat mengubah nama peran dan menambah peran baru.
    - Peran bawaan (Teller sampai Admin) hanya dapat diganti namanya. Nama baru langsung tampil di seluruh aplikasi: menu, Master Pengguna, notifikasi, dan dokumen pengajuan. Nama bawaannya tetap ditampilkan sebagai keterangan.
    - **+ Peran** menambah peran baru dengan memilih **peran dasar** (semua peran bawaan kecuali Admin). Transaksi (membuat, mengajukan, menyetujui, tanda tangan) dan cakupan data mengikuti peran dasar. Nama dan hak akses menunya berdiri sendiri; hak akses awal disalin dari peran dasar.
    - Peran baru dapat dipilih di Master Pengguna dan diubah nama atau peran dasarnya kapan saja (pengguna ikut pindah). Peran baru hanya dapat dihapus bila tidak dipakai pengguna. Semua perubahan tercatat di Log Audit.
  - Jabatan wewenang.
  - Hak akses menu: per peran (termasuk peran baru) tiap menu diatur Tidak ada, Lihat, atau Ubah. Akses minimum untuk transaksi peran tersebut (🔒) tidak bisa dicabut.
  - Ringkasan per peran.
- **Kepala Cabang berhalangan**: Admin membuat delegasi dari Kepala Cabang ke Penaksir (cabang yang sama), Area Manager, atau Area Operation Manager (area/perusahaan cabang tersebut). Selama periode delegasi, penerima dapat membuat, menandatangani, dan mengajukan pengajuan cabang itu. Jika Area Manager yang mengajukan, level Area Manager disetujui GM. Tanpa delegasi, Area Manager/AOM tidak dapat membuat pengajuan, dan Penaksir hanya dapat membuat draf.
- **Jabatan tambahan**: satu pengguna dapat merangkap jabatan lain sebagai pejabat alternatif, mis. Direktur PT GCDA yang juga **GM Operasional** (alternatif GM Sales & Distribution). Jabatan tambahan menyetujui lewat delegasi, tanda tangannya memakai nama jabatan tambahan, dan bila jabatannya tingkat Holding, pengguna dapat membuka pengajuan seluruh cabang.
- **Area Operation Manager**: setara Area Manager (level, lembar 1, dan cakupan data area; tanpa area berarti seluruh area perusahaannya). Selalu berstatus pejabat alternatif, jadi menyetujui langkah Area Manager lewat delegasi.
- **Internal Control & Audit**: peran pengawasan tanpa transaksi. Bisa melihat dashboard seluruh perusahaan, pengajuan, arsip, semua master, dan log audit. Unduhan arsipnya tercatat di log tetapi tidak dihitung untuk retensi arsip.

## Kebutuhan

- PHP 8.4 dengan ekstensi `pdo_pgsql`, `pgsql`, `gd`, `intl`, `mbstring`, `zip`
- Composer 2, Node.js 20+
- PostgreSQL (dikelola lewat pgAdmin 4)

## Instalasi lokal

1. Buat database di pgAdmin 4: login role `smart_app` (dengan kata sandi) dan database `dev_smart` milik role tersebut.
2. Salin konfigurasi lalu isi `DB_PASSWORD`:

   ```bash
   cp .env.example .env
   ```

3. Pasang dependensi, siapkan database, dan build aset:

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm install
   npm run build
   ```

4. Jalankan aplikasi di `http://localhost:8000`:

   ```bash
   php artisan serve
   ```

5. Untuk pengingat harian, jalankan scheduler (di server produksi lewat cron / Task Scheduler):

   ```bash
   php artisan schedule:work
   ```


## Cek tampilan ponsel

- **Jendela ponsel di laptop (Microsoft Edge, tanpa unduhan)**: jalankan perintah ini di PowerShell saat `php artisan serve` aktif. SMART akan terbuka di jendela seukuran ponsel (412 × 915, user agent Android) dengan profil Edge terpisah.

  ```powershell
  & "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe" --user-data-dir="$env:TEMP\smart-ponsel-edge" --no-first-run --user-agent="Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36" --app=http://localhost:8000/login --window-size=412,915
  ```

- **Emulator perangkat di DevTools**: di Edge/Chrome tekan `F12`, lalu `Ctrl+Shift+M`, dan pilih perangkat (mis. iPhone 14 Pro, Galaxy S20) di bilah atas untuk mensimulasikan layar sentuh.
- **Ponsel sungguhan (satu jaringan Wi-Fi)**: jalankan `php artisan serve --host=0.0.0.0 --port=8000`, izinkan PHP di Windows Firewall (jaringan privat), lalu buka `http://<IP-laptop>:8000` di peramban ponsel. IP laptop dapat dilihat dengan `ipconfig` (IPv4 adaptor Wi-Fi).
- **Emulator Android (Android Studio)**: emulator ponsel Android sungguhan (Chrome di Android).
  - Di laptop pengembangan sudah terpasang Android Studio, SDK di `D:\Android\Sdk`, dan perangkat virtual **SMART_Pixel_7** (Pixel 7, Android 15 dengan Google Play). Variabel lingkungan pengguna `ANDROID_HOME`, `ANDROID_USER_HOME`, dan `ANDROID_AVD_HOME` mengarah ke `D:\Android`. Akselerasi memakai Windows Hypervisor Platform (WHPX).
  - Jalankan `php artisan serve`, lalu nyalakan emulator:

    ```powershell
    & "D:\Android\Sdk\emulator\emulator.exe" -avd SMART_Pixel_7
    ```

  - Di Chrome emulator, buka `http://10.0.2.2:8000` (alamat `10.0.2.2` di emulator adalah `localhost` laptop).  Logo perusahaan dan gambar unggahan lain memakai alamat yang sedang dibuka (bukan `APP_URL`), jadi tetap tampil di emulator maupun ponsel. Emulator juga dapat dibuka dari Android Studio → Device Manager.

## Salinan database (dump)

`database/dump/dev_smart.sql` adalah salinan database PostgreSQL `dev_smart` (format SQL biasa, `pg_dump --no-owner --no-privileges`). Isinya struktur tabel dan data: pengguna (dengan hash kata sandi), master, pengajuan, tanda tangan, dan log audit. Tabel sementara (`sessions`, `cache`, `jobs`, token reset kata sandi) hanya disalin strukturnya, tanpa isi. File unggahan (tanda tangan, lampiran, logo) ada di `storage/app` dan tidak termasuk dalam dump.

Untuk memakai dump ini, buat database kosong lalu muat file-nya (sebagai pengganti `php artisan migrate --seed`):

```bash
createdb -U postgres dev_smart
psql -U postgres -d dev_smart -f database/dump/dev_smart.sql
```

Memperbarui dump dari database lokal:

```bash
pg_dump -U postgres -d dev_smart --no-owner --no-privileges --encoding=UTF8 --exclude-table-data=sessions --exclude-table-data=cache --exclude-table-data=cache_locks --exclude-table-data=jobs --exclude-table-data=job_batches --exclude-table-data=failed_jobs --exclude-table-data=password_reset_tokens -f database/dump/dev_smart.sql
```

## Master cabang (Gadai ERP)

Perusahaan, area, dan cabang diambil dari `database/data/master_cabang_erp.csv` (ekspor *Master Cabang (Gadai ERP)*). Kode cabang ERP (mis. `C01011`) dipakai pada nomor memo `DEV/YYMM/[KODE CABANG]/XXX`. Setelah file CSV diperbarui, sinkronkan tanpa menghapus data lain:

```bash
php artisan db:seed --class=BranchMasterSeeder
```

## Akun

`php artisan migrate --seed` hanya membuat akun **Administrator** (`admin`, kata sandi awal di `database/seeders/UserSeeder.php`; segera ganti). Akun lain dibuat Admin lewat menu **Pengguna**.

Akun contoh di bawah ada di `database/seeders/DemoUserSeeder.php`. Seeder ini dipakai uji otomatis dan tidak ikut `--seed`. Untuk demo lokal, jalankan manual:

```bash
php artisan db:seed --class=DemoUserSeeder
```

| Username | Peran |
| --- | --- |
| `admin` | Admin |
| `pusat` | User Pusat (Divisi Operasional) |
| `audit` | Internal Control & Audit (lihat saja) |
| `teller.jnp`, `penaksir.jnp`, `kacab.jnp` | Teller, Penaksir, dan Kepala Cabang Jeneponto (GHTS) |
| `am.sulsel`, `aom.sulsel` | Area Manager dan Area Operation Manager (alternatif) |
| `teller.bjs`, `kacab.bjs` | Teller dan Kepala Cabang Banjarsari (GCDA) |
| `am.gcda`, `dir.gcda`, `dir.gcda2` | Area Manager GCDA; Direksi GCDA: Suyat (Direktur Utama) dan Litan (Direktur), keduanya menandatangani |
| `gm.sd`, `gm.ops` | GM Sales & Distribution, GM Operasional (alternatif) |
| `dirut`, `dirkeu`, `dir.bo` | Direktur Utama, Direktur Keuangan, Direktur Bisnis & Operasional |

## Pengujian

```bash
php artisan test
```

Halaman dirender React, jadi tes memeriksa props yang dikirim server: `assertInertia(...)` untuk komponen dan nilai props, sedangkan `assertSee`/`assertDontSee` mencari di isi props halaman (lihat `tests/PageResponse.php`). Setelah mengubah file di `resources/js`, jalankan `npm run build` (atau `npm run dev` saat pengembangan).

## Demo statis (GitHub Pages)

Folder `docs/` berisi demo interaktif SMART tanpa server. Halaman-halamannya dirender dari tampilan React SMART yang asli dengan data contoh: nama orang dan nasabah fiktif, tanpa data dari database lokal. Pengunjung memilih peran (Kasir, Kepala Cabang, Area Manager, Direktur Utama, Internal Control & Audit, Administrator) lalu bisa membuka menu, detail pengajuan, dan popup seperti Isi Nomor SBG. Tombol simpan hanya menampilkan pesan "data tidak disimpan", sedangkan unduhan PDF, lampiran, dan halaman yang butuh server diarahkan ke halaman "Tidak tersedia di demo".

Mengaktifkan sekali di GitHub: **Settings → Pages → Build and deployment → Source: Deploy from a branch**, pilih cabang `main` dan folder `/docs`, lalu **Save**. Alamatnya menjadi `https://natashafortunata.github.io/devsmart/`.

Setiap berkas HTML menyimpan data halaman (props Inertia) dengan URL yang sudah diganti nama berkas demo. Di browser, `assets/demo.js` membatalkan kunjungan Inertia: membuka halaman berarti membuka berkas demo lain, sedangkan menyimpan hanya menampilkan pesan demo. Formulir Ubah pengguna dimuat dari berkas `.json` di samping halamannya. Pencarian dan filter tidak tersedia di demo.

Membuat ulang demo setelah tampilan berubah (generator di `tests/DemoSite`, tidak ikut `php artisan test`; memakai SQLite di memori sehingga database lokal tidak tersentuh):

```bash
npm run build
php vendor/bin/phpunit tests/DemoSite
```

## Menjalankan untuk banyak pengguna (produksi)

`php artisan serve` hanya melayani **satu permintaan dalam satu waktu**, sehingga terasa berat bila dipakai banyak orang sekaligus. Untuk 100+ pengguna:

1. Jalankan di web server sungguhan: Nginx atau Apache dengan **PHP-FPM** (atau Laravel Herd/Forge/Cloud), dengan **OPcache** aktif.
2. Di `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`.
3. Setelah setiap pembaruan kode:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm run build
   php artisan migrate --force
   php artisan optimize
   ```

4. Aktifkan scheduler (cron/Task Scheduler) yang menjalankan `php artisan schedule:run` setiap menit.
5. Opsional untuk beban tinggi: pakai Redis untuk `CACHE_STORE` dan `SESSION_DRIVER` (saat ini `database`).

Di dalam aplikasi sudah ada optimasi: indeks database untuk kolom yang sering disaring, pengecekan persetujuan tanpa kueri berulang, formulir pengguna yang dimuat saat dibuka, bilah progres saat berpindah halaman, dan tombol simpan yang terkunci selama diproses.
