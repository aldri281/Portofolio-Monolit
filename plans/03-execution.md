# 03 - Step-by-Step Execution Log

---

## FASE 1: Inisialisasi & Setup Project

### Step 1.1 — Buat Project Laravel 11
Inisialisasi project Laravel baru menggunakan Composer.
```bash
composer create-project laravel/laravel .
```

### Step 1.2 — Install Package Inertia.js (Server-side)
Menginstall adapter Inertia untuk Laravel agar backend bisa me-render halaman Vue.
```bash
composer require inertiajs/inertia-laravel
```

### Step 1.3 — Install Package Frontend (Vue + Inertia + Tailwind)
Menginstall semua dependensi sisi frontend menggunakan NPM.
```bash
npm install @inertiajs/vue3 vue @vitejs/plugin-vue @tailwindcss/vite tailwindcss
```

### Step 1.4 — Konfigurasi Vite (`vite.config.js`)
Menambahkan plugin Vue, Tailwind, dan mengonfigurasi alias `@` untuk path resolution ke `resources/js`.
```js
// Plugins yang digunakan: tailwindcss(), laravel(), vue()
// Alias: '@' -> '/resources/js'
```

### Step 1.5 — Setup Root Template Inertia (`resources/views/app.blade.php`)
Menyiapkan template Blade yang menjadi titik masuk Inertia untuk merender aplikasi Vue.

---

## FASE 2: Desain Database & Migrasi

Semua tabel dirancang menggunakan sistem migrasi Laravel (urutan dibuat berdasarkan `timestamp` file).

### Step 2.1 — Tabel Inti (Default Laravel)
Tabel ini di-generate otomatis saat `laravel new`:
- `users` — Autentikasi admin
- `cache` — Cache database driver
- `jobs` — Background job queue

### Step 2.2 — `personal_access_tokens`
Dibuat untuk kebutuhan **Laravel Sanctum** (API token authentication).
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

### Step 2.3 — `projects` & `skills`
Dua tabel utama konten portofolio:
- **`projects`**: `title`, `description`, `image`, `tools` (JSON), `datastack`, `repo_link`, `demo_link`
- **`skills`**: Kolom untuk menyimpan data Technical Toolbox

### Step 2.4 — `certificates`
Tabel untuk menyimpan data sertifikasi dan pencapaian.

### Step 2.5 — `profiles`
Tabel untuk menyimpan informasi profil pemilik portofolio.

### Step 2.6 — `project_images` & Hapus Kolom `image`
Memisahkan gambar dari tabel `projects` menjadi tabel relasional tersendiri (**One-to-Many**):
- Migration `create_project_images_table` → menyimpan banyak gambar per proyek
- Migration `remove_image_from_projects_table` → menghapus kolom `image` yang sudah tidak relevan

### Step 2.7 — Tambah Kolom `icon` ke `projects`
Menambahkan kolom `icon` untuk menyimpan ikon representasi per proyek.

### Step 2.8 — Tambah Kolom `highlights` ke `projects`
Menambahkan kolom `highlights` (JSON) untuk menyimpan poin-poin unggulan tiap proyek secara terstruktur.

### Step 2.9 — `site_settings`
Tabel konfigurasi global situs (judul halaman, teks badge, subjudul section, dll) agar dapat diubah dari admin panel tanpa perlu coding ulang.

### Step 2.10 — Jalankan Semua Migrasi
```bash
php artisan migrate
```

---

## FASE 3: Backend (Models, Controllers, Routes)

### Step 3.1 — Buat Models dengan Relasi
| Model | Relasi / Catatan |
|---|---|
| `User` | Default Laravel Auth |
| `Project` | `hasMany(ProjectImage)` |
| `ProjectImage` | `belongsTo(Project)` |
| `Skill` | - |
| `Certificate` | - |
| `Profile` | - |
| `SiteSetting` | - |

### Step 3.2 — Buat Controllers
| Controller | Fungsi |
|---|---|
| `AuthController` | `showLogin`, `login`, `logout` |
| `HomeController` | Render halaman utama publik dengan semua data |
| `ProjectController` | CRUD lengkap untuk proyek |
| `SkillController` | CRUD untuk skills |
| `CertificateController` | CRUD untuk sertifikat |
| `SiteSettingController` | `index` & `update` untuk pengaturan global situs |
| `ProfileController` | Manajemen profil |

### Step 3.3 — Definisi Routes (`routes/web.php`)
Membagi routes menjadi dua kelompok:
1. **Public Route**: `GET /` → `HomeController@index`
2. **Admin Routes** (dilindungi middleware `auth`):
   - `GET|POST /admin/projects`
   - `GET|POST /admin/skills`
   - `GET|POST /admin/certificates`
   - `GET|POST /admin/settings`
   - `POST /admin/logout`

