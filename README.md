# Blue Rent — Smart Building & Room Rental Management System

**Blue Rent** adalah aplikasi web manajemen penyewaan gedung dan kamar berbasis **100% Full-Stack Laravel** dengan database **PostgreSQL**, yang merupakan hasil *re-engineering* dari sistem lama (`unrebuild/renting-buildings-rooms-management-system`).

Dokumen ini disusun sebagai panduan utama repositori bagi **anggota tim developer** sekaligus **konteks kerja untuk AI Agent**.

---

## 1. Identitas & Kegunaan Sistem

- **Nama Sistem**: Blue Rent — Smart Building & Room Rental Management System
- **Tujuan & Kegunaan**:
  - Memudahkan **Buyer** (penyewa/tamu) untuk mencari gedung dan kamar berdasarkan ketersediaan tanggal nyata, melihat rincian tarif yang transparan, melakukan pemesanan kamar secara langsung, menyimpan riwayat booking/transaksi pada akun pribadinya, serta melacak status reservasi secara mandiri.
  - Memudahkan **Admin** (pengelola properti) untuk mengelola katalog gedung, kamar, memantau KPI okupansi & pendapatan, memproses siklus reservasi (*Pending → Confirmed → Checked In → Completed / Cancelled*) tanpa risiko *double booking*, mengelola akun pengguna, dan mengatur konfigurasi sistem.

---

## 2. Ruang Lingkup Fitur & Keputusan Re-Engineering

### A. Aktor Sistem (Hanya 2 Role: `buyer` & `admin`)
Kedua aktor **sama-sama memiliki fitur Login** di bawah guard `web` (Web) dan Laravel Sanctum (API):

| Aktor | Autentikasi | Hak Akses & Kemampuan |
| --- | --- | --- |
| **`buyer`** *(Pelanggan / Penyewa)* | Bisa **Register & Login** (`/register`, `/login`) | Menjelajah gedung & kamar, filter ketersediaan tanggal, melihat detail kamar, melakukan reservasi kamar, **menyimpan seluruh transaksi & booking di akunnya (`user_id`)**, melihat halaman **My Bookings (Riwayat Transaksi)**, membatalkan booking miliknya saat status masih `Pending`, serta mengecek status via kode booking. **Ditolak (`403 Forbidden`)** jika mengakses `/admin` atau `/api/admin/*`. |
| **`admin`** *(Pengelola PMS)* | Bisa **Login** (`/login`) | Akses penuh ke Panel Admin PMS (`/admin`): Executive Dashboard (KPI & Grafik Status), CRUD Gedung (`Buildings`), CRUD Kamar (`Rooms`), Manajemen Reservasi (`Reservations` + aksi cepat `Confirm` / `Check In`), Manajemen User (`admin` & `buyer`), serta Pengaturan Sistem (`Settings`). |

*(Pengunjung belum login tetap dapat membuka halaman publik `/`, `/rooms`, dan `/booking` untuk melihat katalog atau melacak kode booking, dan dapat login/register sebagai `buyer` untuk menyimpan transaksi ke riwayat akunnya.)*

### B. Fitur yang Dihapus (Scope Simplification)
Berdasarkan kesepakatan tim, 4 bagian berikut **dihapus secara sengaja** dari sistem untuk memfokuskan kualitas pada alur inti penyewaan (*Core Rental Flow*):
1. ❌ **Additional Service (Add-On Services)** — tidak ada tabel `additional_services` maupun pemilihan add-on saat booking.
2. ❌ **Seasonal Price (`Season`)** — tidak ada tabel `seasons` maupun tarif musiman; seluruh kamar menggunakan tarif flat per malam (`room_price × nights`, ditambah pajak opsional dari `Settings`).
3. ❌ **Availability Matrix** — tidak ada halaman kalender matriks 14 hari di admin. *(Catatan: pengecekan bentrok jadwal anti double-booking di backend tetap aktif 100% melalui `RoomAvailabilityService`.)*
4. ❌ **System Master (`Statuses`) di Panel Admin** — tidak ada menu/halaman CRUD `Statuses` (`/admin/statuses`) pada admin; 5 status siklus hidup reservasi (`Pending`, `Confirmed`, `Checked In`, `Completed`, `Cancelled`) ditetapkan melalui seeder internal sistem.

### C. Daftar Fitur Lengkap Sistem

