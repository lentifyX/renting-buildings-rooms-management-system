# Detail Issues, Task Checklist, & Acceptance Criteria (AC)

Dokumen ini menjadi panduan pengerjaan **4 anggota tim developer** (model **Per Fitur / *Vertical Slice*** tanpa issue QA terpisah) sekaligus **konteks eksekusi bagi AI Agent** untuk proyek **Blue Rent** (100% Laravel + PostgreSQL).

---

## Konteks Wajib (Constraints untuk Tim & AI Agent)
- **Framework**: 100% Full-Stack Laravel 10 (Blade + Livewire 3 + REST API Laravel Sanctum + Spatie Permission + Tailwind CSS + Vite).
- **Database**: **PostgreSQL (`pgsql`, port `5432`)** — wajib menggunakan `ILIKE` atau `LOWER(...)` untuk pencarian case-insensitive dan tipe data `DECIMAL(10, 2)`, `DATE`, `BOOLEAN`, `INTEGER`, `TEXT`.
- **Aktor (Hanya 2 Role)**:
  1. **`buyer`**: bisa Register & Login lewat `/login`, melakukan booking yang tersimpan ke `reservations.user_id`, melihat riwayat transaksi (`/my-bookings`), membatalkan booking `Pending` miliknya, dan **ditolak (`403`)** pada `/admin` serta `/api/admin/*`.
  2. **`admin`**: bisa Login lewat `/login` (terpadu dengan buyer), memiliki akses penuh ke `/admin` dan `/api/admin/*`.
- **Fitur yang Dihapus**: `AdditionalService`, `Season`, `RoomAvailabilityMatrix`, halaman System Master `Statuses` pada Admin (`/admin/statuses` harus `404`), serta role `manager`/`receptionist`.
- **Aturan Bisnis Tambahan**:
  - `booking_code` wajib tepat **5 karakter kombinasi huruf dan angka tanpa simbol/tanda hubung** (`^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$`, mis. `A7K9M`).
  - Kamar yang dibuat **Unavailable** (`is_available = false`) oleh admin **wajib disembunyikan sepenuhnya** dari seluruh halaman guest/buyer dan public API tanpa label `Maintenance`.
  - Halaman Checkout (`/reserve`) **tidak** menampilkan badge/label `NO HIDDEN FEES`.
  - Halaman Transaction Filter / Booking Lookup (`/booking`) **tidak** memiliki input form email (hanya kode booking 5 karakter).
  - Halaman Login (`/login`) bersifat **terpadu** untuk buyer & admin, dan **tidak** menampilkan teks akun/email tester di UI.
- **UI**: Wajib patuh pada prototipe di `ui-reference/` (Liquid Glass, solid color `#083358`, `#0F4471`, `#FC3C3C`, `#F6F6F6` ±1 tingkat, **nol gradient**).
- **Kontrak API**: Seluruh endpoint `/api/*` wajib mematuhi [API_CONTRACT.md](API_CONTRACT.md).

---

## Ringkasan Pembagian Per Fitur (4 Anggota — 12 Issues)

> **Catatan Alur Kerja Paralel:** **Issue #1** (skema database, models, seeder) dan kerangka awal Design System + layout dasar (`tailwind.config.js`, `app.css`, `layouts/guest.blade.php`, `layouts/admin.blade.php` pada **Issue #10**) dikerjakan/disepakati di awal agar seluruh anggota bisa langsung membangun dan mendemokan fitur masing-masing secara paralel.

| Anggota | Fitur End-to-End yang Dipegang & Didemokan | Issue | Ukuran |
| :--- | :--- | :---: | :---: |
| **Anggota 1** | **Fondasi DB, Autentikasi Terpadu, Users & Settings:** Skema PostgreSQL & Seeder, `/login` + `/register` + RBAC, Admin `/admin/users` & `/admin/settings` | `#1`, `#2`, `#3` | `2 M, 1 S` |
| **Anggota 2** | **Katalog Properti (Admin & Publik):** Admin `/admin/buildings` (tanpa Statuses), Admin `/admin/rooms`, Katalog Publik `/rooms` (`ShowRooms` + *Quick View*) | `#4`, `#5`, `#6` | `2 M, 1 S` |
| **Anggota 3** | **Mesin Transaksi & Riwayat Booking:** Pricing & Anti Double-Booking Engine, Checkout `/reserve` + Lookup `/booking`, Riwayat Buyer `/my-bookings` | `#7`, `#8`, `#9` | `2 M, 1 S` |
| **Anggota 4** | **Design System, Landing, & Operasional Admin:** Liquid Glass Theme & Landing `/`, Admin `/admin/reservations`, Executive Dashboard `/admin` | `#10`, `#11`, `#12` | `2 M, 1 S` |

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
  - [ ] Bangun halaman `/my-bookings` (`middleware auth`) dan Livewire `Buyer\MyBookings` sesuai `ui-reference/my-bookings.html` (header profil bersih tanpa label/badge `buyer` berulang, filter status, daftar booking milik `auth()->id()`, link struk ke `/booking?code=...`).
  - [ ] Sediakan tombol `Cancel` mandiri yang hanya aktif jika status reservasi masih `Pending`, memanggil `ReservationBookingService::cancelByBuyer()`.
  - [ ] Implementasikan endpoint API Buyer: `GET /api/buyer/reservations`, `GET /api/buyer/reservations/{bookingCode}`, dan `PATCH /api/buyer/reservations/{bookingCode}/cancel`.
- **Acceptance Criteria (AC)**:
  - [ ] Booking yang dibuat saat login otomatis masuk ke daftar `/my-bookings` dan `GET /api/buyer/reservations`.
  - [ ] `buyer` dapat membatalkan reservasi `Pending` miliknya sendiri, namun mendapat `403` untuk booking milik user lain atau `422` jika status sudah bukan `Pending`.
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
