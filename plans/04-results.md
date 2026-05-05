# 04 - Project Results & Reflection

Dokumen ini merangkum hasil akhir dari proyek pembuatan website portofolio serta refleksi (pembelajaran) selama proses pengembangannya.

---

## 1. Final Screenshots

*(Catatan: Bagian ini merupakan *placeholder* (tempat penampung). Silakan ganti URL gambar di bawah ini dengan *screenshot* asli dari aplikasi setelah Anda memublikasikannya).*

### A. Publik: Hero Section
*(Menampilkan perkenalan utama dengan ilustrasi kode dan data)*
![Hero Section](./images/screenshot-hero.png)

### B. Publik: Project Showcase
*(Menampilkan daftar proyek dengan filter dan panel detail yang berisi diagram arsitektur data)*
![Project List](./images/screenshot-projects.png)

### C. Publik: Technical Toolbox
*(Menampilkan keahlian database, bahasa pemrograman, dan tools lainnya)*
![Technical Toolbox](./images/screenshot-skills.png)
![Certificates & Training](./images/screenshot-certificates.png)

### D. Admin: Dashboard & Manajemen Konten
*(Menampilkan halaman internal untuk menambah/mengedit proyek, sertifikat, dan pengaturan situs)*
![Admin Dashboard](./images/screenshot-admin.png)

---

## 2. Project Reflection

Bagian ini mencatat hal-hal yang berjalan dengan baik, tantangan yang dihadapi, serta rencana perbaikan di masa depan.

### Apa yang Berjalan dengan Baik (What Went Well)
1. **Penyederhanaan Arsitektur (Konsolidasi)**: Migrasi dari arsitektur terpisah (Nuxt.js + Laravel) menjadi **Monolitik (Laravel + Inertia.js + Vue.js)** sangat mempermudah proses pengembangan dan manajemen *state*. Data dikirim langsung melalui *props*, menghilangkan kebutuhan pembuatan API endpoint yang berlebihan untuk *frontend*.
2. **Dynamic Site Settings**: Pembuatan fitur `SiteSettings` memungkinkan perubahan teks-teks global (seperti *badge hero*, sub-judul seksi, nama situs) langsung melalui *Admin Panel* tanpa perlu mengubah kode dan melakukan *deployment* ulang.
3. **Desain UI yang Profesional**: Berhasil mengimplementasikan tema *dark-mode* premium yang mencerminkan profesionalisme sebagai Data Engineer, lengkap dengan animasi halus pada komponen `HeroSection` dan `ProjectDetailPanel`.

### Tantangan yang Dihadapi (Challenges & Solutions)
1. **Deployment Vercel untuk Laravel**: 
   - **Masalah**: Mendapatkan error `500 Internal Server Error` karena lingkungan *serverless* Vercel bersifat *read-only* (hanya-baca), sehingga Laravel gagal menulis file *cache*, *sessions*, dan *logs*.
   - **Solusi**: Menggunakan konfigurasi `api/index.php` khusus untuk mengalihkan direktori penyimpanan Laravel (Storage, Cache, Bootstrap) secara dinamis ke folder `/tmp` (satu-satunya folder yang bisa ditulis di Vercel).
2. **Manajemen Sesi dan Error (Inertia Flash)**:
   - **Masalah**: Penggunaan *session-flash redirects* standar terkadang tidak konsisten saat memicu notifikasi (Toast) pada operasi CRUD di mode *serverless*.
   - **Solusi**: Memperbaiki alur autentikasi dan penanganan status HTTP secara lebih kuat sehingga *error reporting* dan respon berhasil dapat ditangkap oleh *frontend* secara lebih reliabel.

### Rencana Perbaikan ke Depan (Future Improvements)
1. **Automated Testing**: Menambahkan pengujian otomatis (seperti *PHPUnit* untuk backend dan pengujian komponen untuk Vue) yang berjalan setiap kali *commit* dilakukan ke repositori.
2. **Optimasi Gambar Arsitektur**: Menerapkan konversi format otomatis (misalnya ke WebP) untuk diagram arsitektur data yang kompleks (seperti pada Sigesit Juara) agar performa *loading* halaman tetap cepat.
3. **Analitik Publik**: Menambahkan *tracker* pengunjung yang ringan (seperti Vercel Analytics atau umami) untuk memantau seberapa banyak *recruiter* atau pengguna yang melihat portofolio ini.
