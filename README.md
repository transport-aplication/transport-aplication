# Transport Application — Backend & REST API Platform

Platform backend berbasis **CodeIgniter 4 (PHP)** yang menyediakan layanan web portal serta antarmuka **REST API** untuk sistem transportasi terintegrasi dan konektivitas pariwisata di Sumatera Utara.

Aplikasi ini mengintegrasikan data simpul transit (Bandara, Stasiun Kereta Api, Terminal Bus), jadwal operasional armada, perhitungan jarak & tarif otomatis, serta rekomendasi rute multi-moda cerdas yang terhubung dengan API pariwisata [JejakSumut](https://api-jejaksumut.vulnera.web.id).

---

## 📌 Fitur Utama

1. **Smart Multi-Moda Trip Recommendation (`/api/transport/rekomendasi-wisata`)**:
   - Mendeteksi titik koordinat pengguna (apakah di dalam atau di luar wilayah Sumatera Utara).
   - **Luar Sumut** (misal: Jakarta, Surabaya): Sistem secara otomatis mencarikan bandara terdekat pengguna $\rightarrow$ penerbangan ke gerbang Sumut (Bandara Kualanamu `KNO` atau Silangit `DTB`) $\rightarrow$ dilanjutkan transportasi darat (Kereta Api / Bus DAMRI / Shuttle) langsung ke lokasi wisata.
   - **Dalam Sumut**: Merutekan langsung simpul stasiun/terminal terdekat menuju objek wisata.
   - Menghitung estimasi rute **Pulang-Pergi (Roundtrip / PP)** atau **Sekali Jalan (Oneway)** lengkap dengan total biaya perjalanan termurah.

2. **Kalkulator Jarak & Tarif Antar Titik (`/api/transport/tarif`)**:
   - Menghitung jarak geodesic antar simpul simetris (menggunakan formula *Haversine* berbasis koordinat latitude & longitude).
   - Filter jam keberangkatan aktif (mencocokkan jadwal operasional armada).
   - Mengurutkan pilihan armada secara otomatis dari estimasi tarif termurah.

3. **Master Data Transportasi (CRUD Resource)**:
   - **Moda Transportasi**: Pesawat Terbang, Kereta Api, Bus, Shuttle.
   - **Titik Lokasi Simpul**: Bandara Internasional Kualanamu, Bandara Internasional Silangit, Stasiun Medan, Terminal Sosor Saba Parapat, dll.
   - **Penyedia Armada**: Garuda Indonesia, Batik Air, PT KAI, KA Bandara Railink, DAMRI, dll.
   - **Jadwal & Tarif**: Tarif per kilometer dan rentang jam aktif operasional.

4. **Integrasi Data Pariwisata (Proxy JejakSumut)**:
   - Katalog objek wisata alam, sejarah, budaya, dan religi di Sumatera Utara.
   - Proxy aman untuk filter kategori, kabupaten/kota, dan harga tiket masuk.

---

## 🛠️ Arsitektur & Teknologi

- **Framework**: CodeIgniter 4 (PHP 8.2+)
- **Database**: PostgreSQL
- **Frontend Web**: HTML5, Modern CSS, Vanilla JS, & Leaflet.js Interactive Map
- **Keamanan API**: API key baca dan JWT admin & Cross-Origin Resource Sharing (CORS)

---

## 🔐 Autentikasi & Level Hak Akses API

| Operasi | Akses |
| --- | --- |
| GET data dan POST rekomendasi wisata | API key baca pada header `X-API-KEY`. |
| POST `/api/auth/login` | Username dan password admin untuk memperoleh JWT selama 30 menit. |
| Tambah, ubah, dan hapus moda, lokasi, penyedia, atau jadwal | JWT dengan role `admin` pada header `Authorization: Bearer <token>`. |

Atur `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`, dan `JWT_SECRET` pada environment privat server API. Panel menyimpan JWT di sesi server. [Panduan autentikasi API](API_DOCUMENTATION.md#2-autentikasi-api)

---

## 🌐 Dokumentasi Endpoint REST API

Dokumentasi spesifikasi lengkap payload dan format JSON dapat dibaca di [API_DOCUMENTATION.md](API_DOCUMENTATION.md).

### Ringkasan Rute Utama:
* `GET  /api/transport/transports` — Daftar jenis moda transportasi.
* `GET  /api/transport/lokasi` — Titik simpul transit terurut A-Z beserta koordinat GPS.
* `GET  /api/transport/tarif?id_asal=...&id_tujuan=...&jam=08:30` — Hitung jarak & tarif armada aktif.
* `POST /api/transport/rekomendasi-wisata` — Rekomendasi rute multi-moda dari GPS user ke objek wisata.
* `GET  /api/moda`, `POST /api/moda`, `PUT /api/moda/(:id)`, `DELETE /api/moda/(:id)` — CRUD Moda.
* `GET  /api/lokasi`, `POST /api/lokasi`, `PUT /api/lokasi/(:id)`, `DELETE /api/lokasi/(:id)` — CRUD Lokasi.
* `GET  /api/penyedia`, `POST /api/penyedia`, `PUT /api/penyedia/(:id)`, `DELETE /api/penyedia/(:id)` — CRUD Penyedia.
* `GET  /api/jadwal`, `POST /api/jadwal`, `PUT /api/jadwal/(:id)`, `DELETE /api/jadwal/(:id)` — CRUD Jadwal.

---

## 🚀 Panduan Menjalankan Server Lokal

### 1. Kebutuhan Sistem
* PHP 8.2 atau lebih baru (dengan ekstensi `intl`, `mbstring`, `curl`, `pdo_pgsql` atau `mysqli`).
* PostgreSQL.
* Composer.

### 2. Langkah Setup
1. Masuk ke direktori:
   ```bash
   cd transport-aplication
   ```
2. Salin environment file dan sesuaikan kredensial database:
   ```bash
   composer install
   cp env .env
   ```
3. Konfigurasi database di `.env`:
   ```env
   CI_ENVIRONMENT = development
   database.default.hostname = 127.0.0.1
   database.default.database = transport_aplication
   database.default.username = postgres
   database.default.password = postgres
   database.default.DBDriver = Postgre
   database.default.port = 5432
   ```
4. Jalankan migrasi dan seeder database:
   ```bash
   php spark migrate
   php spark db:seed DatabaseSeeder
   ```
5. Nyalakan development server:
   ```bash
   php spark serve --port 8080
   ```
   Untuk menjalankan panel melalui `spark serve`, jalankan proses API kedua di terminal terpisah dengan `php spark serve --host 127.0.0.1 --port 8082`. Atur `TRANSPORT_API_URL=http://127.0.0.1:8082/api` pada proses portal dan gunakan database serta API key baca yang sama.

   Web portal dapat diakses di `http://localhost:8080` dan REST API di `http://localhost:8080/api`.

---

## 📱 Klien Terkait

Aplikasi mobile Android yang terhubung ke backend ini tersedia di folder:
* **[transport_aplication_android](../transport_aplication_android)** — Klien mobile berbasis Flutter.
