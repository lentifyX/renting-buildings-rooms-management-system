# Blue Rent — Smart Building & Room Rental Management System

**Blue Rent** adalah aplikasi web manajemen penyewaan gedung dan kamar berbasis **100% Full-Stack Laravel** dengan database **PostgreSQL**, yang merupakan hasil *re-engineering* dari sistem lama (`unrebuild/renting-buildings-rooms-management-system`).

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

## 5. Cara Menjalankan Aplikasi (PostgreSQL)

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

## 6. Akun Demo Default (Seeder)

| Role | Email | Password | Akses |
| --- | --- | --- | --- |
| **Admin** | `admin@bluerent.test` | `password` | Panel Admin PMS (`/admin`) & Portal Publik (`/`) |
| **Buyer** | `buyer@bluerent.test` | `password` | Portal Publik (`/`), Checkout (`/reserve`), & Riwayat Booking (`/my-bookings`). Akses `/admin` ditolak (`403`). |

---

## 7. Ringkasan Pembagian Per Fitur (4 Anggota — 12 Issues)

> **Catatan Alur Kerja Paralel:** **Issue #1** (skema database, models, seeder) dan kerangka awal Design System + layout dasar (`tailwind.config.js`, `app.css`, `layouts/guest.blade.php`, `layouts/admin.blade.php` pada **Issue #10**) dikerjakan/disepakati di awal agar seluruh anggota bisa langsung membangun dan mendemokan fitur masing-masing secara paralel.

| Anggota | Nama/PIC | Fitur End-to-End yang Dipegang & Didemokan | Issue | Ukuran |
| :--- | :---: | :--- | :---: | :---: |
| **Anggota 1** | Krisna | **Fondasi DB, Autentikasi Terpadu, Users & Settings:** Skema PostgreSQL & Seeder, `/login` + `/register` + RBAC, Admin `/admin/users` & `/admin/settings` | `#1`, `#2`, `#3` | `2 M, 1 S` |
| **Anggota 2** | Dafa | **Katalog Properti (Admin & Publik):** Admin `/admin/buildings` (tanpa Statuses), Admin `/admin/rooms`, Katalog Publik `/rooms` (`ShowRooms` + *Quick View*) | `#4`, `#5`, `#6` | `2 M, 1 S` |
| **Anggota 3** | Valent |**Mesin Transaksi & Riwayat Booking:** Pricing & Anti Double-Booking Engine, Checkout `/reserve` + Lookup `/booking`, Riwayat Buyer `/my-bookings` | `#7`, `#8`, `#9` | `2 M, 1 S` |
| **Anggota 4** | Yusuf  | **Design System, Landing, & Operasional Admin:** Liquid Glass Theme & Landing `/`, Admin `/admin/reservations`, Executive Dashboard `/admin` | `#10`, `#11`, `#12` | `2 M, 1 S` |

---

## Anggota 1 — Fitur Fondasi DB, Autentikasi Terpadu, Users & Settings

