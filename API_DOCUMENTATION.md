# Dokumentasi Spesifikasi REST API - Transport Application

Dokumentasi resmi antarmuka pemrograman aplikasi (API) Transport Application berbasis CodeIgniter 4 + PostgreSQL. Dokumentasi ini merinci seluruh endpoint REST API (`/api/*`), endpoint BFF/Proxy Frontend (`/app-api/*`), autentikasi JWT & API Key, arsitektur Multi-User Database, serta contoh pemanggilan klien.

---

## 1. Informasi Umum & Arsitektur

- **Base URL Server**: `http://127.0.0.1:8082` (atau sesuai `TRANSPORT_API_URL` di `.env`)
- **Prefix REST API**: `/api`
- **Prefix Frontend Proxy (BFF)**: `/app-api` (tanpa token/key di browser; diteruskan oleh server via [`ApiClient.php`](file:///home/azure/client-server-project/transport-aplication/app/Libraries/ApiClient.php))
- **Format Pertukaran Data**: JSON (`application/json`)
- **Controller Terkait**:
  - Autentikasi Admin: [`Auth.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/Api/Auth.php)
  - Bisnis Rute & Rekomendasi: [`Transport.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/Api/Transport.php)
  - CRUD Master Data: [`Moda.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/Api/Moda.php), [`Lokasi.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/Api/Lokasi.php), [`Penyedia.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/Api/Penyedia.php), [`Jadwal.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/Api/Jadwal.php)
  - Frontend API Proxy: [`FrontendApi.php`](file:///home/azure/client-server-project/transport-aplication/app/Controllers/FrontendApi.php)

---

## 2. Autentikasi, Keamanan & Multi-User Database

Sistem menerapkan keamanan berlapis menggunakan **API Key** (untuk akses baca), **JWT Bearer Token** (untuk akses tulis/hapus Admin), **CORS**, serta pemisahan **User Database PostgreSQL (*least privilege*)** melalui [`ApiDbFilter`](file:///home/azure/client-server-project/transport-aplication/app/Filters/ApiDbFilter.php) dan [`DbContext`](file:///home/azure/client-server-project/transport-aplication/app/Libraries/DbContext.php).

### 2.1. Skema Autentikasi per Jenis Akses

| Jenis Akses | Filter | Header Wajib | User Database Aktif |
| :--- | :--- | :--- | :--- |
| **Login Admin** (`POST /api/auth/login`) | - | `Content-Type: application/json` | `user_client` (verifikasi via `.env`) |
| **Baca Data** (`GET /api/*`) | `apikey` | `X-API-KEY: <API_KEY_PUBLIC>` | `user_client` (`SELECT` saja) |
| **Tulis / Hapus** (`POST`, `PUT`, `PATCH`, `DELETE`) | `adminjwt` | `Authorization: Bearer <JWT_TOKEN>` | `user_admin` (`SELECT, INSERT, UPDATE, DELETE`) |

### 2.2. Respons Terkait Autentikasi
- **401 Unauthorized (`X-API-KEY` kosong atau tidak valid)**:
  ```json
  {
    "status": 401,
    "error": "Unauthorized",
    "message": "Header X-API-KEY wajib disertakan."
  }
  ```
- **401 Unauthorized (JWT tidak ada, tidak valid, atau kedaluwarsa)**:
  ```json
  {
    "message": "Token admin tidak valid atau sudah kedaluwarsa."
  }
  ```
- **403 Forbidden (JWT valid namun bukan role `admin`)**:
  ```json
  {
    "message": "Akses memerlukan role admin."
  }
  ```

---

## 3. Ringkasan Seluruh Rute API

### 3.1. Autentikasi Admin
| Method | Endpoint | Handler | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/login` | `Auth::login` | Login admin untuk mendapatkan JWT Bearer Token |

### 3.2. Rute Khusus Transport & Rekomendasi (`/api/transport/*`)
| Method | Endpoint | Autentikasi | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/transport/transports` | `X-API-KEY` | Mengambil seluruh data jenis moda transportasi |
| `GET` | `/api/transport/lokasi` | `X-API-KEY` | Mengambil seluruh data titik lokasi (Bandara, Stasiun, Terminal, dll.) |
| `GET` | `/api/transport/tarif` | `X-API-KEY` | Menghitung jarak dan tarif dengan filter jam berangkat |
| `GET`/`POST`| `/api/transport/rekomendasi-wisata` | `X-API-KEY` | Rekomendasi rute multi-moda (udara + darat) & estimasi biaya PP |

### 3.3. Rute Master Data (`/api/*` RESTful Resource)
| Resource | Method | Endpoint | Autentikasi | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| **Moda** | `GET` | `/api/moda`, `/api/moda/(:id)` | `X-API-KEY` | Daftar / detail moda transportasi |
| | `POST`, `PUT`/`PATCH`, `DELETE` | `/api/moda`, `/api/moda/(:id)` | **Bearer JWT** | Tambah, ubah, hapus moda |
| **Lokasi** | `GET` | `/api/lokasi`, `/api/lokasi/(:id)` | `X-API-KEY` | Daftar (dukung `?q=` & `?tipe=`) / detail lokasi |
| | `POST`, `PUT`/`PATCH`, `DELETE` | `/api/lokasi`, `/api/lokasi/(:id)` | **Bearer JWT** | Tambah, ubah, hapus lokasi *(ACID + trigger log)* |
| **Penyedia** | `GET` | `/api/penyedia`, `/api/penyedia/(:id)` | `X-API-KEY` | Daftar / detail penyedia armada + join moda |
| | `POST`, `PUT`/`PATCH`, `DELETE` | `/api/penyedia`, `/api/penyedia/(:id)` | **Bearer JWT** | Tambah, ubah, hapus penyedia |
| **Jadwal** | `GET` | `/api/jadwal`, `/api/jadwal/(:id)` | `X-API-KEY` | Daftar / detail jadwal via `VIEW v_jadwal_detail` |
| | `POST`, `PUT`/`PATCH`, `DELETE` | `/api/jadwal`, `/api/jadwal/(:id)` | **Bearer JWT** | Tambah, ubah, hapus jadwal *(ACID + trigger log)* |

### 3.4. Rute Frontend Proxy / BFF (`/app-api/*`)
Digunakan oleh halaman web publik ([`index.php`](file:///home/azure/client-server-project/transport-aplication/app/Views/frontend/index.php)) agar klien browser tidak perlu menyimpan `X-API-KEY` maupun terkena masalah CORS ke API eksternal JejakSumut.

| Method | Endpoint | Handler | Sumber Data |
| :--- | :--- | :--- | :--- |
| `GET` | `/app-api/wisata/destinasi` | `FrontendApi::destinasi` | API JejakSumut (`/destinasi`) |
| `GET` | `/app-api/wisata/destinasi/(:segment)` | `FrontendApi::destinasiDetail/$1` | API JejakSumut (`/destinasi/{slug}`) |
| `GET` | `/app-api/wisata/kategori` | `FrontendApi::kategori` | API JejakSumut (`/kategori`) |
| `GET` | `/app-api/wisata/kabupaten-kota` | `FrontendApi::kabupatenKota` | API JejakSumut (`/kabupaten-kota`) |
| `GET` | `/app-api/transport/transports` | `FrontendApi::transports` | Internal `/api/transport/transports` |
| `GET` | `/app-api/transport/lokasi` | `FrontendApi::lokasi` | Internal `/api/transport/lokasi` |
| `GET` | `/app-api/transport/tarif` | `FrontendApi::tarif` | Internal `/api/transport/tarif` |
| `GET` | `/app-api/transport/rekomendasi-wisata` | `FrontendApi::rekomendasiWisata` | Internal `/api/transport/rekomendasi-wisata` |

---

## 4. Spesifikasi Endpoint Autentikasi & Transport

### 4.1. POST `/api/auth/login`
Mengautentikasi akun admin dan menerbitkan JWT Bearer Token (berlaku `1800` detik / 30 menit).

#### Request Body (JSON):
```json
{
  "username": "admin",
  "password": "password_admin"
}
```

#### Response Sukses (200 OK):
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "Bearer",
  "expires_in": 1800
}
```

#### Response Error:
- **400 Bad Request**: `{ "message": "Kirim username dan password dalam format JSON." }`
- **401 Unauthorized**: `{ "message": "Username atau password admin salah." }`
- **503 Service Unavailable**: `{ "message": "Konfigurasi akun admin belum siap." }`

---

### 4.2. GET `/api/transport/transports`
Mengambil semua jenis moda transportasi (`X-API-KEY`).

```json
{
  "status": "success",
  "data": [
    { "id": "1", "jenis": "Pesawat", "created_at": "2026-11-14 10:00:00", "updated_at": "2026-11-14 10:00:00" },
    { "id": "2", "jenis": "Kereta Api", "created_at": "2026-11-14 10:00:00", "updated_at": "2026-11-14 10:00:00" },
    { "id": "3", "jenis": "Bus", "created_at": "2026-11-14 10:00:00", "updated_at": "2026-11-14 10:00:00" }
  ]
}
```

---

### 4.3. GET `/api/transport/lokasi`
Mengambil seluruh titik simpul transportasi (Bandara, Stasiun, Terminal, Halte, Pelabuhan) terurut abjad (A-Z) beserta koordinat dan tipe lokasinya (`X-API-KEY`).

```json
{
  "status": "success",
  "data": [
    {
      "id": "1",
      "nama_lokasi": "Bandara Internasional Kualanamu (KNO)",
      "tipe_lokasi": "bandara",
      "latitude": "3.64220000",
      "longitude": "98.88520000",
      "created_at": "2026-11-22 08:00:00",
      "updated_at": "2026-11-22 08:00:00"
    }
  ]
}
```

---

### 4.4. GET `/api/transport/tarif`
Menghitung jarak antar dua titik lokasi (Haversine Formula), mencocokkan jadwal yang tersedia melalui `v_jadwal_detail`, menyaring berdasarkan jam berangkat (opsional), dan mengurutkan otomatis dari tarif termurah (`X-API-KEY`).

#### Parameter Query:
| Parameter | Tipe | Status | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_asal` | Integer | Opsional* | ID lokasi asal (wajib jika tidak ada `asal`) |
| `id_tujuan` | Integer | Opsional* | ID lokasi tujuan (wajib jika tidak ada `tujuan`) |
| `asal` | String | Opsional* | Nama lokasi asal (wajib jika tidak ada `id_asal`) |
| `tujuan` | String | Opsional* | Nama lokasi tujuan (wajib jika tidak ada `id_tujuan`) |
| `jam` | String | Opsional | Format `HH:MM` (contoh: `08:30`) |

#### Response Sukses (200 OK):
```json
{
  "status": "success",
  "data": {
    "rute": {
      "asal": { "id": 1, "nama_lokasi": "Bandara Internasional Kualanamu (KNO)", "latitude": 3.6422, "longitude": 98.8852 },
      "tujuan": { "id": 2, "nama_lokasi": "Stasiun Medan", "latitude": 3.5908, "longitude": 98.6797 },
      "jarak_km": 23.47,
      "jam_berangkat": "09:00"
    },
    "total_jadwal_tersedia": 1,
    "pilihan_transportasi": [
      {
        "id_jadwal": 1,
        "penyedia": "KA Bandara Railink",
        "jenis_transport": "Kereta Api",
        "jam_berlaku": "05:00 - 20:00",
        "tarif_per_km": 2100,
        "estimasi_tarif": 49300,
        "estimasi_tarif_format": "Rp 49.300"
      }
    ]
  }
}
```

---

### 4.5. GET/POST `/api/transport/rekomendasi-wisata`
Rekomendasi rute multi-moda (penerbangan + darat untuk pengguna luar Sumut, atau darat lokal untuk pengguna di dalam Sumut) beserta kalkulasi `roundtrip` (PP) atau `oneway` (`X-API-KEY`).

#### Parameter (`GET` Query String atau `POST` JSON Body):
| Parameter | Tipe | Wajib | Keterangan |
| :--- | :--- | :--- | :--- |
| `user_lat` | Float | Ya | Latitude GPS posisi pengguna |
| `user_lng` | Float | Ya | Longitude GPS posisi pengguna |
| `wisata_lat`| Float | Ya | Latitude lokasi objek wisata |
| `wisata_lng`| Float | Ya | Longitude lokasi objek wisata |
| `nama_wisata`| String | Tidak | Nama destinasi (default: `'Destinasi Wisata'`) |
| `trip_type` | String | Tidak | `'roundtrip'` (default) atau `'oneway'` |

---

## 5. Spesifikasi Master Data (Resource CRUD)

> [!IMPORTANT]
> Operasi `GET` menggunakan header `X-API-KEY` (`user_client`), sedangkan operasi `POST`, `PUT`, `PATCH`, dan `DELETE` **wajib** menggunakan header `Authorization: Bearer <access_token>` (`user_admin`).

### 5.1. Resource: Moda (`/api/moda`)
| Method | Endpoint | Body (JSON) | Validasi | Response |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/moda`, `/api/moda/(:id)` | - | - | 200 OK / 404 |
| `POST` | `/api/moda` | `{"jenis": "Kapal Feri"}` | `jenis`: required, 2-50 chars, unique | 201 Created |
| `PUT` | `/api/moda/(:id)` | `{"jenis": "Kapal Cepat"}` | `jenis`: min 2 chars | 200 OK |
| `DELETE`| `/api/moda/(:id)` | - | Gagal jika masih dipakai `penyedia` | 200 OK / 409 Conflict |

### 5.2. Resource: Lokasi (`/api/lokasi`)
- **Query Filter `GET /api/lokasi`**: `?q=<kata_kunci>` (pencarian aman via query builder) dan `?tipe=<bandara|stasiun|terminal|halte|pelabuhan>`.
- **Skema Body (`POST` / `PUT`)**:
```json
{
  "nama_lokasi": "Stasiun Tebing Tinggi",
  "tipe_lokasi": "stasiun",
  "latitude": 3.3276,
  "longitude": 99.1625
}
```
- `DELETE /api/lokasi/(:id)`: Menolak dengan `409 Conflict` jika lokasi masih dipakai pada jadwal aktif. Setiap mutasi dibungkus transaksi ACID dan dicatat otomatis oleh trigger `trg_audit_lokasi` ke `lokasi_log`.

### 5.3. Resource: Penyedia (`/api/penyedia`)
- **Skema Body**: `id_transport` (valid ID tabel `transport`), `nama_penyedia` (2-150 chars), `latitude` (opsional), `longitude` (opsional).

### 5.4. Resource: Jadwal (`/api/jadwal`)
- **Read (`GET`)**: Membaca dari `VIEW v_jadwal_detail` yang sudah menggabungkan `penyedia`, `transport`, `lokasi` asal/tujuan, dan kolom `jarak_km` (dihitung oleh `FUNCTION fn_hitung_jarak_km`).
- **Skema Body (`POST` / `PUT`)**: `id_penyedia`, `id_lokasi_asal`, `id_lokasi_tujuan` (harus berbeda), `start_hours`, `ended_hours`, `tarif_per_km` (`> 0`). Setiap mutasi dibungkus transaksi ACID dan dicatat oleh trigger `trg_audit_jadwal` ke `jadwal_log`.

---

## 6. Contoh Pemanggilan Klien (cURL)

```bash
# 1. Login Admin untuk mendapatkan JWT Bearer Token
curl -X POST "http://127.0.0.1:8082/api/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"password_admin"}'

# 2. Mengambil Lokasi dengan filter tipe (Public API Key -> user_client)
curl -X GET "http://127.0.0.1:8082/api/lokasi?tipe=bandara" \
  -H "X-API-KEY: public-transport-read-2026" \
  -H "Accept: application/json"

# 3. Menambahkan Lokasi Baru (Wajib Bearer JWT Token -> user_admin)
curl -X POST "http://127.0.0.1:8082/api/lokasi" \
  -H "Authorization: Bearer <ACCESS_TOKEN_JWT>" \
  -H "Content-Type: application/json" \
  -d '{"nama_lokasi": "Terminal Amplas Medan", "tipe_lokasi": "terminal", "latitude": 3.5353, "longitude": 98.7058}'
```
