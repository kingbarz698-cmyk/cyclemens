# Cycle'J — Period Tracker 🌸

> Aplikasi pelacak siklus menstruasi berbasis web yang bersih, modern, dan siap demo.

---

## Stack Teknologi

| Komponen    | Teknologi                          |
|-------------|------------------------------------|
| Backend     | PHP 8.x Native (MVC manual)        |
| Database    | MySQL 8.x / MariaDB 10.x           |
| Frontend    | Tailwind CSS (CDN) + Material Symbols |
| Server      | XAMPP (Apache + PHP + MySQL)       |
| Dependency  | Tidak ada Composer, tidak ada framework |

---

## Fitur Utama

- **Autentikasi** — Register, Login, Logout, Forgot/Reset Password
- **Kalender Siklus** — Catat & edit data haid, prediksi otomatis
- **Dashboard** — Ringkasan siklus, estimasi ovulasi, masa subur
- **Mood & Gejala** — Log mood harian dengan JSON symptoms (1 log/hari)
- **Statistik** — Grafik siklus & mood bulanan
- **Export** — Download data ke PDF/CSV
- **Profil** — Edit profil, ganti password, riwayat aktivitas

---

## Instalasi di XAMPP

### 1. Clone / Extract Project

```bash
# Taruh folder cycle-j di dalam htdocs XAMPP
# Struktur:
# C:\xampp\htdocs\cycle-j\  (Windows)
# /opt/lampp/htdocs/cycle-j/  (Linux)
```

### 2. Start XAMPP

Buka **XAMPP Control Panel** → Start:
- ✅ **Apache**
- ✅ **MySQL**

### 3. Import Database

**Via phpMyAdmin (direkomendasikan):**
1. Buka `http://localhost/phpmyadmin`
2. Klik tab **Import**
3. Pilih file `cyclej_db.sql` dari folder project
4. Klik **Go**

**Via CLI:**
```bash
mysql -u root -p < cyclej_db.sql
```

### 4. Konfigurasi Aplikasi

Edit file `config/config.php`:

```php
// Sesuaikan jika perlu
define('APP_URL', 'http://localhost/cycle-j');  // ← Jangan tambah trailing slash
define('DB_HOST', 'localhost');
define('DB_NAME', 'cyclej_db');
define('DB_USER', 'root');
define('DB_PASS', '');  // ← Kosong untuk XAMPP default
```

### 5. Aktifkan mod_rewrite (Apache)

Pastikan `httpd.conf` punya:
```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

Dan `AllowOverride All` untuk direktori htdocs. Di XAMPP Windows biasanya sudah aktif.

### 6. Akses Aplikasi

Buka browser: **`http://localhost/cycle-j`**

---

## Akun Demo

| Field    | Value              |
|----------|--------------------|
| Email    | sarah@email.com    |
| Password | password123        |

> Data dummy sudah tersedia: 6 bulan siklus + 14 hari mood log.

---

## Struktur Folder

```
cycle-j/
├── .htaccess               ← URL rewriting ke index.php
├── index.php               ← Entry point tunggal
├── cyclej_db.sql           ← Schema + dummy data
│
├── config/
│   ├── config.php          ← Konfigurasi app, DB, email
│   └── database.php        ← PDO singleton
│
├── core/
│   ├── Auth.php            ← Session management
│   ├── Controller.php      ← Base controller (view, redirect, flash, CSRF)
│   └── Router.php          ← Manual router (method:path → controller)
│
├── controllers/
│   ├── AuthController.php  ← Login, register, logout, forgot/reset password
│   ├── DashboardController.php
│   ├── CycleController.php
│   ├── MoodController.php
│   ├── StatisticsController.php
│   ├── ExportController.php
│   └── ProfileController.php
│
├── models/
│   ├── User.php
│   ├── Cycle.php
│   └── MoodLog.php
│
├── services/
│   ├── MailService.php     ← SMTP email (opsional)
│   └── PdfService.php      ← Export PDF
│
├── views/
│   ├── layouts/
│   │   ├── auth.php        ← Layout halaman auth (login/register)
│   │   └── app.php         ← Layout halaman utama (sidebar + bottom nav)
│   ├── auth/
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── forgot-password.php
│   │   └── reset-password.php
│   ├── dashboard/index.php
│   ├── calendar/index.php
│   ├── mood/index.php
│   ├── statistics/index.php
│   ├── export/index.php
│   └── profile/index.php
│
├── assets/
│   ├── css/app.css         ← Custom styles + Tailwind overrides
│   ├── js/
│   │   ├── app.js
│   │   ├── calendar.js
│   │   └── mood.js
│   └── uploads/avatars/    ← Upload avatar user
│
└── test/
    ├── run_all.php         ← Jalankan semua test
    ├── test_auth.php
    ├── test_cycle.php
    └── test_mood.php
```

---

## Routing

Semua request masuk melalui `index.php` via `.htaccess`.

