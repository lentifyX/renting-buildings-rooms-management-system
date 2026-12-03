# Detail Issues, Task Checklist, & Acceptance Criteria (AC)

Dokumen ini menjadi panduan pengerjaan **4 anggota tim developer** sekaligus **konteks eksekusi bagi AI Agent** untuk proyek **Blue Rent** (100% Laravel + PostgreSQL).

## Konteks Wajib (Constraints untuk Tim & AI Agent)
- **Framework**: 100% Full-Stack Laravel 10 (Blade + Livewire 3 + REST API Laravel Sanctum + Tailwind CSS + Vite).
- **Database**: **PostgreSQL (`pgsql`)** — wajib menggunakan `ILIKE` atau `LOWER(...)` untuk pencarian case-insensitive dan tipe data `DECIMAL(10, 2)`, `DATE`, `BOOLEAN`, `INTEGER`, `TEXT`.
- **Aktor (Hanya 2 Role)**:
  1. **`buyer`**: bisa Register & Login, melakukan booking yang tersimpan ke `reservations.user_id`, melihat riwayat transaksi (`/my-bookings`), membatalkan booking `Pending` miliknya, dan **ditolak (`403`)** pada `/admin` serta `/api/admin/*`.
  2. **`admin`**: bisa Login, memiliki akses penuh ke `/admin` dan `/api/admin/*`.
- **Fitur yang Dihapus**: `AdditionalService`, `Season`, `RoomAvailabilityMatrix`, halaman System Master `Statuses` pada Admin, serta role `manager`/`receptionist`.
- **Aturan Bisnis Tambahan**:
  - `booking_code` wajib tepat **5 karakter kombinasi huruf dan angka tanpa simbol/tanda hubung** (`^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$`, mis. `A7K9M`).
  - Kamar yang dibuat **Unavailable** (`is_available = false`) oleh admin **wajib disembunyikan sepenuhnya** dari seluruh halaman guest/buyer tanpa label `Maintenance`.
- **UI**: Wajib patuh pada `ui-reference/ui-reference.html` (Liquid Glass, solid color `#083358`, `#0F4471`, `#FC3C3C`, `#F6F6F6` ±1 tingkat, **nol gradient**).
- **Kontrak API**: Seluruh endpoint `/api/*` wajib mematuhi [API_CONTRACT.md](API_CONTRACT.md).

---

## Ringkasan Pembagian 4 Anggota (12 Issues)

| Anggota | Fokus Utama | Issue | Ukuran |
| --- | --- | --- | --- |
| **Anggota 1** | PostgreSQL Setup, Schema, Model Security, Auth `buyer` & `admin`, RBAC, Users & Settings | `#1`, `#2`, `#3` | 2 `M`, 1 `S` |
| **Anggota 2** | Property Catalog (`Buildings`, `Rooms`), Flat Pricing Engine, & Seeder | `#4`, `#5`, `#6` | 1 `M`, 2 `S` |
| **Anggota 3** | Anti Double-Booking, Reservations Core, Admin PMS Operations & Dashboard | `#7`, `#8`, `#9` | 2 `M`, 1 `S` |
| **Anggota 4** | Liquid Glass Guest & Buyer Portal (`My Bookings`, `ShowRooms`, `ReservePage`, `Lookup`) & Automated Testing | `#10`, `#11`, `#12` | 2 `M`, 1 `S` |

---