#### Portal Publik & Buyer (`/`)
1. **Landing Page (`/`)**: Floating Liquid Glass Navbar, Hero Section, KPI properti, Floating Search Capsule (`Location`, `Check-In`, `Check-Out`, `Guests`), dan *Architectural Buildings Portfolio*.
2. **Eksplorasi Katalog Kamar (`/rooms`)**: Filter real-time berdasarkan pencarian teks, gedung, rentang tanggal, jumlah tamu, dan kategori (`All Rooms`, `Solo & Couple`, `Family & Suites`), badge ketersediaan tanggal (`Available` / `Full Booked`), serta **Modal Quick View** detail kamar. Kamar yang diset **Unavailable** oleh admin **disembunyikan sepenuhnya** dari seluruh halaman guest/buyer (tanpa label `Maintenance` atau info alasan).
3. **Autentikasi Terpadu (`/login`, `/register`, `/logout`)**: Satu halaman `/login` terpadu untuk **`buyer` dan `admin`** dengan pengalihan otomatis berdasarkan role (`admin` → `/admin`, `buyer` → `/my-bookings`), serta halaman pendaftaran akun baru (`/register`) dengan field **Nama, Email, Nomor HP, Password, dan Konfirmasi Password** (tanpa menampilkan kredensial demo di UI).
4. **Checkout Reservasi Instan (`/reserve`)**: Pemilihan kamar tersedia (`is_available = true`) & tanggal dengan validasi kapasitas & anti double-booking real-time, ringkasan harga transparan (*Sticky Price Summary*), penyimpanan ke database dengan `user_id` milik `buyer` (jika login), serta penerbitan **Booking Code** unik **5 karakter kombinasi huruf dan angka tanpa karakter spesial** (mis. `A7K9M`).
5. **Riwayat Transaksi Buyer (`/my-bookings`)**: Daftar seluruh booking yang pernah dibuat oleh `buyer` yang sedang login, detail struk, status real-time, dan aksi pembatalan mandiri untuk booking berstatus `Pending`.
6. **Self-Service Booking Lookup (`/booking`)**: Pengecekan status reservasi berdasarkan kode booking 5 karakter (`A7K9M`).

#### Panel Admin PMS (`/admin` — Khusus Role `admin`)
1. **Login Terpadu (`/login`, `/admin/login` redirect ke `/login`)**: Mengautentikasi akun `admin` langsung ke Executive Dashboard `/admin`.
2. **Executive Dashboard (`/admin`)**: 3 kartu KPI (*Active Buildings & Rooms*, *Active Reservations & Occupancy %*, *Gross Booking Revenue*), grafik batang solid distribusi status reservasi, dan daftar kedatangan/hunian aktif.
3. **Buildings Management (`/admin/buildings`)**: Tabel direktori gedung + Modal Liquid Glass Tambah/Edit Gedung (kode unik, kota, alamat, jumlah lantai, koordinat GPS, toggle publikasi).
4. **Rooms Management (`/admin/rooms`)**: Filter per gedung + Tabel kamar dengan *Inline Accordion Configuration* (gedung induk, nomor unik per gedung, judul suite, lantai, kapasitas tamu, harga dasar/malam, luas m², tipe tempat tidur, preset gambar, toggle `Bookable` / `Unavailable`).
5. **Reservations Management (`/admin/reservations`)**: Tabel daftar reservasi dengan filter status/pencarian, tombol aksi cepat (`Confirm`, `Check In`), *Inline Accordion Allocation & Billing Summary*, modal *New Reservation*, serta proteksi anti double-booking.
6. **Users & Roles (`/admin/users`)**: CRUD akun `admin` dan `buyer` dengan proteksi password aman saat edit (tidak menimpa `null`).
7. **System Settings (`/admin/settings`)**: Pengaturan global persisten (`brand_name`, `tagline`, `currency_symbol`, `tax_rate`, jam check-in/out default, email & telepon kontak).

---

## 3. Tech Stack & Arsitektur

| Layer | Teknologi |
| --- | --- |
| **Backend & Full-Stack Framework** | **100% Laravel 10** (PHP 8.2+, Blade, Controllers, Form Requests, API Resources, Policies) |
| **Interaktivitas UI** | **Livewire 3** (komponen reaktif untuk Guest Portal, Buyer Dashboard, & Admin PMS) |
| **Database** | **PostgreSQL 14+** (`DB_CONNECTION=pgsql`, transaksi ACID + `SELECT ... FOR UPDATE`, `ILIKE`) |
| **Autentikasi & RBAC** | **Laravel Session Auth** (Web) + **Laravel Sanctum** (API) + **Spatie Laravel Permission** (guard `web`, 2 role: `admin`, `buyer`) |
| **Styling & Asset Build** | **Tailwind CSS 3** + **Vite 5** + Google Fonts (`Plus Jakarta Sans`, `Space Mono`) + `Material Symbols Outlined` |
| **Testing** | **PHPUnit 10** (`tests/Unit`, `tests/Feature`) |

