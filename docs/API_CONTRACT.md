# API Contract — Blue Rent (100% Laravel + PostgreSQL)

Dokumen ini mendefinisikan kontrak **REST API lengkap** untuk seluruh fitur **Blue Rent** agar dapat digunakan sebagai acuan bersama antara anggota tim backend/frontend maupun **AI Agent**.

---

## 1. Konvensi Umum

- **Base URL (Lokal)**: `http://127.0.0.1:8000/api`
- **Content-Type & Accept Header**:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
- **Autentikasi**: **Laravel Sanctum** (`Authorization: Bearer <token>` untuk API client, atau session cookie SPA pada domain yang sama).
- **Role Sistem (Hanya 2 Role)**:
  - `public` — Tanpa autentikasi (hanya endpoint publik katalog & lookup).
  - `buyer` — Terautentikasi dengan role `buyer` (akses riwayat transaksi & booking milik sendiri; **ditolak `403`** pada `/api/admin/*`).
  - `admin` — Terautentikasi dengan role `admin` (akses penuh `/api/admin/*`).
- **Format Tanggal, Kode Booking, & Uang**:
  - Tanggal: ISO 8601 `YYYY-MM-DD` (mis. `2026-12-13`).
  - Waktu: `HH:mm` (24-jam, mis. `14:00`).
  - **Booking Code**: tepat **5 karakter kombinasi huruf kapital & angka tanpa karakter spesial** (`^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{5}$`, mis. `A7K9M`).
  - Nominal uang: angka desimal presisi 2 digit (mis. `145.00`), disimpan sebagai `DECIMAL(10, 2)` di PostgreSQL.

### Standar Format Response JSON

**Success (`200 OK` / `201 Created`)**:
```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": {}
}
```

**Paginated List (`200 OK`)**:
```json
{
  "success": true,
  "message": "Data retrieved successfully.",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 42,
    "last_page": 3
  }
}
```

**Validation Error (`422 Unprocessable Entity`)**:
```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "check_in_date": [
      "Selected dates conflict with an existing reservation for this room."
    ]
  }
}
```

**HTTP Status Codes**:
| Code | Makna |
| --- | --- |
| `200` | Permintaan berhasil (GET, PUT, PATCH, DELETE) |
| `201` | Resource baru berhasil dibuat (POST) |
| `401` | Belum login / token tidak valid |
| `403` | Login valid tetapi tidak memiliki izin role (mis. `buyer` mengakses `/api/admin/*` atau mengakses booking milik `buyer` lain) |
| `404` | Resource tidak ditemukan |
| `409` | Konflik integritas bisnis (mis. menghapus gedung yang masih memiliki reservasi aktif) |
| `422` | Validasi input gagal (mis. bentrok tanggal, melebihi kapasitas, kode duplikat) |

---

## 2. Daftar Ringkas Seluruh Endpoint

