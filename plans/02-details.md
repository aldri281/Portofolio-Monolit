# Dokumen Detail Proyek (Technical Details)

Dokumen ini merangkum detail arsitektur teknis dan implementasi dari proyek Portofolio Aldri Hardiansyah (Monolit).

## 1. Stack Teknologi (Tech Stack)

Proyek ini dibangun menggunakan arsitektur monolitik modern untuk memastikan performa tinggi, kemudahan integrasi, dan kemudahan dalam deployment.

*   **Backend Framework**: Laravel 11
*   **Frontend Framework**: Vue.js 3 dengan pendekatan **Inertia.js** (Server-driven SPA)
*   **Styling**: Tailwind CSS
*   **Database**: PostgreSQL (di-host menggunakan Supabase)
*   **File Storage**: Supabase Storage / Local Storage (untuk menyimpan gambar arsitektur dan aset proyek)
*   **Deployment**: Vercel (Serverless Environment dengan konfigurasi `vercel.json`)

## 2. Arsitektur Monolitik (Laravel + Inertia)

Alih-alih memisahkan backend (API) dan frontend secara fisik yang memerlukan dua proses deployment berbeda, aplikasi ini digabungkan (Monolit). 
Inertia.js menjembatani Vue.js di frontend dengan Laravel di backend tanpa perlu membangun REST API yang kompleks untuk rendering tampilan. Data dari Controller Laravel langsung diteruskan (di-inject) ke dalam komponen Vue sebagai *props*.

### Keuntungan:
- Single repository, single deployment process (Vercel).
- Tidak perlu manajemen *state* yang rumit seperti Vuex/Pinia secara berlebihan.
- Keamanan bawaan Laravel untuk autentikasi (Sanctum/Session) dapat langsung digunakan di sisi klien.

## 3. Struktur Direktori Utama

*   `app/`: Berisi logika inti aplikasi (Models, Controllers, Middleware).
*   `database/`: File migrasi dan *seeder* untuk mendefinisikan skema database PostgreSQL.
*   `resources/js/`: Tempat menyimpan semua komponen antarmuka Vue.js, konfigurasi Inertia, dan file CSS utama (Tailwind).
*   `routes/web.php`: Tempat mendefinisikan *endpoint* aplikasi yang mengembalikan *render* dari halaman Vue (Inertia::render).
*   `api/index.php`: Entry point khusus untuk environment serverless di Vercel agar dapat menjalankan aplikasi Laravel.
*   `vercel.json`: Konfigurasi *routing* dan pengaturan *build* spesifik untuk Vercel.

## 4. Skema Database Inti (Core Entities)

1.  **Users** (Tabel Autentikasi Admin)
    *   Mengatur akses untuk dashboard admin portofolio.
2.  **Projects** (Tabel Proyek Portofolio)
    *   Kolom utama: `title`, `slug`, `description`, `role`, `tech_stack` (JSON), `featured_image`.
3.  **Project Images** (Tabel Gambar Proyek)
    *   Menyimpan aset gambar atau diagram untuk masing-masing studi kasus proyek (Relasi *One-to-Many* dengan Projects).
4.  **Skills / Toolbox** (Opsional)
    *   Tabel referensi untuk menampilkan keahlian spesifik (seperti Python, PostgreSQL, Docker, dll).

## 5. Flow Deployment (Vercel CI/CD)

Proyek ini di-deploy ke Vercel secara otomatis setiap kali ada pembaruan pada *branch* utama (main/master).
Langkah-langkah di balik layar:
1.  Vercel mengunduh *source code*.
2.  Menjalankan `composer install` (untuk dependensi PHP/Laravel) yang diatur di `api/index.php`.
3.  Menjalankan `npm install` dan `npm run build` menggunakan Vite untuk me-compile aset Vue.js dan Tailwind.
4.  Mengatur rute agar seluruh request diarahkan secara serverless ke Laravel kernel.
5.  Variabel lingkungan (Environment Variables) seperti `DB_URL` diatur pada *dashboard* Vercel untuk mengkoneksikan aplikasi dengan database produksi.