### Arsitektur Aplikasi (`Layered Modular Monolith`)
- **Presentation Layer**: `resources/views/` (Blade) + `app/Livewire/` (komponen interaktif) + `app/Http/Controllers/Api/` (REST API JSON).
- **Domain Service Layer (`app/Services/`)**:
  - `ReservationPricingService`: menghitung `nights × room_price` + pajak dari `Setting`.
  - `RoomAvailabilityService`: mengecek irisan tanggal (`existing_check_in < new_check_out AND existing_check_out > new_check_in`) dengan mengecualikan status `Cancelled`.
  - `ReservationBookingService`: menjalankan transaksi atomik (`DB::transaction` + `lockForUpdate()`), validasi kapasitas, validasi overlap, dan generate `booking_code`.
- **Authorization Layer**: `EnsureAdmin` middleware, `EnsureBuyer` / `auth` middleware, `BasePermissionPolicy` + model policies di `AuthServiceProvider`, serta `$fillable`/`$casts` eksplisit pada seluruh model (tanpa `Model::unguard()`).

---

## 4. Struktur Direktori Project

```text
renting-buildings-rooms-management-system/
├── app/
│   ├── Console/                # Artisan commands & scheduler kernel
│   ├── Exceptions/             # Global exception handler
│   ├── Http/
│   │   ├── Controllers/        # Web & REST API controllers (termasuk Api/* sesuai API_CONTRACT.md)
│   │   ├── Middleware/         # Auth, EnsureAdmin, & middleware aplikasi
│   │   └── Kernel.php
│   ├── Models/                 # Eloquent models (User.php, serta model domain pada Issue #1+)
│   └── Providers/              # AppServiceProvider, AuthServiceProvider, RouteServiceProvider
├── bootstrap/                  # Bootstrap framework & cache autoload
├── config/                     # Konfigurasi Laravel (app, auth, database, sanctum, dll.)
├── database/
│   ├── factories/              # Model factories untuk testing
│   ├── migrations/             # Skema migrasi PostgreSQL
│   └── seeders/                # Seeder data awal & role/permission
├── docs/
│   ├── API_CONTRACT.md         # Kontrak lengkap REST API (/api/*)
│   └── ISSUES.md               # Daftar 12 issues, tasks, & acceptance criteria
├── public/
│   ├── images/                 # Aset gambar statis properti & logo Blue Rent
│   └── index.php               # Entry point aplikasi web
├── resources/
│   ├── css/app.css             # Entry CSS Tailwind
│   ├── js/app.js               # Entry JS Vite
│   └── views/                  # Blade templates (Guest, Auth, Buyer, & Admin PMS)
├── routes/
│   ├── api.php                 # Endpoint REST API (Laravel Sanctum)
│   ├── web.php                 # Rute Web (Guest Portal, Auth, Buyer, Admin PMS)
│   ├── channels.php
│   └── console.php
├── storage/                    # File lokal, log, session, & compiled views
├── tests/
│   ├── Feature/                # Feature & API tests
│   └── Unit/                   # Unit tests
├── ui-reference/               # Prototipe HTML interaktif (13 halaman + assets/) sebagai acuan UI
│   ├── assets/                 # CSS offline & skrip interaksi prototipe
│   ├── index.html              # Landing Page
│   ├── rooms.html              # Katalog Kamar + Quick View Modal
│   ├── reserve.html            # Checkout & Confirmation Receipt
│   ├── booking.html            # Transaction Filter / Booking Lookup (kode 5 karakter)
│   ├── login.html              # Login Terpadu (Buyer & Admin)
│   ├── register.html           # Register Akun Buyer
│   ├── my-bookings.html        # Riwayat Transaksi Buyer
│   ├── admin-dashboard.html    # Admin Executive Dashboard
│   ├── admin-reservations.html # Manajemen Reservasi Admin
│   ├── admin-buildings.html    # Manajemen Gedung Admin
│   ├── admin-rooms.html        # Manajemen Kamar Admin
│   ├── admin-users.html        # Manajemen Users & Roles Admin
│   └── admin-settings.html     # Pengaturan Sistem Admin
├── .env.example                # Template konfigurasi environment PostgreSQL
├── .gitignore
├── artisan                     # CLI Laravel
├── composer.json               # Dependensi PHP (Laravel 10, Sanctum, Livewire 3, Spatie Permission)
├── package.json                # Dependensi Frontend (Vite 5, Tailwind CSS 3, PostCSS, Autoprefixer)
├── phpunit.xml                 # Konfigurasi PHPUnit (SQLite :memory: untuk test suite)
├── postcss.config.js
├── README.md                   # Dokumentasi utama repositori
├── tailwind.config.js
└── vite.config.js
```