| Grup | Method | Endpoint | Akses | Fungsi |
| --- | --- | --- | --- | --- |
| **Auth** | `POST` | `/api/auth/register` | Public | Registrasi akun `buyer` baru |
| **Auth** | `POST` | `/api/auth/login` | Public | Login `buyer` atau `admin` (mendapat Sanctum token) |
| **Auth** | `POST` | `/api/auth/logout` | `buyer`, `admin` | Mencabut token aktif / logout |
| **Auth** | `GET` | `/api/auth/me` | `buyer`, `admin` | Profil user login beserta role-nya |
| **Public** | `GET` | `/api/settings/public` | Public | Konfigurasi publik portal (brand, mata uang, jam check-in/out) |
| **Public** | `GET` | `/api/buildings` | Public | Daftar gedung aktif + jumlah kamar tersedia |
| **Public** | `GET` | `/api/rooms` | Public | Daftar kamar + filter & status ketersediaan tanggal |
| **Public** | `GET` | `/api/rooms/{id}` | Public | Detail 1 kamar beserta gedung & kamar sejenis |
| **Public** | `POST` | `/api/reservations/quote` | Public | Hitung estimasi tarif flat & cek bentrok tanggal |
| **Public** | `GET` | `/api/reservations/lookup/{bookingCode}` | Public | Lacak status reservasi berdasarkan kode booking |
| **Buyer** | `POST` | `/api/reservations` | `buyer` *(atau public)* | Membuat reservasi baru (otomatis terikat `user_id` jika login) |
| **Buyer** | `GET` | `/api/buyer/reservations` | `buyer`, `admin` | Daftar seluruh riwayat booking & transaksi milik user login |
| **Buyer** | `GET` | `/api/buyer/reservations/{bookingCode}` | `buyer`, `admin` | Detail struk 1 booking milik user login |
| **Buyer** | `PATCH` | `/api/buyer/reservations/{bookingCode}/cancel` | `buyer` | Membatalkan booking milik sendiri (hanya jika status `Pending`) |
| **Admin** | `GET` | `/api/admin/dashboard` | `admin` | KPI okupansi, pendapatan, chart per status, & kedatangan aktif |
| **Admin** | `GET` | `/api/admin/buildings` | `admin` | List semua gedung (termasuk non-aktif) |
| **Admin** | `POST` | `/api/admin/buildings` | `admin` | Tambah gedung baru |
| **Admin** | `GET` | `/api/admin/buildings/{id}` | `admin` | Detail gedung |
| **Admin** | `PUT` | `/api/admin/buildings/{id}` | `admin` | Update gedung |
| **Admin** | `DELETE` | `/api/admin/buildings/{id}` | `admin` | Hapus gedung |
| **Admin** | `GET` | `/api/admin/rooms` | `admin` | List semua kamar + filter gedung/pencarian |
| **Admin** | `POST` | `/api/admin/rooms` | `admin` | Tambah kamar baru |
| **Admin** | `GET` | `/api/admin/rooms/{id}` | `admin` | Detail kamar |
| **Admin** | `PUT` | `/api/admin/rooms/{id}` | `admin` | Update konfigurasi kamar |
| **Admin** | `DELETE` | `/api/admin/rooms/{id}` | `admin` | Hapus kamar |
| **Admin** | `GET` | `/api/admin/reservations` | `admin` | List seluruh reservasi + filter status/pencarian |
| **Admin** | `POST` | `/api/admin/reservations` | `admin` | Buat reservasi baru dari sisi admin/front desk |
| **Admin** | `GET` | `/api/admin/reservations/{id}` | `admin` | Detail reservasi |
| **Admin** | `PUT` | `/api/admin/reservations/{id}` | `admin` | Update reservasi (dengan cek anti-overlap) |
| **Admin** | `PATCH` | `/api/admin/reservations/{id}/status` | `admin` | Aksi cepat ubah status (`Confirm`, `Check In`, `Completed`, `Cancelled`) |
| **Admin** | `DELETE` | `/api/admin/reservations/{id}` | `admin` | Hapus reservasi |
| **Admin** | `GET` | `/api/admin/users` | `admin` | List semua akun `admin` & `buyer` |
| **Admin** | `POST` | `/api/admin/users` | `admin` | Tambah user baru + tetapkan role (`admin`/`buyer`) |
| **Admin** | `PUT` | `/api/admin/users/{id}` | `admin` | Update user (password opsional) & role |
| **Admin** | `DELETE` | `/api/admin/users/{id}` | `admin` | Hapus user (tidak bisa menghapus akun sendiri) |
| **Admin** | `GET` | `/api/admin/settings` | `admin` | Ambil seluruh pengaturan sistem |
| **Admin** | `PUT` | `/api/admin/settings` | `admin` | Simpan pembaruan pengaturan sistem |

---

## 3. Spesifikasi Detail Per Endpoint

### A. Authentication (`/api/auth/*`)

#### 1. `POST /api/auth/register` *(Public — Daftar Akun Buyer)*
- **Request Body**:
```json
{
  "name": "Sora Takahashi",
  "email": "sora@example.com",
  "phone": "+62 812-3456-7890",
  "password": "password123",
  "password_confirmation": "password123"
}
```
- **Validation**: `name` (required, string, min:2, max:255), `email` (required, email, unique:users,email), `phone` (required, string, min:8, max:30, `regex:/^[0-9+\-\s()]+$/`), `password` (required, string, min:8, confirmed).
- **Response (`201 Created`)**:
```json
{
  "success": true,
  "message": "Buyer account registered successfully.",
  "data": {
    "token": "1|laravel_sanctum_plain_text_token",
    "user": {
      "id": 3,
      "name": "Sora Takahashi",
      "email": "sora@example.com",
      "phone": "+62 812-3456-7890",
      "role": "buyer"
    }
  }
}
```