### Issue #1 — Skema Database PostgreSQL, Models, & Seeder Awal *(Fondasi Bersama)*
- **Assignee**: `Anggota 1`
- **Labels**: `database`, `postgresql`, `security`, `size: M`
- **Konteks**: Sistem lama memakai MySQL dengan migrasi tambalan, kolom bertipe salah (`people_number` string, `description` varchar 255, harga `unsignedFloat`), tabel tak terpakai (`seasons`, `additional_services`, `user_levels`), dan `Model::unguard()` global.
- **Tasks**:
  - [ ] Konfigurasikan `.env.example` dan `config/database.php` untuk default **PostgreSQL (`pgsql`, port `5432`)**.
  - [ ] Pastikan migrasi hanya membuat tabel inti: `users` (mencakup kolom `phone`), `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `statuses`, `buildings`, `rooms` (unique `(building_id, number)`, `people_number` & `floor` integer, `room_price` `decimal(10,2)`, `description` `text`), `reservations` (`booking_code` unique, `user_id` nullable nullOnDelete FK ke `users.id`, `guests_count`, `check_in_date`, `check_out_date`, `check_in_time`, `nights`, `base_amount`, `price` `decimal(10,2)`, `notes`, serta index `(room_id, check_in_date, check_out_date)`), `settings`, dan tabel Spatie RBAC (`roles`, `permissions`, `model_has_*`, `role_has_permissions`).
  - [ ] Hapus `Model::unguard()` di `AppServiceProvider` dan definisikan `$fillable` + `$casts` eksplisit pada seluruh model (`User`, `Building`, `Room`, `Status`, `Reservation`, `Setting`).
  - [ ] Buat `RolesPermissionsSeeder` (hanya 2 role guard `web`: `admin` dan `buyer`) dan `DatabaseSeeder` idempoten (5 status internal standar, akun demo admin & buyer, `settings` default, 3 gedung, 6 kamar, dan 4 contoh reservasi berkode 5 karakter).
- **Acceptance Criteria (AC)**:
  - [ ] `php artisan migrate:fresh --seed` berjalan bersih dan idempoten pada PostgreSQL tanpa error duplikat.
  - [ ] Tidak ada tabel `seasons`, `rooms_seasons`, `additional_services`, `rooms_additional_services`, `reservation_additional_services`, maupun `user_levels`.
  - [ ] Tidak ada `Model::unguard()` di seluruh codebase dan setiap model hanya menerima mass-assignment sesuai `$fillable`.
- **Skenario Demo**: Menjalankan `php artisan migrate:fresh --seed`, menjelaskan relasi tabel di PostgreSQL (khususnya `user_id` pada `reservations` dan unique `(building_id, number)` pada `rooms`), serta proteksi `$fillable` pada model.

---

### Issue #2 — Autentikasi Terpadu (`/login`, `/register`, `/logout`), RBAC, & Auth API
- **Assignee**: `Anggota 1`
- **Labels**: `auth`, `security`, `api`, `size: M`
- **Konteks**: Kedua aktor (`buyer` dan `admin`) harus bisa login melalui **1 halaman login terpadu** (`/login`) maupun REST API (Sanctum). `buyer` dapat mendaftar akun baru dan diarahkan ke riwayat bookingnya, namun wajib diblokir dari area admin.
- **Tasks**:
  - [ ] Bangun **1 halaman Login terpadu** (`/login`, serta redirect `/admin/login` → `/login`) dan `/logout`, tanpa menampilkan teks atau email akun tester di UI.
  - [ ] Bangun halaman Register (`/register`) dengan 5 field: **Nama Lengkap (`name`)**, **Email (`email`)**, **Nomor HP (`phone`)**, **Password (`password`)**, dan **Konfirmasi Password (`password_confirmation`)** yang otomatis menetapkan role `buyer`.
  - [ ] Terapkan `EnsureAdmin` middleware (`admin`), redirect pintar setelah login (`admin` → `/admin`, `buyer` → `/my-bookings`), serta daftarkan `BasePermissionPolicy` dan seluruh model policy di `AuthServiceProvider`.
  - [ ] Implementasikan endpoint REST API Auth sesuai `docs/API_CONTRACT.md`: `POST /api/auth/register` (menyertakan `phone`), `POST /api/auth/login`, `POST /api/auth/logout`, dan `GET /api/auth/me` menggunakan **Laravel Sanctum**.
- **Acceptance Criteria (AC)**:
  - [ ] Pengunjung dapat mendaftar lewat `/register` atau `POST /api/auth/register` dan otomatis mendapat role `buyer` beserta `phone` tersimpan.
  - [ ] Akun `buyer` berhasil login lewat `/login` dan diarahkan ke `/my-bookings`, serta mendapat `403 Forbidden` saat mengakses `/admin/*` atau `/api/admin/*`.
  - [ ] Akun `admin` berhasil login lewat `/login` yang sama dan langsung diarahkan ke Dashboard Admin (`/admin`).
  - [ ] Request tanpa login ke `/admin` diarahkan ke `/login`, dan request tanpa token ke API terproteksi mengembalikan `401 Unauthorized`.
- **Skenario Demo**: Daftar akun baru di `/register` → login sebagai penyewa lewat `/login` → coba akses `/admin` (ditolak `403`) → logout → login sebagai `admin` di halaman `/login` yang sama dan masuk ke Dashboard Admin.

---

### Issue #3 — Manajemen Users (`admin` & `buyer`) & System Settings Persisten (Web + API)
- **Assignee**: `Anggota 1`
- **Labels**: `feature`, `admin`, `api`, `size: S`
- **Konteks**: `UserResource` di `unrebuild` menimpa password menjadi `null` saat edit dan `Settings` berupa halaman kosong.
- **Tasks**:
  - [ ] Bangun komponen Livewire `Admin\UsersManager` (`/admin/users`) sesuai `ui-reference/admin-users.html` untuk CRUD akun `admin`/`buyer` beserta kolom `phone`, validasi email unik `ignoreRecord`, dan password opsional saat edit.
  - [ ] Bangun komponen Livewire `Admin\SettingsManager` (`/admin/settings`) sesuai `ui-reference/admin-settings.html` untuk mengelola `brand_name`, `tagline`, `currency_symbol`, `tax_rate`, `default_check_in_time`, `default_check_out_time`, `contact_email`, dan `contact_phone`.
  - [ ] Implementasikan endpoint API: `GET/POST/PUT/DELETE /api/admin/users`, `GET /api/settings/public`, dan `GET/PUT /api/admin/settings`.
- **Acceptance Criteria (AC)**:
  - [ ] Admin dapat membuat, mengedit (tanpa menghapus password lama jika dikosongkan), mengubah role (`admin`/`buyer`), dan menghapus user selain akunnya sendiri.
  - [ ] Perubahan di `/admin/settings` atau `PUT /api/admin/settings` tersimpan ke tabel `settings`, membersihkan cache, dan langsung tampil di portal publik.
- **Skenario Demo**: Mengedit akun di `/admin/users` tanpa mengisi ulang password, lalu mengubah `brand_name` / `tax_rate` di `/admin/settings` dan me-refresh portal publik untuk membuktikan perubahan langsung aktif.

---

## Anggota 2 — Fitur Katalog Properti (Admin & Publik)

### Issue #4 — Manajemen Gedung Admin (`Buildings`) & Penghapusan System Master `Statuses`
- **Assignee**: `Anggota 2`
- **Labels**: `feature`, `admin`, `api`, `size: S`
- **Konteks**: Gedung di `unrebuild` tidak memiliki kode unik, kota, alamat, jumlah lantai, maupun status publikasi; selain itu bagian System Master (`Statuses`) pada panel admin dihapus karena status siklus reservasi dikelola secara internal via seeder.
- **Tasks**:
  - [ ] Bangun `Admin\BuildingsManager` (`/admin/buildings`) sesuai `ui-reference/admin-buildings.html` (tabel direktori + modal Liquid Glass Tambah/Edit Gedung, kode unik `number`, kota, alamat, jumlah lantai, koordinat GPS, toggle publikasi `is_active`, pencarian `ILIKE`).
  - [ ] Pastikan menu *System Masters* (`Statuses`), rute `/admin/statuses`, serta endpoint `/api/admin/statuses` tidak ada di aplikasi (tabel `statuses` tetap dipertahankan sebagai referensi internal reservasi).
  - [ ] Implementasikan endpoint API: `GET /api/buildings` dan `GET/POST/PUT/DELETE /api/admin/buildings`.
- **Acceptance Criteria (AC)**:
  - [ ] Validasi menolak duplikat kode gedung (`number`), `floors_count < 1`, atau koordinat lat/lng di luar batas (`-90..90`, `-180..180`).
  - [ ] Pencarian gedung di PostgreSQL bersifat case-insensitive (`ILIKE`).
  - [ ] Tidak ada menu `Statuses` di sidebar admin, dan akses ke `/admin/statuses` mengembalikan `404`.
- **Skenario Demo**: Menambah dan mengedit gedung di `/admin/buildings`, menguji pencarian `ILIKE`, dan menunjukkan bahwa halaman/menu `Statuses` sudah dihilangkan dari panel Admin.

---

### Issue #5 — Manajemen Kamar Admin (`Rooms`) dengan Inline Accordion & Visibility Control
- **Assignee**: `Anggota 2`
- **Labels**: `feature`, `admin`, `api`, `size: M`
- **Konteks**: `RoomResource` di `unrebuild` punya import mati, tidak ada keunikan nomor per gedung, dan deskripsi terbatas 255 karakter. Relasi `Season` & `AdditionalService` tidak lagi digunakan.
- **Tasks**:
  - [ ] Bangun `Admin\RoomsManager` (`/admin/rooms`) sesuai `ui-reference/admin-rooms.html` (filter pil gedung, pencarian `ILIKE`, panel `Add New Room`, dan *Inline Accordion Room Configuration*).
  - [ ] Terapkan validasi keunikan komposit `(building_id, number)`, kapasitas tamu integer `>= 1`, tarif malam `>= 1`, deskripsi panjang (`text`), dan toggle `is_available` (`Bookable` / `Unavailable`).
  - [ ] Implementasikan endpoint API Admin: `GET/POST/PUT/DELETE /api/admin/rooms`.
- **Acceptance Criteria (AC)**:
  - [ ] Admin dapat menambah, mengedit lewat accordion, toggle status `is_available` (`Bookable`/`Unavailable`), dan menghapus kamar tanpa error.
  - [ ] Sistem menolak pembuatan dua kamar dengan `number` sama pada `building_id` yang sama (`422`).
- **Skenario Demo**: Menambah unit kamar baru di `/admin/rooms`, mengedit harga kamar lewat *Inline Accordion*, dan mematikan toggle `Publish to Guest Portal` (`Unavailable`) untuk salah satu kamar.

---

### Issue #6 — Portal Katalog Kamar Publik (`/rooms` `ShowRooms` + *Quick View*) & Public Rooms API
- **Assignee**: `Anggota 2`
- **Labels**: `feature`, `livewire`, `api`, `size: M`
- **Konteks**: Halaman katalog harus menampilkan kamar secara real-time dengan filter tanggal nyata serta **menyembunyikan total kamar `Unavailable`** agar tamu tidak melihat label `Maintenance` maupun detail kamar yang sedang dinonaktifkan.
- **Tasks**:
  - [ ] Bangun `ShowRooms` (`/rooms`) sesuai `ui-reference/rooms.html`: filter real-time pencarian teks (`ILIKE`), gedung, rentang tanggal check-in/out, kapasitas tamu, chip kategori (`All Rooms`, `Solo & Couple`, `Family & Suites`), badge ketersediaan tanggal (`Available` / `Full Booked`), modal *Quick View*, dan tombol `Reserve`.
  - [ ] Terapkan filter wajib `where('is_available', true)` + gedung `is_active = true` pada query daftar kamar, *Quick View*, daftar kamar sejenis di modal, dan endpoint `GET /api/rooms` & `GET /api/rooms/{id}` (**tanpa badge `Maintenance`**).
  - [ ] Implementasikan endpoint `GET /api/rooms` (termasuk `is_available_for_dates` saat `check_in` dan `check_out` dikirim) dan `GET /api/rooms/{id}`.
- **Acceptance Criteria (AC)**:
  - [ ] Kamar dengan `is_available = false` **disembunyikan sepenuhnya** dari `/rooms` maupun `/` (tanpa label `Maintenance`), dan `GET /api/rooms/{id}` mengembalikan `404`.
  - [ ] Klik `Reserve` langsung mengarahkan ke `/reserve` dengan parameter `room`, `check_in`, `check_out`, dan `guests`.
- **Skenario Demo**: Menguji filter gedung/kategori dan modal *Quick View* di `/rooms`, lalu membuktikan kamar yang di-set `Unavailable` di Admin langsung hilang dari daftar katalog publik `/rooms`.

---

## Anggota 3 — Fitur Mesin Transaksi & Riwayat Booking

### Issue #7 — Flat Pricing Engine & Engine Anti Double-Booking (`Pricing`, `Availability`, & `BookingService`)
- **Assignee**: `Anggota 3`
- **Labels**: `backend`, `critical`, `postgresql`, `size: M`
- **Konteks**: `unrebuild` tidak memiliki perhitungan tarif terpusat, tidak mencegah bentrok jadwal, dan belum menyimpan transaksi reservasi publik maupun kode booking ringkas.
- **Tasks**:
  - [ ] Implementasikan `ReservationPricingService::calculate(Room $room, $checkIn, $checkOut)` (tarif flat `nights × room_price` + pajak opsional dari `Settings`, tanpa seasonal/add-on) beserta endpoint `POST /api/reservations/quote`.
  - [ ] Implementasikan `RoomAvailabilityService::isAvailable()` dan `unavailableRoomIds()` menggunakan `whereDate` yang kompatibel dengan PostgreSQL, mengecualikan status `Cancelled`, dan mengizinkan check-in di hari check-out reservasi lain.
  - [ ] Implementasikan `ReservationBookingService::createReservation()` dalam `DB::transaction` + `lockForUpdate()` untuk validasi `is_available`, kapasitas `guests_count <= people_number`, anti-overlap, kalkulasi harga, generasi `booking_code` unik **5 karakter kombinasi huruf kapital & angka tanpa karakter spesial** (`^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$`, mis. `A7K9M`), penautan otomatis `user_id` jika login, dan method `cancelByBuyer()`.
- **Acceptance Criteria (AC)**:
  - [ ] Permintaan booking yang bertumpuk tanggal pada kamar sama ditolak (`422` / `ValidationException`), sedangkan check-in di hari check-out reservasi lain diizinkan.
  - [ ] Setiap `booking_code` selalu tepat 5 karakter alfanumerik (kombinasi huruf kapital & angka, tanpa tanda hubung/simbol).
  - [ ] Hanya pemilik booking (`user_id === auth()->id()`) dengan status `Pending` yang diizinkan membatalkan lewat `cancelByBuyer()`.
- **Skenario Demo**: Menunjukkan kalkulasi tarif flat (`quote`), menguji percobaan booking bentrok tanggal (ditolak sistem), serta uji same-day checkout/check-in hingga terbit kode booking 5 karakter.

---

### Issue #8 — Checkout Reservasi (`ReservePage` `/reserve`) & Pelacakan Kode (`BookingLookup` `/booking`)
- **Assignee**: `Anggota 3`
- **Labels**: `livewire`, `feature`, `api`, `size: M`
- **Konteks**: `ReservePage` di `unrebuild` crash dan tidak menyimpan ke database; halaman checkout baru harus bebas label `NO HIDDEN FEES` dan halaman pelacakan `/booking` hanya memakai input kode booking 5 karakter tanpa form email.
- **Tasks**:
  - [ ] Bangun `ReservePage` (`/reserve`) sesuai `ui-reference/reserve.html`: pilihan kamar tersedia (`is_available = true`), rentang tanggal, prefill otomatis `guest_name`, `guest_email`, `guest_phone` jika user sedang login, sticky *Price Summary* real-time (**tanpa badge `NO HIDDEN FEES`**), dan kartu struk konfirmasi berkode 5 karakter.
  - [ ] Pastikan akses `/reserve?room=ID` untuk kamar dengan `is_available = false` tetap menyembunyikan kamar tersebut dan mencegah pemesanan.
  - [ ] Bangun `BookingLookup` (`/booking`) sesuai `ui-reference/booking.html` (**hanya input `bookingCode` 5 karakter `size:5`, `alpha_num:ascii`, tanpa form email**).
  - [ ] Implementasikan endpoint `POST /api/reservations` dan `GET /api/reservations/lookup/{bookingCode}`.
- **Acceptance Criteria (AC)**:
  - [ ] `/reserve` tidak menampilkan label `NO HIDDEN FEES` dan menolak tanggal bentrok maupun kapasitas berlebih.
  - [ ] `/booking` tidak memiliki input email dan dapat melacak reservasi dengan kode 5 karakter (case-insensitive).
- **Skenario Demo**: Melakukan checkout pemesanan kamar di `/reserve` sampai muncul struk kode 5 karakter, lalu melacak kode tersebut di `/booking`.

---

### Issue #9 — Riwayat Transaksi Buyer (`MyBookings` `/my-bookings`) & Buyer API
- **Assignee**: `Anggota 3`
- **Labels**: `feature`, `livewire`, `api`, `size: S`
- **Konteks**: Aktor `buyer` yang login membutuhkan halaman khusus untuk menyimpan dan memantau seluruh transaksi booking miliknya secara persisten serta membatalkan booking `Pending`.
- **Tasks**:
  - [x] Bangun halaman `/my-bookings` (`middleware auth`) dan Livewire `Buyer\MyBookings` sesuai `ui-reference/my-bookings.html` (header profil bersih tanpa label/badge `buyer` berulang, filter status, daftar booking milik `auth()->id()`, link struk ke `/booking?code=...`).
  - [x] Sediakan tombol `Cancel` mandiri yang hanya aktif jika status reservasi masih `Pending`, memanggil `ReservationBookingService::cancelByBuyer()`.
  - [x] Implementasikan endpoint API Buyer: `GET /api/buyer/reservations`, `GET /api/buyer/reservations/{bookingCode}`, dan `PATCH /api/buyer/reservations/{bookingCode}/cancel`.
- **Acceptance Criteria (AC)**:
  - [x] Booking yang dibuat saat login otomatis masuk ke daftar `/my-bookings` dan `GET /api/buyer/reservations`.
  - [x] `buyer` dapat membatalkan reservasi `Pending` miliknya sendiri, namun mendapat `403` untuk booking milik user lain atau `422` jika status sudah bukan `Pending`.
- **Skenario Demo**: Login sebagai penyewa, buka `/my-bookings` melihat daftar transaksi tersimpan, filter berdasarkan status, lalu batalkan satu booking `Pending` dan tunjukkan statusnya berubah `Cancelled`.

---

## Anggota 4 — Fitur Design System, Landing Page, & Operasional Admin

### Issue #10 — Design System Liquid Glass (0% Gradient), Navbar Adaptif, & Landing Page (`/`)
- **Assignee**: `Anggota 4`
- **Labels**: `ui/ux`, `frontend`, `size: M`
- **Konteks**: `index.blade.php` pada `unrebuild` memiliki typo (`ٌBlue Rent`), link mati `#`, kelas tak terdefinisi, dan belum mengadopsi sistem desain *Liquid Glass solid color*. *(Catatan: token Tailwind & kerangka layout `guest`/`admin` disiapkan sejak awal agar dipakai seragam oleh semua anggota.)*
- **Tasks**:
  - [ ] Terapkan token Tailwind & CSS dari `ui-reference/assets/app.css` di `tailwind.config.js` dan `resources/css/app.css` (`navy-base`, `ocean-base`, `coral-base`, `offwhite-base` ±1 tingkat, `Plus Jakarta Sans`, `Space Mono`, `Material Symbols Outlined`, **nol gradient**).
  - [ ] Bangun `layouts/guest.blade.php` (floating glass navbar adaptif: tombol `Login` & `Register` saat belum login; `My Bookings` + nama akun + `Logout` saat login penyewa; `Admin PMS` + `Logout` saat login admin; serta menu mobile) dan `layouts/admin.blade.php` (sidebar 260px tanpa *System Masters*).
  - [ ] Bangun Landing Page `/` (`index.blade.php`) sesuai `ui-reference/index.html` (Hero, 3 kartu metrik properti, Floating Search Capsule mengarah ke `/rooms`, *Architectural Buildings Portfolio*, dan pratinjau kamar unggulan).
- **Acceptance Criteria (AC)**:
  - [ ] Nol penggunaan CSS gradient (`bg-gradient-*`, `linear-gradient`, dll.) di seluruh file Blade dan CSS, dan `npm run build` berjalan sukses tanpa error.
  - [ ] Seluruh tautan navigasi, Search Capsule, tombol filter gedung, dan menu mobile berfungsi penuh.
- **Skenario Demo**: Menampilkan halaman `/` di ukuran desktop dan mobile, menguji Search Capsule & klik `Details` gedung menuju `/rooms`, serta menunjukkan adaptasi navbar saat belum login vs sudah login.

---

### Issue #11 — Manajemen Reservasi Admin (`ReservationsManager` `/admin/reservations`) & Admin API
- **Assignee**: `Anggota 4`
- **Labels**: `bug`, `admin`, `api`, `size: M`
- **Konteks**: `ReservationResource` di `unrebuild` error SQL karena kapitalisasi `'Date'` vs kolom `date` dan tidak memiliki alokasi cepat maupun validasi bentrok.
- **Tasks**:
  - [ ] Bangun `Admin\ReservationsManager` (`/admin/reservations`) sesuai `ui-reference/admin-reservations.html`: filter pil status, pencarian `ILIKE` (kode booking 5 karakter, nama tamu, nomor kamar), *Inline Accordion Allocation & Billing Summary* (hitung harga otomatis & validasi anti-overlap dengan mengabaikan record yang sedang diedit), modal *New Reservation*, serta tombol aksi cepat `Confirm` dan `Check In`.
  - [ ] Implementasikan endpoint API Admin: `GET /api/admin/reservations`, `POST /api/admin/reservations`, `GET /api/admin/reservations/{id}`, `PUT /api/admin/reservations/{id}`, `PATCH /api/admin/reservations/{id}/status`, dan `DELETE /api/admin/reservations/{id}`.
- **Acceptance Criteria (AC)**:
  - [ ] Admin dapat membuat, mencari, mengedit lewat accordion, mengubah status cepat (`Confirm` / `Check In`), dan menghapus reservasi tanpa error SQL.
  - [ ] Perubahan kamar atau tanggal otomatis menghitung ulang total biaya dan menolak bentrok jadwal.
- **Skenario Demo**: Membuka `/admin/reservations`, memfilter status `Pending`, menekan tombol cepat `Confirm` / `Check In`, lalu membuka accordion `Details` untuk mengedit tanggal atau kamar tamu.

---

### Issue #12 — Executive Dashboard Admin (`/admin`) & Dashboard API
- **Assignee**: `Anggota 4`
- **Labels**: `feature`, `admin`, `api`, `size: S`
- **Konteks**: Widget `Stats` pada `unrebuild` mengembalikan array kosong `[]` dan panel admin lama belum menampilkan ringkasan operasional yang terpadu.
- **Tasks**:
  - [ ] Bangun `AdminDashboardController` dan view `/admin` (`admin/dashboard.blade.php`) sesuai `ui-reference/admin-dashboard.html`: 3 kartu KPI (*Active Buildings & Rooms*, *Active Reservations & Occupancy %*, *Gross Booking Revenue*), grafik batang solid per status (tanpa gradient), dan daftar *Upcoming Arrivals & Active Stays*.
  - [ ] Implementasikan `GET /api/admin/dashboard` yang mengembalikan seluruh metrik KPI, distribusi per status, dan daftar reservasi terbaru.
- **Acceptance Criteria (AC)**:
  - [ ] Seluruh angka KPI, persentase okupansi, dan tinggi batang grafik berasal dari query PostgreSQL secara real-time (mengecualikan status `Cancelled` dari revenue & okupansi).
  - [ ] `GET /api/admin/dashboard` dan `/admin` mengembalikan HTTP `200` untuk `admin` dan `403` untuk `buyer`.
- **Skenario Demo**: Menjelaskan 3 KPI dan grafik batang distribusi status di `/admin`, lalu membuktikan angkanya berubah secara real-time saat ada reservasi baru atau pembatalan.

---

## 8. Dokumen Pendukung Repositori

- **Daftar Issues, Task, & Acceptance Criteria**: [docs/ISSUES.md](docs/ISSUES.md)
- **Kontrak REST API Lengkap**: [docs/API_CONTRACT.md](docs/API_CONTRACT.md)

--- 
# Lampiran:  Tabel Perbandingan Before and After Re-Engineering

## 1. Batasan Perubahan UI & Keutuhan Fitur (UI Overhaul Tanpa Menghilangkan Fitur Inti)

Meskipun UI dan stack back-office dirombak secara menyeluruh (dari *Flowbite/Tailwind generik + Filament 3 Amber* menjadi **Custom Full-Stack Blade + Livewire 3 + Tailwind CSS 3 Liquid Glass** dengan palet solid `#083358`, `#0F4471`, `#FC3C3C`, `#F6F6F6` dan **0% CSS gradient**), seluruh fitur utama dari `unrebuild` **tetap dipertahankan dan bahkan diperbaiki dari kondisi rusak menjadi fungsional penuh**:

| Area / Fitur | Kondisi di `unrebuild` | Kondisi di `final-project` | Justifikasi Perubahan |
| :--- | :--- | :--- | :--- |
| **Landing Page (`/`)** | `index.blade.php` berisi typo merek (`ٌBlue Rent`), link mati `href="#"`, tombol dengan kelas `bg-primary-700` tak terdefinisi, dan toggle mobile Flowbite tanpa library JS. | `resources/views/index.blade.php` + `layouts/guest.blade.php` menampilkan KPI properti real-time (*Active Buildings*, *Ready Suites*, *Starting Rate*), Floating Search Capsule ke `/rooms`, portofolio gedung aktif, dan navbar adaptif (Guest / `buyer` / `admin`). | Menghilangkan *dead links* dan komponen statis rusak serta memberi alur pencarian langsung berbasis ketersediaan nyata. |
| **Katalog Kamar Publik (`/rooms`)** | `ShowRooms.php` hanya memanggil `Room::all()`, memakai 1 gambar statis, tanpa filter, dan tombol `Reserve` mati (`href="#"`). | `app/Livewire/ShowRooms.php` mendukung filter real-time (*search*, gedung, rentang tanggal `check_in`/`check_out`, jumlah tamu, kategori `Solo & Couple`/`Family & Suites`), badge `Available`/`Full Booked`, *Quick View Modal*, dan tombol `Reserve` terhubung ke `/reserve`. | Mengubah daftar statis menjadi mesin pencarian ketersediaan tanggal nyata tanpa menampilkan unit yang dinonaktifkan admin (`is_available = false`). |
| **Form Reservasi (`/reserve`)** | `ReservePage.php` crash saat submit (properti `$date`, `$time`, `$guests` tidak dideklarasikan), tidak ada pilihan kamar, tidak ada kalkulasi harga, dan tidak menyimpan ke DB. | `app/Livewire/ReservePage.php` + `ReservationBookingService` mendukung pilih kamar tersedia, prefill profil buyer login, *Sticky Price Summary* real-time, transaksi atomik, dan struk kode booking 5 karakter (`booking_code`). | Memperbaiki fitur pemesanan yang sebelumnya hanya placeholder menjadi transaksi end-to-end yang aman dari *race condition*. |
| **Pelacakan Booking (`/booking`)** | Belum tersedia di `unrebuild`. | `app/Livewire/BookingLookup.php` + `GET /api/reservations/lookup/{bookingCode}` memungkinkan pelacakan status reservasi cukup dengan kode 5 karakter alfanumerik (case-insensitive). | Memenuhi kebutuhan *self-service* tamu untuk memantau status pesanan tanpa harus login atau menanyakan ke resepsionis. |
| **Autentikasi & Akun Buyer** | Tidak ada halaman register/login terpadu publik; hanya login Filament default di `/admin`. | `AuthController` (`/login`, `/register`, `/logout`) + `Buyer\MyBookings` (`/my-bookings`) + Sanctum Auth API (`/api/auth/*`). Akun `buyer` dapat menyimpan riwayat booking dan membatalkan pesanan `Pending`. | Memisahkan hak akses pelanggan (`buyer`) dan pengelola (`admin`) lewat satu pintu login terpadu dengan redirect berbasis role. |
| **Manajemen Gedung (Admin)** | `BuildingResource` (Filament): hanya `name`, `number`, `latitude`, `longitude`. | `Admin\BuildingsManager` (`/admin/buildings`) + `AdminBuildingController`: lengkap dengan kode unik `number`, `city`, `address`, `floors_count`, koordinat tervalidasi, `description`, dan toggle `is_active`. | Menggantikan Filament dengan UI Livewire yang seragam dan menambah atribut operasional gedung yang dibutuhkan portal publik. |
| **Manajemen Kamar (Admin)** | `RoomResource` (Filament): memiliki dead import `NameRelationManager`, tanpa keunikan `(building_id, number)` dan tanpa kontrol visibilitas. | `Admin\RoomsManager` (`/admin/rooms`) + `AdminRoomController`: filter per gedung, *Inline Accordion*, validasi unik komposit `(building_id, number)`, `size_sqm`, `bed_type`, dan toggle `Bookable`/`Unavailable`. | Mencegah duplikasi nomor kamar dalam gedung yang sama dan memberi kendali publikasi kamar ke portal tamu. |
| **Manajemen Reservasi (Admin)** | `ReservationResource` (Filament): error SQL karena `DatePicker::make('Date')` (huruf kapital) tidak cocok dengan kolom `date`, tanpa nama tamu, tanpa anti-overlap. | `Admin\ReservationsManager` (`/admin/reservations`) + `AdminReservationController`: filter status, pencarian `ILIKE`-style, aksi cepat `Confirm` / `Check In`, *Inline Accordion*, hitung ulang harga, dan validasi anti double-booking. | Menghilangkan bug fatal SQL dan mencegah bentrok jadwal kamar saat admin membuat atau mengubah reservasi. |
| **Manajemen User & RBAC** | `UserResource` (Filament) menimpa password menjadi `null` saat edit; `RolesPermissionsSeeder` gagal karena impor non-eksis `UserEnterprise` dan guard fiktif (`super-admin`, `user-reservation`, `user-levels`). | `Admin\UsersManager` (`/admin/users`) + `AdminUserController` + `RolesPermissionsSeeder` (guard `web`, role `admin` & `buyer`) + `BasePermissionPolicy` & `EnsureAdmin`. | Memperbaiki celah keamanan dan bug password terhapus saat admin memperbarui profil user. |
| **System Settings** | `app/Filament/Pages/Settings.php` dan `settings.blade.php` kosong total. | `Admin\SettingsManager` (`/admin/settings`) + `Setting` model ber-cache + `AdminSettingController` mengelola `brand_name`, `tagline`, `currency_symbol`, `tax_rate`, jam check-in/out, dan kontak. | Membuat konfigurasi global sistem benar-benar persisten di database dan langsung memengaruhi kalkulasi tarif & tampilan portal. |
| **Dashboard & Statistik Admin** | `ReservationResource\Widgets\Stats` mengembalikan array kosong `[]`. | `AdminDashboardMetricsService`, `DashboardController` (`GET /admin`), `admin/dashboard.blade.php`, dan `AdminDashboardController` (`GET /api/admin/dashboard`) menghitung KPI real-time (okupansi, revenue non-cancelled, distribusi status, *upcoming stays*). | Menyediakan ringkasan eksekutif operasional berbasis query database nyata di Web dan REST API. |

---

## 2. Penyempurnaan Business Rules & Justifikasi

Pada sistem lama (`unrebuild`), ditemukan sejumlah *business rules* yang tidak logis, cacat secara skema, maupun rawan celah keamanan. Berikut perbaikannya pada `final-project`:

| Kode | Kelemahan / Keanehan di `unrebuild` | Penyempurnaan Business Rule di `final-project` | Justifikasi |
| :--- | :--- | :--- | :--- |
| **BR-01 (Anti Double-Booking)** | Tidak ada pengecekan bentrok tanggal; tabel `reservations` hanya punya satu kolom `date` tunggal. | Menggunakan `check_in_date` & `check_out_date` (`check_out_date > check_in_date`). `RoomAvailabilityService::assertNoConflict()` menolak irisan jadwal (`check_in_date < requested_end AND check_out_date > requested_start`) untuk status selain `Cancelled`, dan mengizinkan *same-day turnover* (check-in di hari check-out tamu lain). Eksekusi dibungkus `DB::transaction()` + `lockForUpdate()`. | Satu kamar fisik tidak boleh disewa dua pihak di malam yang sama, namun tetap boleh dipakai tamu baru pada hari tamu sebelumnya check-out. Pessimistic lock (`SELECT ... FOR UPDATE`) mencegah *race condition*. |
| **BR-02 (Kalkulasi Harga & Tipe Presisi)** | `room_price` dan `price` bertipe `float` (`unsignedFloat`); tidak ada perhitungan durasi malam maupun pajak terpusat. | Semua kolom moneter memakai `DECIMAL(10, 2)` (`room_price`, `base_amount`, `price`). `ReservationPricingService::calculate()` menghitung `nights × room_price` + persentase `tax_rate` dari tabel `settings` secara konsisten di Web dan API. | Menghindari *floating-point rounding error* pada transaksi finansial serta memastikan harga di halaman checkout, struk, dan database selalu identik. |
| **BR-03 (Visibilitas Kamar Unavailable)** | Tidak ada flag ketersediaan kamar; semua kamar tampil ke publik. | Menambahkan `rooms.is_available` (`boolean`) dan `buildings.is_active` (`boolean`). Kamar dengan `is_available = false` atau berada di gedung nonaktif **disembunyikan sepenuhnya** dari `/`, `/rooms`, `/reserve` (`404`), dan Public API (`/api/rooms/{id}` mengembalikan `404`), tanpa label `Maintenance`. | Tamu tidak semestinya melihat atau memesan kamar yang sedang dinonaktifkan pengelola, sekaligus menjaga tampilan katalog tetap bersih tanpa mengekspos status internal properti. |
| **BR-04 (Keunikan Nomor Kamar & Validasi Gedung)** | `rooms.number` tidak unik per gedung; `people_number` & `floor` bertipe `string`; `description` `varchar(255)`; `buildings` tanpa kode unik maupun validasi koordinat. | Unique composite index `(building_id, number)` pada `rooms`; `people_number`, `floor`, `size_sqm` bertipe integer positif; `description` bertipe `text`; `buildings.number` unik dengan `floors_count >= 1` dan validasi `latitude` `[-90, 90]`, `longitude` `[-180, 180]`. | Dua gedung berbeda wajar memiliki Room `101`, tetapi satu gedung tidak boleh memiliki dua Room `101`. Tipe numerik diperlukan agar filter kapasitas (`>= guests`) bekerja akurat. |
| **BR-05 (Booking Code & Lookup Ringkas)** | Tidak ada kode booking; pemesan anonim maupun terdaftar tidak memiliki referensi transaksi. | `Reservation::generateBookingCode()` menerbitkan kode unik tepat **5 karakter alfanumerik kapital kombinasi huruf & angka** tanpa karakter spesial (`^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$`, mis. `A7K9M`). Halaman `/booking` hanya meminta 5 karakter kode ini (tanpa form email). | Kode 5 karakter jauh lebih ringkas dan ramah pengguna saat verifikasi di resepsionis maupun pelacakan mandiri dibandingkan UUID atau ID numerik berurutan yang mudah ditebak. |
| **BR-06 (Kepemilikan & Pembatalan Buyer)** | Tidak ada relasi pemesan pada `reservations` dan tidak ada fitur pembatalan oleh pembeli. | `reservations.user_id` (`nullable`, `nullOnDelete`) menautkan booking ke akun `buyer`. Melalui `ReservationBookingService::cancelByBuyer()`, hanya pemilik booking (`user_id === auth()->id()`) dan hanya saat status masih `Pending` yang dapat membatalkan secara mandiri (`403` jika bukan pemilik, `422` jika sudah `Confirmed`/`Checked In`). | Melindungi operasional properti agar tamu tidak sembarangan membatalkan pesanan yang sudah dikonfirmasi/check-in, sambil tetap memberi fleksibilitas selama masih `Pending`. |
| **BR-07 (Keamanan Mass-Assignment, Password, & RBAC)** | `AppServiceProvider` memanggil `Model::unguard()`; `UserResource` menimpa password jadi `null` saat edit; guard Spatie tidak terdaftar di `config/auth.php`. | `Model::unguard()` dihapus; 6 model mendefinisikan `$fillable` & `$casts` eksplisit; `UsersManager` & `AdminUserController` hanya mengubah password jika field diisi; `RolesPermissionsSeeder` memakai guard `web` resmi (`admin`, `buyer`) dan dijaga `EnsureAdmin` + 6 Model Policies (`BasePermissionPolicy`). | Menutup celah *mass-assignment vulnerability*, mencegah rusaknya kredensial user saat profil diedit, dan menegakkan otorisasi secara konsisten di Web maupun Sanctum API. |

---

## 3. Pembatasan Scope (Scope Simplification) & Justifikasi

Agar tim dapat memfokuskan kualitas implementasi pada **Core Rental Flow** (eksplorasi kamar → cek bentrok tanggal → reservasi atomik → manajemen operasional & riwayat buyer) tanpa *over-engineering*, beberapa modul dari `unrebuild` disederhanakan secara sengaja di `final-project`:

| Keputusan Scope | Implementasi di `final-project` | Justifikasi |
| :--- | :--- | :--- |
| **1. Penghapusan `AdditionalService` (Add-on)** | Tabel `additional_services`, `rooms_additional_services`, dan *relation manager*-nya dihapus. | Di `unrebuild`, layanan tambahan belum memiliki status aktif, tidak punya snapshot harga transaksi, dan tidak terhubung ke checkout. Menghapusnya memfokuskan alur pemesanan kamar inti agar bebas bug dan cepat dipahami tamu. |
| **2. Penghapusan `Season` (Seasonal Pricing)** | Tabel `seasons` & `rooms_seasons` dihapus; tarif memakai skema flat (`room_price × nights + tax`). | Di `unrebuild`, input `days` dilakukan manual dan tarif musim tidak pernah dipakai dalam kalkulasi. Tarif flat per malam membuat harga transparan, mudah diprediksi buyer, dan mengurangi kompleksitas edge-case overlap antar musim. |
| **3. Penghapusan `RoomAvailabilityMatrix` (Kalender 14 Hari)** | Tidak ada halaman matriks kalender 14 hari di panel admin. | Proteksi anti double-booking tetap berjalan penuh di backend (`RoomAvailabilityService`) dan ditunjukkan melalui filter tanggal di `/rooms` serta status reservasi di `/admin/reservations`, sehingga matriks visual terpisah tidak lagi krusial. |
| **4. Penghapusan CRUD `Statuses` di Admin (`/admin/statuses` → `404`)** | Menu *System Masters / Statuses* dihapus dari sidebar admin dan rute `/admin/statuses` mengembalikan `404`; 5 status standar (`Pending`, `Confirmed`, `Checked In`, `Completed`, `Cancelled`) ditetapkan lewat `DatabaseSeeder`. | Mengizinkan admin mengubah atau menghapus nama status di UI sangat berisiko merusak logika kode yang bergantung pada konstanta siklus hidup reservasi (`Pending` → `Confirmed` → `Checked In` → `Completed`/`Cancelled`). |
| **5. Penyederhanaan Role Menjadi 2 Aktor (`admin` & `buyer`)** | Menghapus tabel `user_levels` serta guard/role fiktif (`super-admin`, `user-reservation`, `user-levels`). | Cukup 2 peran utama untuk merepresentasikan seluruh skenario bisnis: pelanggan yang menyewa (`buyer`) dan pengelola properti (`admin`). |

---

## 4. Perbandingan Arsitektur (Lama vs Baru)
### A. Diagram Perbandingan Arsitektur

```mermaid
flowchart LR
    subgraph OLD["ARSITEKTUR LAMA (unrebuild) — Coupled MVC + Filament"]
        direction TB
        O_UI["Public Portal (Blade + Livewire rusak)<br/>Back-Office (Filament 3 + Amber Theme)"]
        O_LOGIC["Tidak ada Service / Policy Layer<br/>Logika langsung di Resource & Livewire"]
        O_SEC["Model::unguard() Global<br/>Guard Spatie fiktif & seeder error"]
        O_DB[("MySQL Schema Tidak Ternormalisasi<br/>date tunggal, float price, string capacity,<br/>tabel yatim user_levels, seasons, addons")]
        O_UI --> O_LOGIC --> O_SEC --> O_DB
    end

    subgraph NEW["ARSITEKTUR BARU (final-project) — Layered Modular Monolith"]
        direction TB
        N_UI["Presentation Layer (100% Liquid Glass, 0% Gradient)<br/>• Web Portal & Admin: Blade + Livewire 3 + Tailwind 3<br/>• REST API: JSON Controllers + Laravel Sanctum"]
        N_SVC["Domain Service Layer (app/Services/)<br/>• ReservationPricingService<br/>• RoomAvailabilityService<br/>• ReservationBookingService (DB::transaction + lockForUpdate)<br/>• ReservationLookupService & AdminDashboardMetricsService"]
        N_AUTH["Security & Authorization Layer<br/>• EnsureAdmin Middleware + Sanctum<br/>• 6 Model Policies (BasePermissionPolicy)<br/>• Explicit $fillable & $casts (tanpa unguard)"]
        N_DB[("PostgreSQL Schema Ternormalisasi<br/>• decimal(10,2), integer, text, date<br/>• Composite unique (building_id, number)<br/>• Index (room_id, check_in_date, check_out_date)<br/>• Tabel settings persisten + Cache")]
        N_UI --> N_SVC --> N_AUTH --> N_DB
    end
```

### B. Ringkasan Perbandingan Teknis Arsitektur

| Dimensi Arsitektur | Arsitektur Lama (`unrebuild`) | Arsitektur Baru (`final-project`) | Justifikasi |
| :--- | :--- | :--- | :--- |
| **Pola Arsitektur** | *Tightly-Coupled Monolith* (Filament Resource & komponen Livewire mengakses Model secara langsung tanpa lapisan domain). | **Layered Modular Monolith** (Presentation → Domain Services → Authorization/Policies → Eloquent/PostgreSQL). | Memisahkan aturan bisnis kritikal (kalkulasi harga, cek overlap, pembatalan) agar dapat dipakai ulang secara konsisten oleh **Livewire Web** dan **REST API** tanpa duplikasi kode. |
| **Teknologi UI & Admin** | Hybrid: Blade + Flowbite (publik) + **Filament 3** (admin) dengan dua gaya UI yang kontras. | **Unified Full-Stack Laravel 10 + Livewire 3 + Tailwind CSS 3** (*Liquid Glass Design System*) untuk Portal Publik, Buyer, dan Admin PMS. | Menghilangkan ketergantungan paket eksternal Filament, menyatukan pengalaman visual & UX di seluruh aplikasi, serta mempermudah kustomisasi alur kerja (*Inline Accordion*, aksi cepat). |
| **API & Integrasi** | Tidak ada REST API (hanya `/api/user` bawaan Laravel). | **REST API Terstruktur (`/api/*`)** dengan **Laravel Sanctum** untuk Auth, Public Catalog/Lookup, Buyer Bookings, dan Admin CRUD. | Membuka dukungan untuk klien eksternal/mobile serta pengujian kontrak terotomasi. |
| **Database & Concurrency** | **MySQL**; skema inkonsisten (`float`, `string` untuk kapasitas, `date` tunggal), tanpa *row-level locking*. | **PostgreSQL-ready** (`CaseInsensitiveSearch`, `DECIMAL(10,2)`, indeks komposit tanggal) + transaksi ACID dengan `lockForUpdate()`. | Menjamin integritas data finansial dan mencegah *double booking* secara konkuren di level database. |
| **Keamanan & RBAC** | `Model::unguard()` aktif global; guard RBAC tidak valid; tanpa `Policy` per model. | Tanpa `unguard()`, `$fillable`/`$casts` eksplisit, middleware `EnsureAdmin`, `BasePermissionPolicy` untuk 6 model, guard `web` tunggal (`admin` & `buyer`). | Memenuhi prinsip *least privilege* dan *defense-in-depth* pada seluruh titik masuk Web maupun API. |

---