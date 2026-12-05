# CHANGELOG

Semua perubahan penting pada proyek ini didokumentasikan di file ini.

Format berdasarkan [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [Unreleased] — Setup tanpa shell & dokumentasi copy-paste

### Added
- **Halaman setup pertama kali (web)**: instalasi baru membuat akun admin dari browser (`include/setup.php`), tanpa perlu command line. Hanya aktif selama password admin belum diset; sesudahnya mengarah ke login.

### Changed
- README ditulis ulang: bagian **Pemasangan (inti, cukup salin folder)** dan **Fitur tambahan (butuh setup)** dipisah; dijelaskan file yang dibuat otomatis dan cara membandingkan dengan upstream.

## [Unreleased] — Persiapan produksi: regresi hotspot, API binary, CI

### Fixed
- **API binary: nilai yang mengandung `=` terpotong** saat dibaca (komentar, password, skrip). Akibatnya di mode binary tag jatuh tempo PPP tidak terbaca dan bisa hilang saat user diedit; password/komentar hotspot dengan `=` juga terpotong. Bug bawaan kelas API upstream.
- Pengalihan isolir: setelah *Hapus aturan*, pemasangan ulang ditolak karena web proxy yang dinyalakan Mikhmon dianggap milik pihak lain. Mikhmon kini mencatat proxy yang ia nyalakan dan mematikannya kembali saat aturan dihapus.
- Grafik dashboard & resume report memakai Highcharts lokal (`js/highcharts/`), tidak lagi dari CDN — grafik tampil di server tanpa internet; Highcharts tidak lagi dimuat dua kali di resume report.
- Pengecekan versi: membaca `verson.txt` fork ini, parsing versi tangguh (tidak error), data remote ditampilkan sebagai teks; versi yang tampil diambil dari `verson.txt`.

### Tests
- Mock RouterOS **API binary** (`test/mock_routeros_binary.php`) dan 12 pemeriksaan baru untuk klien binary; mock meniru perbandingan durasi dan field bawaan RouterOS. Total 129.
- Regresi browser (generate & cetak voucher, quick print, laporan penjualan/harian/resume/cetak, user log, ekspor, PPP, halaman bayar, XSS) lulus di mode REST dan binary.
- CI GitHub Actions: lint + `php test/run.php` di PHP 7.4/8.1/8.3, `node --check` WA gateway.

## [Unreleased] — Modul PPP / PPPoE + isolir otomatis

### Added
- Menu **PPP / PPPoE**: User PPP (daftar dengan status jatuh tempo + filter, tambah, edit, enable/disable, hapus), Profil PPP (tambah, edit, hapus; profil yang masih dipakai tidak bisa dihapus), PPP Aktif (putuskan sesi).
- Jatuh tempo per pelanggan disimpan sebagai tag di komentar secret (`[mk:due=…]`); aksi Perpanjang, Isolir sekarang, Buka isolir.
- **Isolir otomatis** (`tools/ppp-isolir.php`, cron): isolir pelanggan yang lewat jatuh tempo + masa tenggang (pindah ke profil isolir atau nonaktifkan), buka isolir otomatis bila jatuh tempo sudah diperpanjang, ringkasan & pengingat H-n ke WhatsApp/Telegram. Halaman PPP > Isolir untuk pengaturan per router, membuat profil isolir, pratinjau, dan menjalankan manual.
- **Halaman "silakan bayar"** untuk pelanggan terisolir (`isolir/`, publik): mengenali pelanggan dari IP, menampilkan jatuh tempo, instruksi pembayaran, tombol konfirmasi WhatsApp; cache 60 detik, no-cache, CSP ketat.
- **Pengalihan ke halaman bayar**: pasang/hapus aturan router (web proxy redirect, NAT, filter; RouterOS v6 & v7) dari halaman PPP > Isolir, atau salin skrip RouterOS yang dihasilkan.
- `lib/ppp.php`: logika bersama UI dan cron; `include/ppp_config.php` untuk pengaturan (tidak di-commit).

### Tests
- 42 pemeriksaan baru (tag/tanggal, aturan isolir dan pengalihan terhadap mock RouterOS, cron ujung ke ujung); total 109. Mock REST kini meniru boolean RouterOS (`yes/no` → `true/false`).

## [Unreleased] — Router offline: halaman tidak lagi menggantung

### Changed
- Koneksi API: maksimal 2 percobaan dengan jeda 1 detik dan tanpa jeda setelah percobaan terakhir (sebelumnya 5 percobaan dengan jeda 3 detik → ±15–30 detik per halaman saat router mati).
- Setelah gagal terhubung, request berikutnya dari sesi browser yang sama langsung gagal selama 15 detik (dashboard + AJAX tidak menunggu berulang-ulang). Tombol **Connect** selalu mencoba ulang; cron NOC tidak memakai cache ini.

## [Unreleased] — NOC monitoring via cron

### Added
- `tools/noc-check.php`: cek semua router dari cron dan kirim alert NOC (router mati/hidup, CPU/memori tinggi) tanpa perlu membuka halaman NOC. Satu run pada satu waktu (lock), exit code 0/1/2 untuk dipakai sistem monitoring lain.
- `lib/noc.php`: logika pemeriksaan router dipakai bersama oleh dashboard NOC dan cron (status dan cooldown alert yang sama, tidak ada alert ganda).

### Tests
- 11 pemeriksaan baru untuk cron NOC (transisi offline/online, cooldown, lock, `--session`); total 63.

## [Unreleased] — Security hardening

### Security
- Password admin disimpan sebagai `password_hash` (prefix `hash:`); format lama dikonversi otomatis saat login. Login ditolak bila password admin belum diset atau tidak dapat dibaca.
- `include/config.php` tidak lagi dilacak Git; diganti `include/config.php.example`. Tambah `tools/set-admin-password.php` (CLI) untuk set/reset kredensial admin.
- Validasi nama sesi/router dan escape semua nilai yang ditulis ke `include/config.php`.
- Aksi hapus sesi router dan hapus logo kini membutuhkan token CSRF dan validasi nama file.
- Pengaturan bahasa/tema hanya bisa diubah setelah login; bahasa dibatasi ke file yang tersedia; output di-escape.
- `session_regenerate_id()` setelah login; counter rate limit di-reset setelah login berhasil.
- Validasi `include/.key.php` (32 byte base64) dengan pesan error yang jelas.
- Upload logo: hanya PNG asli dengan nama sesi yang valid.
- Aturan blokir akses web untuk `wa-gateway/`, `logs/`, `tools/`, `test/`, dotfiles (`.htaccess` + `nginx.conf`).
- WA gateway: wajib `API_KEY` ≥ 32 karakter (tidak ada lagi key bawaan), default listen `127.0.0.1` (`HOST`), perbandingan key constant-time, validasi tipe input `/send`.

- Proteksi CSRF terpusat (Fetch Metadata / Origin / Referer) untuk semua POST dan semua aksi GET (`remove-*`, `enable-*`, `disable-*`, `reset-*`, dll.). Cookie sesi `HttpOnly` + `SameSite=Lax`.
- Parameter `session` wajib berupa router yang terdaftar; data router yang dapat dikendalikan klien/tamu (log hotspot, hostname DHCP, hosts, user aktif, cookies, user log, scheduler, daftar user) di-escape; halaman status voucher publik meng-escape input pengunjung.

### Fixed
- Mode REST API: edit/hapus/filter berdasarkan `.id`, tambah data (`PUT`), pesan error router, IP berformat `host:port`, halaman laporan (user log/penjualan), reboot/shutdown, halaman status publik dan info harga kini memakai mode REST.
- Halaman status voucher publik dan info harga gagal login ke router setelah password router dimigrasi ke sodium (fungsi `decrypt()` ganda).
- PHP 8: halaman tidak lagi error 500 saat router tidak terjangkau; ganti tema/bahasa tidak lagi merusak sisa halaman; pengaturan interface non-angka tidak merusak dashboard.
- Halaman Notifikasi: tombol status/tes WhatsApp & Telegram kini berfungsi (respons JSON murni); QR WhatsApp dirender lokal (tidak lagi dikirim ke `api.qrserver.com`).
- Opsi Live Report kini tersimpan (pemisah `@|@` vs `@!@`).

### Tests
- `php test/run.php`: 51 pemeriksaan otomatis (helper keamanan + klien REST terhadap mock RouterOS `test/mock_routeros_rest.php`), lulus di PHP 7.4 dan 8.3.

### Changed
- Admin Settings: kolom password kosong = password tidak diubah; password tidak lagi ditampilkan di halaman.

## [v3.23] — 2026-07-13

### Added
- **WhatsApp Anti-Ban Protection**:
  - Implemented asynchronous memory queue processing with human-like randomized delays (3s–8s).
  - Implemented hourly and daily rate limits with adaptive **Warm-up Mode** for newly activated numbers.
  - Implemented **Circuit Breaker** pausing (stops sending for 30 minutes after 5 consecutive message transmission failures) to protect gateway reputability.
  - Integrated recipient JID validation via `onWhatsApp()` check to skip invalid/non-WhatsApp targets.
  - Added JSON-based file persistence for rate limit counters at `wa-gateway/data/send_counter.json`.
  - Added the **Anti-Ban Protection Dashboard** UI card under notification settings with AJAX real-time status updates (limits, warm-up day progress, queue length, circuit-breaker status).
- **WhatsApp Gateway Microservice**: Decoupled Node.js gateway in `wa-gateway/` utilizing `@whiskeysockets/baileys` for multi-device pairing (QR code) and session persistence, exposing secure REST API `/status` and `/send` endpoints.
- **Notification Dispatcher**: Abstract API layer `lib/notification.php` with file-based JSON persistence to track router status transitions and enforce notification cooldowns.
- **Notification Configuration UI**: Built `settings/notif_settings.php` with real-time gateway status badges, credential forms, custom alert thresholds, and inline test dispatcher buttons.
- **Operational Alerts Triggers**: Integrated notification event hooks for router connection losses/threshold excesses (`dashboard/noc_fetch.php`), single voucher generation (`hotspot/adduser.php`), and summary alerts for batch voucher runs (`hotspot/generateuser.php`).
- **Dark Mode Theme Engine**: Created CSS variables stylesheet `css/mikhmon-theme.css` and navbar toggle button (`include/menu.php`) with browser `localStorage` state persistence.
- **Typography & Icons Upgrades**: Bundled Inter font family locally (`css/fonts/inter/`) and upgraded icons library to Font Awesome 6 Free with legacy v4-shims.

### Security
- **`.gitignore`**: Tambah perlindungan untuk `include/.key.php` (sodium encryption key) dan `include/notif_config.php` (runtime notification config berisi token/key asli) agar tidak ter-commit ke repository publik.
- **`wa-gateway/.env.example`**: Ganti nilai default `API_KEY` dengan placeholder eksplisit agar pengguna tidak menggunakan key default yang sudah diketahui publik.
- **`settings/notif_settings.php`**: Tambah `file_exists()` guard untuk `notif_config.php` — aplikasi tidak crash saat fresh install sebelum konfigurasi notifikasi disimpan pertama kali.

### Fixed
- **`hotspot/userbyname.php`** (line 280): De-obfuscate `_0x7baa` JavaScript array — diganti dengan kode jQuery yang terbaca: `$(document).ready(function(){ $(".printBT").click(...) })`. Memperbaiki inkonsistensi antara klaim devlog Sprint 1 dan implementasi aktual.
- **`hotspot/userbyname.php`**: Resolved a critical syntax error caused by an unclosed `echo` statement wrapping Javascript block on line 79, which produced a cascade of PHP parsing errors when viewing hotspot user details.

### Changed
- `include/headhtml.php`: Added FA6 styles, theme variables, and migrated Highcharts scripts to high-speed CDNs.
- `admin.php`: Registered routing endpoint for notifications configuration page.
- `verson.txt` (and typo-fallback reference): Maintained consistent version numbering scheme across system version outputs.

---

## [v3.22] — 2026-07-12

### Added
- **NOC Multi-Router Dashboard**: Asynchronous real-time dashboard aggregating statuses of all configured routers in parallel using AJAX. Features auto-refresh, offline detection, and custom status color alerts.
- **QoS / Simple Queue Manager**: Interface for viewing, searching, adding, editing, and deleting MikroTik Simple Queues, with nested queue hierarchy support and preset rate templates.
- **QoS RouterOS Integrations**: Custom route registration and CSRF-protected deletion endpoints.

### Changed
- `include/menu.php`: Added NOC Dashboard and Simple Queue sidebar navigation items with active page highlighted states.
- `index.php` and `admin.php`: Added routing endpoints for QoS features and NOC multi-router administration.
- Table search filter component: Integrated simple queue search matching dynamically with Mikhmon's filterTable JS framework.

---

## [v3.21] — 2026-07-12

### Security
- Enkripsi password router: ganti XOR+base64 dengan `sodium_crypto_secretbox()` atau `openssl` AES-256-CBC (soft-migration otomatis dari format lama)
- Tambah CSRF token protection pada form login dan form pengaturan
- Tambah rate limiting login (maks 5 percobaan / 5 menit per IP)
- Tambah security headers: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, X-XSS-Protection, Referrer-Policy
- Tambah audit log untuk aksi-aksi sensitif (logs/audit.log)
- Bersihkan obfuscated JavaScript di settings, dashboard, hotspot, dan traffic monitor

### Added
- `lib/security.php`: Library keamanan terpusat (CSRF, enkripsi, rate limiting, audit log)
- `lib/routeros_rest_api.class.php`: Client untuk RouterOS REST API (ROS 7.1+)
- Transparent dual-mode routing (Binary & REST API) di dalam `lib/routeros_api.class.php`
- `test/api_compat_test.php`: Script verifikasi kompatibilitas API

### Changed
- `settings/settings.php`: UI pengaturan sesi mendukung pilihan API Mode (Binary/REST)
- `include/readcfg.php`: Logika parser session config terintegrasi dengan parameter REST baru
- `include/headhtml.php`: Penambahan security headers HTTP
- `verson.txt`: Update versi ke v3.21


---

## [v3.20] — 2021-06-30

*Rilis terakhir dari upstream (laksa19/mikhmonv3)*

### Fixed
- Perbaikan typo script profile `on-login`

---

## [v3.19] — 2020-08-09

### Added
- Penambahan jumlah sisa voucher di "option comment" laman user list

---

## [v3.18] — 2019-08-16

### Added
- Penambahan harga jual (harga yang tampil di voucher)

---

> *Untuk changelog versi sebelumnya, lihat [README.md](../README.md) asli*