#### 2. `POST /api/auth/login` *(Public — Login Buyer & Admin)*
- **Request Body**:
```json
{
  "email": "buyer@bluerent.test",
  "password": "password"
}
```
- **Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Authenticated successfully.",
  "data": {
    "token": "2|laravel_sanctum_plain_text_token",
    "user": {
      "id": 2,
      "name": "Demo Buyer",
      "email": "buyer@bluerent.test",
      "role": "buyer"
    }
  }
}
```
- **Error (`401 Unauthorized`)**: Kredensial salah.

#### 3. `POST /api/auth/logout` *(Auth Required)*
- **Response (`200 OK`)**: `{ "success": true, "message": "Logged out successfully.", "data": null }`

#### 4. `GET /api/auth/me` *(Auth Required)*
- **Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Current user profile retrieved.",
  "data": {
    "id": 1,
    "name": "Admin Blue Rent",
    "email": "admin@bluerent.test",
    "role": "admin"
  }
}
```

---

### B. Public Catalog & Lookup (`/api/settings/public`, `/api/buildings`, `/api/rooms`, `/api/reservations/quote`)

#### 5. `GET /api/settings/public`
- **Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Public settings retrieved.",
  "data": {
    "brand_name": "Blue Rent",
    "tagline": "Refined building & room stays designed for effortless comfort.",
    "currency_symbol": "$",
    "tax_rate": 0,
    "default_check_in_time": "14:00",
    "default_check_out_time": "12:00",
    "contact_email": "concierge@bluerent.test",
    "contact_phone": "+1 (555) 234-8910"
  }
}
```

#### 6. `GET /api/buildings`
- **Response (`200 OK`)**: Daftar gedung dengan `is_active = true`, mencakup `id`, `name`, `number`, `city`, `address`, `floors_count`, `latitude`, `longitude`, `description`, `available_rooms_count`.

#### 7. `GET /api/rooms`
- **Aturan Visibilitas**: Hanya mengembalikan kamar yang berstatus `is_available = true` dan berada pada gedung dengan `is_active = true`. Kamar yang ditandai `Unavailable` (`is_available = false`) oleh admin **disembunyikan sepenuhnya** dari portal guest/buyer tanpa label `Maintenance`.
- **Query Parameters** *(semua opsional)*:
  - `search` (string — dicari via `ILIKE` pada `name`, `description`, `bed_type`, `number`, `building.name`, `building.city`)
  - `building_id` (integer)
  - `category` (`all` | `couple` [kapasitas `<= 2`] | `family` [kapasitas `>= 3`])
  - `guests` (integer, memfilter `people_number >= guests`)
  - `check_in` (`YYYY-MM-DD`) & `check_out` (`YYYY-MM-DD`) — menghitung `is_available_for_dates`
- **Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Rooms retrieved successfully.",
  "data": [
    {
      "id": 2,
      "building_id": 1,
      "number": 204,
      "name": "Harbor Corner Suite",
      "floor": 2,
      "people_number": 4,
      "room_price": 145.00,
      "size_sqm": 58,
      "bed_type": "1 King + Sofa Bed",
      "description": "Panoramic marina views with acoustic glazing.",
      "image": "images/home-page/slider/OIP.jpeg",
      "is_available": true,
      "is_available_for_dates": true,
      "building": {
        "id": 1,
        "number": "BLD-101",
        "name": "Sapphire Tower",
        "city": "Downtown District"
      }
    }
  ]
}
```

#### 8. `GET /api/rooms/{id}`
- **Response (`200 OK`)**: Mengembalikan detail lengkap 1 kamar (`is_available = true` dan gedung aktif) beserta objek `building` dan `sibling_rooms` yang tersedia pada gedung yang sama (`404` jika tidak ditemukan atau kamar ditandai `Unavailable`).