> **Catatan Arsitektur Lanjutan:** Folder `app/Livewire/`, `app/Services/`, dan `app/Policies/` ditambahkan bertahap saat tim mengerjakan Issue `#1` s/d `#12` sesuai [docs/ISSUES.md](docs/ISSUES.md).

---

## 5. Pedoman UI & Aturan untuk AI Agent

Setiap kontributor maupun AI Agent yang mengubah tampilan **WAJIB mematuhi aturan desain berikut** (mengacu pada prototipe di `ui-reference/`):
1. **ZERO GRADIENTS**: Dilarang keras memakai `linear-gradient`, `radial-gradient`, `conic-gradient`, atau `bg-gradient-*` di mana pun.
2. **Palet Warna Solid Ketat (±1 Tingkat)**:
   - Deep Navy: `#05223B` (`navy-dark`) · `#083358` (`navy-base`) · `#0B3E6B` (`navy-light`)
   - Ocean Blue: `#0C375C` (`ocean-dark`) · `#0F4471` (`ocean-base`) · `#155387` (`ocean-light`)
   - Coral Red: `#D92B2B` (`coral-dark`) · `#FC3C3C` (`coral-base`) · `#FD5E5E` (`coral-light`)
   - Off-White: `#E8E8E8` (`offwhite-dark`) · `#F6F6F6` (`offwhite-base`) · `#FFFFFF` (`offwhite-light`)
3. **Liquid Glass Effect**: Gunakan permukaan translusen solid (`bg-offwhite-light/80 backdrop-blur-xl`), border solid tipis (`border-offwhite-dark` / `border-offwhite-light`), *inset highlight*, dan lingkaran ambient solid ber-blur di belakang kanvas.
4. **Dilarang Menambah Fitur di Luar Scope**: Jangan membuat ulang `AdditionalService`, `Season`, `RoomAvailabilityMatrix`, halaman System Master `Statuses` di admin, maupun role `manager`/`receptionist`.
5. **Kamar Unavailable & Booking Code**: Kamar dengan `is_available = false` wajib di-*hide* dari seluruh tampilan guest/buyer (tanpa label `Maintenance`), dan `booking_code` wajib berupa 5 karakter kombinasi huruf dan angka tanpa karakter spesial (mis. `A7K9M`).

---

## 6. Cara Menjalankan Aplikasi (PostgreSQL)

### Prasyarat
- PHP `>= 8.2` dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`, `intl`, `bcmath` aktif di `php.ini`.
- Composer `>= 2.6`
- Node.js `>= 20` & npm
- PostgreSQL `>= 14` (buat database kosong bernama `blue_rent`)

### Langkah Instalasi
```bash
# 1. Masuk ke folder project
cd renting-buildings-rooms-management-system

# 2. Install dependensi PHP & Frontend
composer install
npm install

# 3. Salin environment & generate APP_KEY
cp .env.example .env
php artisan key:generate
```

### Konfigurasi `.env` untuk PostgreSQL
```env
APP_NAME="Blue Rent"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=blue_rent
DB_USERNAME=postgres
DB_PASSWORD=your_postgres_password
```

### Migrasi, Seeder, Build Asset, & Jalankan Server
```bash
# 4. Jalankan migrasi & seeder data awal
php artisan migrate:fresh --seed

# 5. Build asset Tailwind & Vite
npm run build

# 6. Jalankan server pengembangan Laravel
php artisan serve
```

### Menjalankan Pengujian Otomatis
```bash
php artisan test
```

---

## 7. Akun Demo Default (Seeder)

| Role | Email | Password | Akses |
| --- | --- | --- | --- |
| **Admin** | `admin@bluerent.test` | `password` | Panel Admin PMS (`/admin`) & Portal Publik (`/`) |
| **Buyer** | `buyer@bluerent.test` | `password` | Portal Publik (`/`), Checkout (`/reserve`), & Riwayat Booking (`/my-bookings`). Akses `/admin` ditolak (`403`). |

---

## 8. Dokumen Pendukung Repositori

- **Daftar Issues, Task, & Acceptance Criteria**: [docs/ISSUES.md](docs/ISSUES.md)
- **Kontrak REST API Lengkap**: [docs/API_CONTRACT.md](docs/API_CONTRACT.md)
