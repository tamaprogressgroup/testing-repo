# WMS Laravel Backend Setup

Berikut adalah panduan untuk menginstal dan menjalankan backend WMS berbasis Laravel ini.

## Persyaratan
- PHP >= 8.1
- Composer
- Database (MySQL/MariaDB direkomendasikan)
- Web Server (Nginx/Apache) atau `php artisan serve`

## Langkah-langkah Instalasi

1.  **Clone Repository:**
    ```bash
    git clone [URL_REPOSITORY_GITHUB_ANDA] wms-backend
    cd wms-backend
    ```

2.  **Install Dependencies:**
    ```bash
    composer install
    ```

3.  **Setup Environment File:**
    Salin file `.env.example` menjadi `.env`.
    ```bash
    cp .env.example .env
    ```
    Generate kunci aplikasi:
    ```bash
    php artisan key:generate
    ```
    Buka file `.env` dan konfigurasikan koneksi database Anda (DB_DATABASE, DB_USERNAME, DB_PASSWORD, dll.).

4.  **Jalankan Migrasi Database:**
    Perintah ini akan membuat semua tabel yang diperlukan di database Anda.
    ```bash
    php artisan migrate
    ```

5.  **Jalankan Database Seeder:**
    Perintah ini akan mengisi tabel dengan data awal (roles, user contoh, master data awal).
    ```bash
    php artisan db:seed
    ```

6.  **(Opsional) Setup Sanctum:**
    Jika menggunakan Laravel Sanctum untuk API, pastikan konfigurasi CORS sudah benar di `config/cors.php` agar frontend bisa mengakses API. Tambahkan URL frontend Anda (misal: http://localhost:5173) ke `allowed_origins`.
    ```php
    // config/cors.php
    'allowed_origins' => ['http://localhost:5173'], 
    ```
    Bersihkan cache config setelah mengubah:
    ```bash
    php artisan config:clear
    ```

7.  **Jalankan Server Development:**
    ```bash
    php artisan serve
    ```
    Backend Anda sekarang seharusnya berjalan di `http://localhost:8000`.

---

## Fitur Backend API

Backend ini menyediakan API endpoints untuk sistem Warehouse Management System (WMS), meliputi:

1.  **Autentikasi:**
    * Login pengguna menggunakan Laravel Sanctum (token-based).
    * Logout pengguna.
    * Pengambilan data pengguna yang sedang login beserta rolenya.

2.  **Manajemen Role & User:**
    * Struktur dasar untuk role pengguna (Admin, Purchasing Staff, Warehouse Staff).
    * API mengembalikan role user saat login dan pengambilan data user.

3.  **Master Data:**
    * **Items:** CRUD (Create, Read, Update) untuk data master barang (tanpa Delete). API list mendukung pagination dan search.
    * **Warehouses:** API untuk mendapatkan daftar semua gudang.
    * **Suppliers:** API untuk mendapatkan daftar semua supplier.

4.  **Modul Purchasing:**
    * **Purchase Request (PR):** Full CRUD (Create, Read list & detail, Update status/data, Delete jika belum diproses). Otomatis generate nomor PR.
    * **Purchase Order (PO):** Full CRUD (Create, Read list & detail, Update status/data, Delete jika belum diproses). Bisa dibuat manual atau dikonversi dari PR yang sudah `approved`. Otomatis update status PR menjadi `closed` saat PO dibuat. Otomatis generate nomor PO.

5.  **Modul Inventory Management (FIFO):**
    * **Goods Receipt (GR):** Membuat dokumen GR berdasarkan PO, mencatat barang masuk ke gudang, membuat `Stock Batch` (lapisan stok) sesuai FIFO, update total stok, update status PO (`partially_received` / `fully_received`), dan mencatat histori transaksi. API list & detail GR.
    * **Goods Issue (GI):** Membuat dokumen GI, mengeluarkan barang dari gudang dengan mengambil stok dari `Stock Batch` tertua (FIFO), update total stok, dan mencatat histori transaksi. Validasi stok cukup dilakukan di backend. API list & detail GI.
    * **Goods Transfer (GT):** Membuat dokumen GT, memindahkan stok antar gudang dengan logika GI (keluar dari gudang asal) dan GR (masuk ke gudang tujuan) sambil mempertahankan data `unit_cost` dan `received_at` (FIFO). API list & detail GT.
    * **Stock Inquiry:** API untuk melihat daftar `StockLevel` (total stok per item per gudang) dengan opsi filter berdasarkan item dan/atau gudang.
    * **Stock Card:** API untuk melihat histori transaksi (`InventoryTransaction`) detail per item per gudang (kartu stok).

6.  **Dashboard API:**
    * **KPI Stats:** API untuk mendapatkan ringkasan data (Total Nilai Stok FIFO, Total Kuantitas, Jumlah SKU, Jumlah Open PO).
    * **Daily Movement Chart:** API untuk data grafik pergerakan stok (barang masuk vs keluar) harian selama minggu berjalan (Senin-Minggu).
    * **(Opsional/Sudah dibuat):** API untuk widget Stok Menipis, Stok Tertua (Aging), dan Transaksi Terbaru.