#### 9. `POST /api/reservations/quote`
- **Request Body**:
```json
{
  "room_id": 2,
  "check_in_date": "2026-12-13",
  "check_out_date": "2026-12-16"
}
```
- **Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Price quote calculated.",
  "data": {
    "room_id": 2,
    "is_available": true,
    "nights": 3,
    "nightly_rate": 145.00,
    "base_amount": 435.00,
    "tax_rate": 0,
    "tax_amount": 0.00,
    "total": 435.00
  }
}
```

#### 10. `GET /api/reservations/lookup/{bookingCode}`
- **Path Parameter**: `bookingCode` — 5 karakter kombinasi huruf dan angka (tanpa simbol, mis. `A7K9M`, case-insensitive).
- **Response (`200 OK`)**: Objek reservasi lengkap (`booking_code`, `status`, `room`, `building`, `guest_name`, `check_in_date`, `check_out_date`, `nights`, `price`). Mengembalikan `404` jika kode tidak ditemukan atau `422` jika format kode bukan 5 karakter alfanumerik.

---

### C. Buyer Booking & Transaction History (`/api/reservations`, `/api/buyer/*`)

#### 11. `POST /api/reservations` *(Disarankan login sebagai `buyer` agar tersimpan ke `user_id`)*
- **Request Body**:
```json
{
  "room_id": 2,
  "guest_name": "Sora Takahashi",
  "guest_email": "sora@example.com",
  "guest_phone": "+1 (555) 789-0142",
  "guests_count": 2,
  "check_in_date": "2026-12-13",
  "check_out_date": "2026-12-16",
  "check_in_time": "14:00",
  "notes": "Quiet high-floor preference."
}
```
- **Business Validation**:
  - `room_id` wajib ada dan `is_available = true`.
  - `check_in_date >= today`, `check_out_date > check_in_date`.
  - `guests_count <= room.people_number`.
  - Anti double-booking dalam transaksi `lockForUpdate()`.
  - Jika bearer token/session `buyer` aktif, `user_id` otomatis diisi `auth()->id()`.
- **Response (`201 Created`)**:
```json
{
  "success": true,
  "message": "Reservation created successfully.",
  "data": {
    "id": 12,
    "booking_code": "A7K9M",
    "user_id": 2,
    "status": { "id": 1, "status": "Pending", "color": "coral" },
    "room": { "id": 2, "number": 204, "name": "Harbor Corner Suite", "building_name": "Sapphire Tower" },
    "guest_name": "Sora Takahashi",
    "guest_email": "sora@example.com",
    "guest_phone": "+1 (555) 789-0142",
    "guests_count": 2,
    "check_in_date": "2026-12-13",
    "check_out_date": "2026-12-16",
    "check_in_time": "14:00",
    "nights": 3,
    "base_amount": 435.00,
    "price": 435.00,
    "notes": "Quiet high-floor preference.",
    "created_at": "2026-12-03T15:05:00Z"
  }
}
```

#### 12. `GET /api/buyer/reservations` *(Auth: `buyer` / `admin`)*
- **Query Parameters**: `status_id` (opsional), `page` (opsional)
- **Aturan**: Hanya mengembalikan reservasi di mana `reservations.user_id = auth()->id()`, diurutkan terbaru (`created_at DESC`).
- **Response (`200 OK`)**: Paginated list reservasi milik `buyer` yang login.

#### 13. `GET /api/buyer/reservations/{bookingCode}` *(Auth: `buyer` / `admin`)*
- **Aturan**: Mengembalikan detail 1 reservasi milik `auth()->id()`. Mengembalikan `403` jika reservasi milik user lain, `404` jika tidak ditemukan.

#### 14. `PATCH /api/buyer/reservations/{bookingCode}/cancel` *(Auth: `buyer`)*
- **Aturan**:
  - Memastikan `reservation.user_id === auth()->id()` (jika bukan → `403`).
  - Memastikan status saat ini adalah `Pending` (jika sudah `Confirmed`, `Checked In`, `Completed`, atau `Cancelled` → `422`).
  - Mengubah `status_id` menjadi `Cancelled` sehingga slot kamar otomatis kembali tersedia.
- **Response (`200 OK`)**: Mengembalikan objek reservasi terbaru dengan status `Cancelled`.

---

### D. Admin PMS Endpoints (`/api/admin/*` — Wajib `auth:sanctum` + Role `admin`)

> Semua endpoint di bawah prefix `/api/admin/*` otomatis mengembalikan **`401`** jika belum login dan **`403`** jika role adalah `buyer`.

#### 15. `GET /api/admin/dashboard`
- **Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Dashboard metrics retrieved.",
  "data": {
    "kpis": {
      "active_buildings": 3,
      "total_rooms": 6,
      "available_rooms": 6,
      "active_reservations": 4,
      "pending_reservations": 1,
      "occupancy_percent": 17,
      "gross_revenue": 1104.00
    },
    "status_distribution": [
      { "status": "Pending", "color": "coral", "count": 1 },
      { "status": "Confirmed", "color": "ocean", "count": 1 },
      { "status": "Checked In", "color": "ocean-light", "count": 1 },
      { "status": "Completed", "color": "navy", "count": 1 },
      { "status": "Cancelled", "color": "coral-dark", "count": 0 }
    ],
    "upcoming_reservations": []
  }
}
```

#### 16. Buildings CRUD (`/api/admin/buildings`)
- `GET /api/admin/buildings?search=&is_active=` — daftar semua gedung + `rooms_count`.
- `POST /api/admin/buildings` & `PUT /api/admin/buildings/{id}`:
```json
{
  "name": "Marina Azure Suites",
  "number": "BLD-104",
  "city": "Marina Promenade",
  "address": "142 Promenade Boulevard",
  "floors_count": 6,
  "latitude": 25.2048,
  "longitude": 55.2708,
  "is_active": true,
  "description": "Modern waterfront residences."
}
```
- `DELETE /api/admin/buildings/{id}` — menghapus gedung beserta kamar terkait (`200 OK`).

#### 17. Rooms CRUD (`/api/admin/rooms`)
- `GET /api/admin/rooms?search=&building_id=&is_available=` — daftar semua kamar.
- `POST /api/admin/rooms` & `PUT /api/admin/rooms/{id}`:
```json
{
  "building_id": 1,
  "number": 205,
  "name": "Harbor Balcony Suite",
  "floor": 2,
  "people_number": 3,
  "room_price": 155.00,
  "size_sqm": 52,
  "bed_type": "1 King Bed",
  "image": "images/home-page/slider/OIP.jpeg",
  "is_available": true,
  "description": "Sunlit corner suite overlooking the marina."
}
```
- `DELETE /api/admin/rooms/{id}` — menghapus kamar (`200 OK`).

> *(Catatan: Endpoint CRUD `/api/admin/statuses` dan menu System Master `Statuses` di Admin telah dihapus. Nilai status `Pending`, `Confirmed`, `Checked In`, `Completed`, `Cancelled` ditetapkan melalui seeder internal dan digunakan di dropdown status reservasi.)*

#### 18. Reservations Management (`/api/admin/reservations`)
- `GET /api/admin/reservations?search=&status_id=&room_id=` — daftar seluruh reservasi.
- `POST /api/admin/reservations` & `PUT /api/admin/reservations/{id}`:
```json
{
  "room_id": 2,
  "status_id": 2,
  "user_id": 2,
  "guest_name": "Elena Rostova",
  "guest_email": "elena.r@example.com",
  "guest_phone": "+1 (555) 382-9104",
  "guests_count": 2,
  "check_in_date": "2026-12-20",
  "check_out_date": "2026-12-23",
  "check_in_time": "14:00",
  "notes": "Early luggage storage requested."
}
```
- `PATCH /api/admin/reservations/{id}/status`:
```json
{
  "status_id": 3
}
```
- `DELETE /api/admin/reservations/{id}` — menghapus reservasi (`200 OK`).

#### 19. Users Management (`/api/admin/users`)
- `GET /api/admin/users?role=` — daftar akun `admin` & `buyer`.
- `POST /api/admin/users` & `PUT /api/admin/users/{id}`:
```json
{
  "name": "New Buyer",
  "email": "newbuyer@example.com",
  "role": "buyer",
  "password": "password123"
}
```
*(Saat `PUT`, field `password` bersifat opsional; jika dikosongkan, password lama dipertahankan.)*
- `DELETE /api/admin/users/{id}` — menolak (`422`) jika mencoba menghapus akun `admin` yang sedang login.

#### 20. System Settings (`/api/admin/settings`)
- `GET /api/admin/settings` — mengembalikan seluruh key-value konfigurasi.
- `PUT /api/admin/settings`:
```json
{
  "brand_name": "Blue Rent",
  "tagline": "Refined building & room stays designed for effortless comfort.",
  "currency_symbol": "$",
  "tax_rate": 5,
  "default_check_in_time": "14:00",
  "default_check_out_time": "12:00",
  "contact_email": "concierge@bluerent.test",
  "contact_phone": "+1 (555) 234-8910"
}
```