## Issue #1 — Konfigurasi PostgreSQL, Skema Database Bersih, & Proteksi Model
- **Assignee**: `Anggota 1`
- **Labels**: `database`, `postgresql`, `security`, `size: M`
- **Konteks**: Sistem lama memakai MySQL dengan migrasi tambalan, kolom bertipe salah (`people_number` string, `description` varchar 255, harga `unsignedFloat`), tabel tak terpakai (`seasons`, `additional_services`, `user_levels`), dan `Model::unguard()` global.
- **Tasks**:
  - [ ] Konfigurasikan `.env.example` dan `config/database.php` untuk default **PostgreSQL (`pgsql`, port `5432`)**.
  - [ ] Pastikan migrasi hanya membuat tabel inti: `users` (mencakup kolom `phone`), `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `statuses`, `buildings`, `rooms`, `reservations`, `settings`, dan tabel Spatie RBAC (`roles`, `permissions`, `model_has_*`, `role_has_permissions`).
  - [ ] Pastikan tabel `reservations` memiliki kolom `booking_code` (unique), `room_id` (FK cascade), `status_id` (FK restrict), `user_id` (FK nullable nullOnDelete ke `users.id` untuk menyimpan riwayat transaksi `buyer`), `guest_name`, `guest_email`, `guest_phone`, `guests_count`, `check_in_date`, `check_out_date`, `check_in_time`, `nights`, `base_amount`, `price` (`decimal(10,2)`), `notes`, serta index `(room_id, check_in_date, check_out_date)`.
  - [ ] Pastikan tabel `rooms` memiliki unique komposit `(building_id, number)`, `people_number` & `floor` integer, `room_price` `decimal(10,2)`, `description` `text`.
  - [ ] Hapus `Model::unguard()` di `AppServiceProvider` dan definisikan `$fillable` + `$casts` eksplisit pada seluruh model (`User`, `Building`, `Room`, `Status`, `Reservation`, `Setting`).
- **Acceptance Criteria (AC)**:
  - [ ] `php artisan migrate:fresh` berjalan bersih tanpa error pada PostgreSQL.
  - [ ] Tidak ada tabel `seasons`, `rooms_seasons`, `additional_services`, `rooms_additional_services`, `reservation_additional_services`, maupun `user_levels`.
  - [ ] Tidak ada `Model::unguard()` di seluruh codebase dan setiap model hanya menerima mass-assignment sesuai `$fillable`.

---

## Issue #2 — Autentikasi Dual-Actor (`buyer` & `admin`), RBAC Guard `web`, & Proteksi Akses
- **Assignee**: `Anggota 1`
- **Labels**: `auth`, `security`, `api`, `size: M`
- **Konteks**: Kedua aktor (`buyer` dan `admin`) harus bisa login baik via Web maupun REST API (Sanctum). `buyer` dapat mendaftar akun baru dan mengakses riwayat booking pribadinya, namun wajib diblokir dari area admin.
- **Tasks**:
  - [ ] Perbaiki `RolesPermissionsSeeder` agar hanya membuat 2 role di guard `web`: `admin` (semua permission) dan `buyer` (akses portal publik & booking pribadi).
  - [ ] Buat halaman & controller Web Register (`/register` dengan field **Nama, Email, Nomor HP, Password, Konfirmasi Password**) dan **1 halaman Login terpadu** (`/login`, dengan `/admin/login` mengarah ke `/login`) serta Logout (`/logout`), tanpa menampilkan akun/email tester di UI.
  - [ ] Buat `EnsureAdmin` middleware (`admin`) dan `EnsureBuyer` / `auth` middleware untuk memisahkan akses rute Web & API.
  - [ ] Implementasikan endpoint REST API Auth sesuai `docs/API_CONTRACT.md`: `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me` menggunakan **Laravel Sanctum**.
  - [ ] Daftarkan `BasePermissionPolicy` dan seluruh model policy di `AuthServiceProvider`.
- **Acceptance Criteria (AC)**:
  - [ ] Pengunjung dapat mendaftar akun baru lewat `/register` atau `POST /api/auth/register` dan otomatis mendapat role `buyer`.
  - [ ] Akun `buyer` berhasil login lewat `/login` dan diarahkan ke `/my-bookings`, serta mendapat `403 Forbidden` saat mengakses `/admin/*` atau `/api/admin/*`.
  - [ ] Akun `admin` berhasil login lewat `/login` dan diarahkan ke Dashboard Admin (`/admin`), serta dapat mengakses seluruh `/api/admin/*`.
  - [ ] Request tanpa login ke `/admin` diarahkan ke `/login`, dan request tanpa token ke endpoint API terproteksi mengembalikan HTTP `401 Unauthorized`.

---

## Issue #3 — Manajemen Users (`admin` & `buyer`) & Halaman Settings Persisten (Web + API)
- **Assignee**: `Anggota 1`
- **Labels**: `feature`, `admin`, `api`, `size: S`
- **Konteks**: `UserResource` di `unrebuild` menimpa password menjadi `null` saat edit dan `Settings` berupa halaman kosong.
- **Tasks**:
  - [ ] Bangun komponen Livewire `Admin\UsersManager` (`/admin/users`) sesuai desain `ui-reference.html` untuk CRUD akun dengan pilihan role (`admin` / `buyer`), validasi email unik `ignoreRecord`, dan password opsional saat edit.
  - [ ] Bangun komponen Livewire `Admin\SettingsManager` (`/admin/settings`) untuk mengelola `brand_name`, `tagline`, `currency_symbol`, `tax_rate`, `default_check_in_time`, `default_check_out_time`, `contact_email`, `contact_phone`.
  - [ ] Implementasikan endpoint API: `GET/POST/PUT/DELETE /api/admin/users`, `GET /api/settings/public`, dan `GET/PUT /api/admin/settings`.
- **Acceptance Criteria (AC)**:
  - [ ] Admin dapat membuat, mengedit (tanpa menghapus password lama jika dikosongkan), mengubah role (`admin`/`buyer`), dan menghapus user selain akunnya sendiri.
  - [ ] Perubahan di `/admin/settings` atau `PUT /api/admin/settings` tersimpan di tabel `settings`, membersihkan cache, dan langsung tampil di portal publik.

---

## Issue #4 — Manajemen Gedung (`Buildings`) (Web + API) & Penghapusan System Master Statuses
- **Assignee**: `Anggota 2`
- **Labels**: `feature`, `admin`, `api`, `size: S`
- **Konteks**: Gedung di `unrebuild` tidak memiliki kode unik, kota, alamat, jumlah lantai, maupun status publikasi; selain itu bagian System Master (`Statuses`) di halaman admin dihapus karena status reservasi cukup dikelola secara internal via seeder.
- **Tasks**:
  - [ ] Bangun `Admin\BuildingsManager` (`/admin/buildings`) sesuai Screen 10 (tabel) & Screen 10B (Liquid Glass Modal Tambah/Edit Gedung) di `ui-reference.html`.
  - [ ] Pastikan menu *System Masters* (`Statuses`), rute `/admin/statuses`, serta `Admin\StatusesManager` tidak ada pada Panel Admin (namun tabel `statuses` tetap dipertahankan sebagai referensi internal reservasi).
  - [ ] Implementasikan endpoint API: `GET /api/buildings` dan `GET/POST/PUT/DELETE /api/admin/buildings` (tanpa `/api/admin/statuses`).
- **Acceptance Criteria (AC)**:
  - [ ] Validasi menolak duplikat kode gedung (`number`), `floors_count < 1`, atau koordinat lat/lng di luar batas (`-90..90`, `-180..180`).
  - [ ] Pencarian gedung di PostgreSQL bersifat case-insensitive (`ILIKE`).
  - [ ] Tidak ada bagian *System Masters* / menu `Statuses` di sidebar admin, dan akses ke `/admin/statuses` mengembalikan `404`.

---

## Issue #5 — Manajemen Kamar (`Rooms`) dengan Inline Accordion Configuration (Web + API)
- **Assignee**: `Anggota 2`
- **Labels**: `bug`, `admin`, `api`, `size: M`
- **Konteks**: `RoomResource` di `unrebuild` punya import mati, tidak ada keunikan nomor per gedung, dan deskripsi terbatas 255 karakter. Relasi `Season` & `AdditionalService` tidak lagi digunakan.
- **Tasks**:
  - [ ] Bangun `Admin\RoomsManager` (`/admin/rooms`) sesuai Screen 11C di `ui-reference.html` (filter pil gedung, pencarian `ILIKE`, dan *Inline Accordion Room Configuration*).
  - [ ] Validasi keunikan komposit `(building_id, number)`, kapasitas tamu integer `>= 1`, harga dasar `>= 1`, dan deskripsi panjang (`text`).
  - [ ] Implementasikan endpoint API: `GET /api/rooms` (mendukung filter `search`, `building_id`, `check_in`, `check_out`, `guests`, `category`), `GET /api/rooms/{id}`, serta `GET/POST/PUT/DELETE /api/admin/rooms`.
- **Acceptance Criteria (AC)**:
  - [ ] Admin dapat menambah, mengedit lewat accordion, toggle status `is_available`, dan menghapus kamar tanpa error.
  - [ ] Sistem menolak pembuatan dua kamar dengan `number` sama di `building_id` yang sama (`422`).
  - [ ] `GET /api/rooms` dan `GET /api/rooms/{id}` menyembunyikan kamar dengan `is_available = false` sepenuhnya, dan `GET /api/rooms` menyertakan `is_available_for_dates` saat parameter `check_in` dan `check_out` dikirim.

---

## Issue #6 — Flat Pricing Engine (`ReservationPricingService`) & PostgreSQL Seeder
- **Assignee**: `Anggota 2`
- **Labels**: `backend`, `feature`, `size: S`
- **Konteks**: Harga sewa disederhanakan menjadi tarif flat per malam tanpa musim dan tanpa layanan tambahan.
- **Tasks**:
  - [ ] Implementasikan `ReservationPricingService::calculate(Room $room, $checkIn, $checkOut)` yang menghitung `nights`, `nightly_rate`, `base_amount` (`nights × room_price`), `tax_rate`, `tax_amount`, dan `total`.
  - [ ] Buat endpoint `POST /api/reservations/quote` untuk menghitung estimasi biaya & status ketersediaan sebelum checkout.
  - [ ] Susun `DatabaseSeeder` yang memanggil `RolesPermissionsSeeder` dan mengisi akun `admin@bluerent.test` & `buyer@bluerent.test`, 5 status standar, `settings` default, 3 gedung, 6 kamar, dan 4 contoh reservasi (sebagian terhubung ke `buyer@bluerent.test`).
- **Acceptance Criteria (AC)**:
  - [ ] Perhitungan tarif akurat hingga 2 angka desimal dengan durasi minimal 1 malam.
  - [ ] `php artisan db:seed` idempoten (dapat dijalankan berulang kali di PostgreSQL tanpa error duplikat).

---

## Issue #7 — Engine Anti Double-Booking (`RoomAvailabilityService` & `ReservationBookingService`)
- **Assignee**: `Anggota 3`
- **Labels**: `backend`, `critical`, `postgresql`, `size: M`
- **Konteks**: `unrebuild` tidak mencegah bentrok jadwal dan tidak menyimpan reservasi publik.
- **Tasks**:
  - [ ] Implementasikan `RoomAvailabilityService::isAvailable()` dan `unavailableRoomIds()` menggunakan `whereDate` yang kompatibel dengan PostgreSQL, mengecualikan status `Cancelled`, dan mengizinkan check-in di hari check-out reservasi lain.
  - [ ] Implementasikan `ReservationBookingService::createReservation()` dalam `DB::transaction` + `lockForUpdate()` untuk validasi `is_available`, kapasitas `guests_count <= people_number`, anti-overlap, kalkulasi harga, generasi `booking_code` unik **5 karakter kombinasi huruf dan angka tanpa karakter spesial apapun** (`^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$`, mis. `A7K9M`), dan penautan otomatis `user_id` milik `buyer` yang login.
  - [ ] Tambahkan method pembatalan mandiri oleh `buyer` (`cancelByBuyer`) yang hanya diizinkan jika `reservation.user_id === auth()->id()` dan status masih `Pending`.
- **Acceptance Criteria (AC)**:
  - [ ] Permintaan booking yang bertumpuk tanggal pada kamar sama ditolak (`422` / `ValidationException`).
  - [ ] Setiap `booking_code` yang dibuat selalu tepat 5 karakter alfanumerik (kombinasi huruf kapital & angka, tanpa tanda hubung/simbol).
  - [ ] Booking yang dibuat oleh `buyer` terautentikasi otomatis menyimpan `user_id` miliknya sehingga muncul di riwayat transaksi.
  - [ ] `buyer` tidak bisa membatalkan booking milik `buyer` lain (`403`) atau booking yang sudah `Checked In`/`Completed` (`422`).

---

## Issue #8 — Manajemen Reservasi Admin (`ReservationsManager` & Admin API)
- **Assignee**: `Anggota 3`
- **Labels**: `bug`, `admin`, `api`, `size: M`
- **Konteks**: `ReservationResource` di `unrebuild` error karena kapitalisasi `'Date'` vs kolom `date`.
- **Tasks**:
  - [ ] Bangun `Admin\ReservationsManager` (`/admin/reservations`) sesuai Screen 13 di `ui-reference.html` (filter status, pencarian `ILIKE`, *Inline Accordion Allocation & Billing Summary*, modal *New Reservation*, dan tombol aksi cepat `Confirm` / `Check In`).
  - [ ] Implementasikan endpoint API Admin: `GET /api/admin/reservations`, `POST /api/admin/reservations`, `GET /api/admin/reservations/{id}`, `PUT /api/admin/reservations/{id}`, `PATCH /api/admin/reservations/{id}/status`, `DELETE /api/admin/reservations/{id}`.
- **Acceptance Criteria (AC)**:
  - [ ] Admin dapat membuat, mengedit, mengubah status secara cepat, dan menghapus reservasi tanpa error SQL.
  - [ ] Total harga terhitung otomatis saat kamar atau tanggal berubah, dan validasi menolak bentrok jadwal (mengabaikan record sendiri saat edit).

---

## Issue #9 — Executive Dashboard Admin (KPI, Grafik Status Solid, & Dashboard API)
- **Assignee**: `Anggota 3`
- **Labels**: `feature`, `admin`, `api`, `size: S`
- **Konteks**: Widget `Stats` pada `unrebuild` mengembalikan array kosong `[]`.
- **Tasks**:
  - [ ] Bangun halaman Dashboard `/admin` sesuai Screen 8 di `ui-reference.html`: 3 kartu KPI (*Active Buildings & Rooms*, *Active Reservations & Occupancy %*, *Gross Booking Revenue*), grafik batang solid per status (tanpa gradient), dan daftar *Upcoming Arrivals & Active Stays*.
  - [ ] Implementasikan `GET /api/admin/dashboard` yang mengembalikan seluruh metrik KPI, distribusi per status, dan daftar reservasi terbaru.
- **Acceptance Criteria (AC)**:
  - [ ] Seluruh angka KPI dan tinggi batang grafik berasal dari query database PostgreSQL secara real-time (mengecualikan `Cancelled` dari revenue & okupansi).
  - [ ] `GET /api/admin/dashboard` mengembalikan HTTP `200` untuk `admin` dan `403` untuk `buyer`.

---

## Issue #10 — Guest & Buyer UI Shell (Liquid Glass Solid Color) & Halaman Landing/Auth
- **Assignee**: `Anggota 4`
- **Labels**: `ui/ux`, `frontend`, `size: M`
- **Konteks**: `index.blade.php` pada `unrebuild` memiliki typo, link mati, dan belum memiliki halaman Login/Register `buyer`.
- **Tasks**:
  - [ ] Terapkan token Tailwind & CSS dari `ui-reference/ui-reference.html` (`navy-base`, `ocean-base`, `coral-base`, `offwhite-base` ±1 tingkat, `Plus Jakarta Sans`, `Space Mono`, `Material Symbols Outlined`, nol gradient).
  - [ ] Bangun layout `layouts/guest.blade.php` dengan floating glass navbar yang adaptif (menampilkan tombol `Login` / `Register` saat belum login, dan menu `My Bookings` + tombol `Logout` saat login sebagai `buyer`, atau `Admin PMS` saat login sebagai `admin`).
  - [ ] Bangun `/` (Screen 1: Hero, Search Capsule, Buildings Portfolio), halaman `/login` terpadu (`buyer` & `admin`), dan `/register`.
- **Acceptance Criteria (AC)**:
  - [ ] Nol penggunaan CSS gradient di seluruh file Blade dan CSS.
  - [ ] Seluruh tombol navigasi, menu mobile, form login, dan form register `buyer` berfungsi penuh.
  - [ ] `npm run build` berjalan sukses tanpa error.

---

## Issue #11 — Livewire `ShowRooms`, `ReservePage`, `MyBookings`, & `BookingLookup` + Buyer API
- **Assignee**: `Anggota 4`
- **Labels**: `bug`, `livewire`, `feature`, `api`, `size: M`
- **Konteks**: `ReservePage` di `unrebuild` crash dan tidak menyimpan ke database; `buyer` membutuhkan halaman riwayat booking miliknya.
- **Tasks**:
  - [ ] Bangun `ShowRooms` (`/rooms`) sesuai Screen 2 & Modal Screen 3 di `ui-reference.html` (filter real-time, badge `Available` / `Full Booked`, modal detail kamar, tombol `Reserve`), serta **sembunyikan total** kamar dengan `is_available = false` (tanpa label `Maintenance`).
  - [ ] Bangun `ReservePage` (`/reserve`) sesuai Screen 5 (checkout form + sticky *Price Summary* + prefill nama/email jika `buyer` sedang login + kartu konfirmasi Screen 6) dan pastikan kamar `is_available = false` tidak bisa dipilih/diintip meski lewat parameter `?room=`.
  - [ ] Bangun halaman `MyBookings` (`/my-bookings`, middleware `auth`) untuk menampilkan riwayat transaksi/booking milik `buyer` yang login beserta detail struk dan tombol batalkan untuk status `Pending`.
  - [ ] Bangun `BookingLookup` (`/booking`) sesuai Screen 6 untuk pelacakan berdasarkan `booking_code` 5 karakter alfanumerik (`size:5`, `alpha_num:ascii`, mis. `A7K9M`).
  - [ ] Implementasikan endpoint API Buyer: `POST /api/reservations`, `GET /api/reservations/lookup/{bookingCode}`, `GET /api/buyer/reservations`, `GET /api/buyer/reservations/{bookingCode}`, dan `PATCH /api/buyer/reservations/{bookingCode}/cancel`.
- **Acceptance Criteria (AC)**:
  - [ ] Kamar yang ditandai `Unavailable` oleh admin tidak tampil di `/rooms`, `/` maupun `/reserve` dan tidak menampilkan badge `Maintenance`.
  - [ ] `buyer` yang login dapat memesan kamar dan transaksi tersebut langsung muncul pada `/my-bookings` dan `GET /api/buyer/reservations`.
  - [ ] `buyer` dapat membatalkan reservasi `Pending` miliknya sendiri, namun tidak bisa mengakses/membatalkan booking milik `buyer` lain.
  - [ ] `ReservePage` menolak tanggal bentrok dan kapasitas melebihi batas kamar.

---

## Issue #12 — Automated Unit, Feature, & API Test Suite (PHPUnit)
- **Assignee**: `Anggota 4`
- **Labels**: `testing`, `qa`, `size: S`
- **Konteks**: `unrebuild` hanya memiliki `ExampleTest` bawaan Laravel.
- **Tasks**:
  - [ ] Buat Unit Tests untuk `ReservationPricingService` dan `RoomAvailabilityService`.
  - [ ] Buat Feature Tests untuk alur Guest & Buyer (register `buyer`, login `buyer`, `ShowRooms` termasuk memastikan kamar `is_available = false` tersembunyi tanpa label `Maintenance`, `ReservePage` + verifikasi `booking_code` 5 karakter huruf+angka + anti double-booking, `MyBookings` ownership check & cancel, `BookingLookup`, dan verifikasi nol gradient).
  - [ ] Buat Feature Tests untuk Panel Admin (`guest`/`buyer` mendapat `403`, `admin` dapat mengakses semua halaman & CRUD, `/admin/statuses` mengembalikan `404` & menu *System Masters* tidak tampil) dan API Tests untuk endpoint utama di `docs/API_CONTRACT.md`.
- **Acceptance Criteria (AC)**:
  - [ ] Seluruh test suite lulus 100% saat dijalankan dengan `php artisan test`.
  - [ ] Tidak ada regresi pada validasi anti double-booking maupun isolasi hak akses antara `buyer` dan `admin`.