---

## FASE 4: Frontend (Vue.js Komponen & Halaman)

### Step 4.1 — Setup `app.js` (Entry Point Inertia)
Mengonfigurasi Inertia di sisi klien Vue:
- Mount aplikasi ke DOM
- Setup plugin Inertia
- Lazy-load halaman Vue secara otomatis

### Step 4.2 — Buat Layout (`resources/js/Layouts/`)
Layout utama (`default.vue`) berisi Navbar dan Footer global yang menarik data dinamis dari `SiteSetting`.

### Step 4.3 — Buat Komponen Utama (`resources/js/Components/`)
| Komponen | Deskripsi |
|---|---|
| `HeroSection.vue` | Tampilan hero dengan ilustrasi kode & data animasi, judul dinamis |
| `ProjectList.vue` | Grid/list semua proyek dengan filter & panel detail |
| `ProjectDetailPanel.vue` | Panel slide-in untuk detail proyek (gambar, highlights, tools) |
| `SkillList.vue` | Tampilan Technical Toolbox / daftar keahlian |
| `CertificateList.vue` | Tampilan daftar sertifikat |
| `Toast.vue` | Notifikasi global untuk feedback aksi CRUD di admin |

### Step 4.4 — Buat Halaman Publik (`resources/js/Pages/index.vue`)
Halaman utama (`/`) yang mengassemble semua komponen publik.

### Step 4.5 — Buat Halaman Admin (`resources/js/Pages/admin/`)
| Halaman | Route |
|---|---|
| `login.vue` | `/admin/login` |
| `projects/index.vue` | `/admin/projects` |
| `projects/create.vue` | `/admin/projects/create` |
| `projects/edit.vue` | `/admin/projects/{id}/edit` |
| `skills/index.vue` | `/admin/skills` |
| `certificates/index.vue` | `/admin/certificates` |
| `settings.vue` | `/admin/settings` |

---

## FASE 5: Fitur Site Settings (Dynamic Content)

> Ini adalah fase terakhir yang sudah hampir selesai (1 task tersisa: final testing).

### Step 5.1 — Migration, Model, Controller `SiteSetting`
Buat skema database dan logika backend untuk mengambil dan menyimpan pengaturan situs.

### Step 5.2 — Seeder Default Value
Mengisi tabel `site_settings` dengan nilai-nilai awal agar situs tidak kosong saat pertama kali dijalankan.
```bash
php artisan db:seed
```

### Step 5.3 — Buka API Endpoint GET & PUT
Menghubungkan route admin ke `SiteSettingController` untuk membaca dan memperbarui settings.

### Step 5.4 — Komponen Dinamis di Frontend
- `HeroSection.vue` → teks judul, posisi ikon, badge text
- `ProjectList.vue`, `SkillList.vue`, `CertificateList.vue` → sub-judul section
- `default.vue` (Navbar & Footer) → nama situs

### Step 5.5 — Halaman Admin `/admin/settings`
Membuat form UI untuk mengedit semua nilai settings dari dashboard admin.

### Step 5.6 — Final Testing
- Test alur: simpan form di admin → perubahan muncul di halaman user.

---

## FASE 6: Konfigurasi Deployment (Vercel)

### Step 6.1 — Buat File `vercel.json`
Mengatur konfigurasi build dan routing untuk environment serverless Vercel:
- PHP di-handle oleh runtime `vercel-php@0.9.0`
- Aset statis (CSS, JS, gambar) di-serve langsung dari `/public`
- Semua request lain diarahkan ke `api/index.php`

### Step 6.2 — Buat File `api/index.php` (Serverless Entry Point)
Laravel tidak bisa langsung berjalan di Vercel karena filesystem-nya *read-only*. File ini dibuat untuk:
- Membuat direktori storage yang dibutuhkan Laravel di `/tmp` (satu-satunya folder yang bisa ditulis)
- Mengarahkan path storage, cache, dan bootstrap ke `/tmp`
- Memuat `public/index.php` sebagai kernel utama Laravel

### Step 6.3 — Konfigurasi Environment Variables di Vercel
Variabel produksi (seperti `APP_KEY`, `DB_URL` Supabase, dll) diisi langsung di Vercel Dashboard, terpisah dari file `.env`.

### Step 6.4 — Setup `.vercelignore`
Mengecualikan file yang tidak perlu ikut di-deploy (seperti `node_modules`, `tests`, dll) untuk mempercepat proses deployment.