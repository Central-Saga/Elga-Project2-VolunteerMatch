# Product Requirements Document (PRD) — Volunteer Match

## Ringkasan Produk
Volunteer Match adalah platform penghubung mahasiswa (Student), organisasi sosial (NGO), pihak kampus (Campus), dan administrator (Admin) untuk mengelola kegiatan sukarelawan, kehadiran, penyelesaian proyek, serta penerbitan dan verifikasi kredensial volunteer.

## Role Pengguna
1. **Student**: Mengelola profil, melihat proyek terpublikasi, mendaftar proyek, melakukan check-in kehadiran, dan mengakses kredensial.
2. **NGO**: Mengelola profil organisasi, mengajukan verifikasi NGO, membuat/mengajukan proyek, meninjau pendaftar, memvalidasi kehadiran, mengonfirmasi penyelesaian, dan menerbitkan kredensial.
3. **Campus**: Mengelola profil kampus, memverifikasi kredensial mahasiswa, dan melihat/mengekspor laporan aktivitas volunteer.
4. **Admin**: Meninjau pengajuan verifikasi NGO, menyetujui/menolak proyek, mengelola kredensial (termasuk pencabutan), dan mengelola status pengguna.

## Acceptance Criteria

- **AC-01 (Autentikasi & Sesi Aman)**: Pengguna dapat mendaftar (Student/NGO) dan login menggunakan email serta password. Sesi/token disimpan secara aman melalui `httpOnly` cookie dengan masa berlaku terbatas (`sanctum.expiration` terkonfigurasi) dan endpoint terproteksi menolak permintaan tanpa autentikasi dengan status `401`.
- **AC-02 (Otorisasi Berbasis Role & Kepemilikan)**: Setiap endpoint terproteksi memvalidasi role (`student`, `ngo`, `campus`, `admin`) dan kepemilikan resource. Pengguna tidak dapat mengakses atau memodifikasi data milik pengguna lain hanya dengan mengganti ID (ditolak dengan `403` atau `404`).
- **AC-03 (Profil & Verifikasi NGO)**: NGO dapat melengkapi profil dan mengunggah dokumen verifikasi dengan validasi tipe MIME dan ukuran berkas yang aman. Admin dapat menyetujui atau menolak verifikasi NGO.
- **AC-04 (Manajemen Proyek Volunteer)**: NGO dapat membuat proyek (judul, deskripsi, kuota positif, jam volunteer positif, jadwal) dan mengirimkannya untuk ditinjau Admin. Admin dapat menyetujui (`published`) atau menolak proyek.
- **AC-05 (Pendaftaran & Validasi Invariant Bisnis)**: Student dapat melihat proyek berstatus `published` dan mendaftar selama kuota tersedia. Nilai kuota, jam volunteer, atau angka domain negatif ditolak dengan status `422`.
- **AC-06 (Kehadiran & Konfirmasi Penyelesaian)**: Student melakukan check-in pada pendaftaran yang diterima, NGO memvalidasi kehadiran dan mengonfirmasi penyelesaian proyek dengan jam kontribusi yang tercatat akurat tanpa pembulatan float yang merusak presisi.
- **AC-07 (Penerbitan & Verifikasi Kredensial)**: NGO dapat menerbitkan kredensial untuk pendaftaran yang selesai. Publik dan Campus dapat memverifikasi keabsahan kredensial berdasarkan nomor kredensial, dan Admin dapat mencabut kredensial bila diperlukan.
- **AC-08 (Notifikasi & Laporan Kampus)**: Pengguna dapat melihat dan menandai notifikasi sebagai telah dibaca. Campus dapat melihat ringkasan laporan aktivitas volunteer dan mengekspornya.
- **AC-09 (Keamanan & Kebersihan Data)**: Model backend menyembunyikan field sensitif (`password`, `remember_token`, token/secret) melalui `$hidden`, seluruh input divalidasi melalui `FormRequest`, dan frontend memvalidasi respons API pada runtime boundary.
- **AC-10 (Kualitas, Pengujian & Operability)**: Test suite backend (`php artisan test`) dan frontend (`npm test`) berjalan dari nol tanpa error, linter/type-checker (`pint`, `phpstan`, `tsc --noEmit`, `eslint`) bersih, dan proyek dapat dijalankan dari nol mengikuti `README.md`.
