# 02 - Technical Details

---

## 1. Stack Teknologi

| Layer | Teknologi | Versi |
|---|---|---|
| Backend Framework | Laravel | 11.x |
| Frontend Framework | Vue.js (via Inertia.js) | 3.5 |
| Adapter SPA | Inertia.js | 3.0 |
| Styling | Tailwind CSS | 4.2 |
| Bundler | Vite + `laravel-vite-plugin` | 5.x |
| Database | PostgreSQL | via Supabase |
| Autentikasi API | Laravel Sanctum | 4.0 |
| Deployment | Vercel (Serverless PHP) | `vercel-php@0.9.0` |

---

## 2. Arsitektur Monolitik (Laravel + Inertia)

Proyek ini menggunakan pendekatan **Monolitik** — backend dan frontend berada dalam satu repository, satu proses *build*, dan satu *deployment*.

**Inertia.js** menjembatani kedua sisi:
- Controller Laravel mengembalikan `Inertia::render('NamaPage', $data)`.
- Data diteruskan sebagai *props* ke komponen Vue secara langsung (tanpa REST API terpisah).
- Navigasi antar halaman tetap terasa seperti SPA (*Single Page Application*) tanpa *full page reload*.

### Keuntungan
- Satu repository, satu proses deployment.
- Tidak perlu state management tambahan (Vuex/Pinia) — data langsung dari server.
- Keamanan bawaan Laravel (session, CSRF, middleware `auth`) langsung tersedia.

---

## 3. Struktur Direktori

```
├── api/
│   └── index.php            # Entry point serverless untuk Vercel
├── app/
│   ├── Http/Controllers/    # 7 Controller (Auth, Home, Project, Skill, dll)
│   ├── Models/              # 7 Model Eloquent
│   └── Providers/
├── database/
│   ├── migrations/          # 13 file migrasi
│   └── seeders/
├── resources/
│   ├── css/                 # Tailwind entry point
│   ├── js/
│   │   ├── Components/      # Komponen Vue reusable
│   │   ├── Composables/     # Vue composables
│   │   ├── Layouts/         # Layout utama (Navbar + Footer)
│   │   ├── Pages/           # Halaman publik & admin
│   │   └── Utils/           # Helper functions
│   └── views/               # Blade template (root Inertia)
├── routes/
│   └── web.php              # Definisi semua route
├── vercel.json              # Konfigurasi build & routing Vercel
└── vite.config.js           # Plugin: Tailwind, Laravel, Vue
```

---

## 4. Skema Database

### A. `projects` — Proyek Portofolio
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | Primary key |
| `title` | string | Judul proyek |
| `description` | text | Deskripsi lengkap |
| `tools` | JSON | Daftar teknologi yang digunakan |
| `datastack` | string | Kategori stack data |
| `icon` | string | Ikon representasi proyek |
| `highlights` | JSON | Poin-poin unggulan proyek |
| `repo_link` | string | Link repository GitHub |
| `demo_link` | string | Link demo live |

### B. `project_images` — Gambar Proyek (One-to-Many)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | Primary key |
| `project_id` | foreign key | Relasi ke `projects.id` |
| `image_url` | string | URL gambar / diagram |
| `is_primary` | boolean | Penanda gambar utama |
| `order` | integer | Urutan tampil gambar |

### C. `skills` — Technical Toolbox
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | Primary key |
| `name` | string | Nama skill (PostgreSQL, Python, dll) |
| `category` | string | Kategori (Database, Language, Tool) |
| `icon` | string | Ikon skill |

### D. `certificates` — Sertifikasi
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | Primary key |
| `name` | string | Nama sertifikat |
| `organizer` | string | Penyelenggara |
| `duration` | string | Durasi pelatihan |
| `link` | string | Link verifikasi sertifikat |

### E. `profiles` — Profil Pemilik
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | Primary key |
| `resume_url` | string | Link unduh CV / Resume |
| `tagline` | string | Tagline singkat |
| `bio` | text | Bio lengkap |

### F. `site_settings` — Pengaturan Global Situs
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | Primary key |
| `key` | string (unique) | Identifier pengaturan |
| `value` | text | Nilai pengaturan |
| `type` | string | Tipe data (`text`, `url`, `icon`) |

### G. Tabel Pendukung
- `users` — Autentikasi admin (default Laravel)
- `personal_access_tokens` — Token API (Laravel Sanctum)
- `cache` — Cache driver database
- `jobs` — Antrian background job

---

## 5. Routing

### Public
| Method | URL | Controller | Keterangan |
|---|---|---|---|
| GET | `/` | `HomeController@index` | Halaman utama portofolio |

### Admin (dilindungi middleware `auth`)
| Method | URL | Controller | Keterangan |
|---|---|---|---|
| GET/POST | `/admin/login` | `AuthController` | Halaman & proses login |
| POST | `/admin/logout` | `AuthController` | Proses logout |
| CRUD | `/admin/projects` | `ProjectController` | Kelola proyek |
| CRUD | `/admin/skills` | `SkillController` | Kelola skills |
| CRUD | `/admin/certificates` | `CertificateController` | Kelola sertifikat |
| GET/POST | `/admin/settings` | `SiteSettingController` | Pengaturan situs |

---

## 6. Komponen Frontend

### Halaman Publik (`Pages/index.vue`)
Merender semua section portofolio dalam satu *Single Page* scroll:

| Komponen | Fungsi |
|---|---|
| `HeroSection.vue` | Perkenalan dengan animasi kode & data |
| `ProjectList.vue` | Daftar proyek dengan filter kategori |
| `ProjectDetailPanel.vue` | Panel slide-in untuk detail proyek |
| `SkillList.vue` | Grid Technical Toolbox |
| `CertificateList.vue` | Daftar sertifikasi |

### Halaman Admin (`Pages/admin/`)
| Halaman | Fungsi |
|---|---|
| `login.vue` | Form login admin |
| `projects/` | CRUD proyek (index, create, edit) |
| `skills/` | CRUD skills |
| `certificates/` | CRUD sertifikat |
| `settings.vue` | Edit pengaturan global situs |

### Utilitas
| Komponen | Fungsi |
|---|---|
| `Toast.vue` | Notifikasi feedback setelah aksi CRUD |
| `Layouts/default.vue` | Layout global (Navbar + Footer) |

---

## 7. Konfigurasi Deployment (Vercel)

### `vercel.json`
- **PHP Runtime**: `vercel-php@0.9.0` untuk menjalankan Laravel secara serverless.
- **Static Assets**: File di `/public` (CSS, JS hasil build, gambar) di-serve langsung oleh `@vercel/static`.
- **Catch-all Route**: Semua request lainnya diarahkan ke `api/index.php`.

### `api/index.php` (Serverless Workaround)
Lingkungan serverless Vercel bersifat *read-only*. File ini melakukan:
1. Membuat direktori storage Laravel di `/tmp` (satu-satunya folder yang bisa ditulis).
2. Mengarahkan `APP_STORAGE`, cache config, routes cache, dan logs ke `/tmp/storage`.
3. Memuat `public/index.php` sebagai kernel utama Laravel.

### Environment Variables
Variabel produksi dikelola melalui Vercel Dashboard:
- `APP_KEY`, `APP_ENV`, `APP_URL`
- `DB_CONNECTION`, `DATABASE_URL` (koneksi Supabase)
- `LOG_CHANNEL=stderr`