| Method | Path                | Controller           | Keterangan         |
|--------|---------------------|----------------------|--------------------|
| GET    | /                   | AuthController       | Redirect           |
| GET    | /login              | AuthController       | Form login         |
| POST   | /login              | AuthController       | Proses login       |
| GET    | /register           | AuthController       | Form register      |
| POST   | /register           | AuthController       | Proses register    |
| GET    | /logout             | AuthController       | Logout             |
| GET    | /forgot-password    | AuthController       | Form lupa password |
| POST   | /forgot-password    | AuthController       | Kirim link reset   |
| GET    | /reset-password     | AuthController       | Form reset         |
| POST   | /reset-password     | AuthController       | Proses reset       |
| GET    | /dashboard          | DashboardController  | 🔒 Dashboard       |
| GET    | /calendar           | CycleController      | 🔒 Kalender        |
| POST   | /cycle/store        | CycleController      | 🔒 Tambah siklus   |
| GET    | /mood               | MoodController       | 🔒 Log mood        |
| POST   | /mood/save          | MoodController       | 🔒 Simpan mood     |
| GET    | /statistics         | StatisticsController | 🔒 Statistik       |
| GET    | /export             | ExportController     | 🔒 Export          |
| GET    | /profile            | ProfileController    | 🔒 Profil          |

🔒 = Membutuhkan login (redirect ke /login jika belum)

---

## Session & CSRF

- Session name: `cyclej_session`
- CSRF token disimpan di `$_SESSION['csrf_token']`
- Token divalidasi pada setiap POST request
- Flash message: `$_SESSION['flash']` → `{type, message}`
- Session regenerate setelah login (cegah session fixation)

---

## Cara Kerja Layout

Controller menggunakan output buffering:

```php
// Controller merender view ke buffer
ob_start();
require $viewFile;
$content = ob_get_clean();

// Layout menerima $content
require $layoutFile;  // layout berisi <?= $content ?>
```

Auth pages → `views/layouts/auth.php`  
Halaman utama → `views/layouts/app.php`

---

## Testing Manual

Buka di browser (database harus sudah diimport):

```
http://localhost/cycle-j/test/run_all.php
```

Atau via CLI:
```bash
cd C:\xampp\htdocs\cycle-j
php test/run_all.php
```

**Test yang tersedia:**
- `test_auth.php` — Register, login, CSRF, session
- `test_cycle.php` — CRUD siklus, kalkulasi panjang
- `test_mood.php` — Upsert mood, JSON symptoms, **1 log/hari**

---

## Tailwind CSS

Project menggunakan **Tailwind via CDN** — tidak perlu build step.

Konfigurasi Tailwind (inline di setiap layout):
```javascript
tailwind.config = {
    theme: { extend: { colors: { primary: '#98415e', ... } } }
}
```

**Tidak perlu** `npm install`, `npx tailwindcss`, atau `output.css`.

---

## Konfigurasi Email (Opsional)

Untuk forgot password berfungsi kirim email nyata:

1. Aktifkan **2-Step Verification** di akun Google
2. Buat **App Password** di myaccount.google.com/apppasswords
3. Edit `config/config.php`:
```php
define('MAIL_USER', 'youremail@gmail.com');
define('MAIL_PASS', 'xxxx xxxx xxxx xxxx');  // App password (spasi OK)
```

Tanpa konfigurasi email, forgot password tetap berfungsi (token dibuat & disimpan di DB, tapi email tidak terkirim — error di-log saja).

---

## Troubleshooting

### ❌ Halaman tampil plain HTML (tanpa styling)

**Penyebab:** Browser tidak mengunduh Tailwind CDN.

**Solusi:** Pastikan ada koneksi internet. Tailwind di-load dari `cdn.tailwindcss.com`.

---

### ❌ Login tidak redirect / "Permintaan tidak valid"

**Penyebab:** CSRF token expired atau session bermasalah.

**Solusi:**
1. Hapus cookies browser untuk `localhost`
2. Clear session di phpMyAdmin (tabel `cyclej_session` tidak ada — itu normal, session disimpan di file)
3. Pastikan `session_start()` hanya dipanggil sekali (sudah ditangani di `index.php`)

---

### ❌ 404 pada semua route

**Penyebab:** `mod_rewrite` tidak aktif atau `AllowOverride` tidak diset.

**Solusi:**
1. Buka `C:\xampp\apache\conf\httpd.conf`
2. Cari `#LoadModule rewrite_module` → hapus `#`
3. Cari direktori htdocs, pastikan `AllowOverride All`
4. Restart Apache

---

### ❌ Error database "Connection refused"

**Penyebab:** MySQL belum running.

**Solusi:** Buka XAMPP Control Panel → Start MySQL.

---

### ❌ Icons tampil sebagai teks (bedtime, mail, lock, dll)

**Penyebab:** Font Material Symbols belum termuat.

**Solusi:**
1. Pastikan ada koneksi internet (font di-load dari Google Fonts)
2. Hard refresh browser: `Ctrl + Shift + R`
3. Cek Network tab di DevTools — pastikan `fonts.googleapis.com` berhasil dimuat

---

## Informasi Teknis

- **PHP minimum:** 8.0 (menggunakan `str_starts_with`, `match`, `named arguments`)
- **MySQL minimum:** 8.0 (menggunakan `JSON_CONTAINS`)
- **Browser:** Chrome/Firefox/Safari/Edge terbaru
- **Tidak butuh:** Composer, Node.js, npm, build step apapun

---

## Dibuat dengan ❤️ untuk Cycle'J
