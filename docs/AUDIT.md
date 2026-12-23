# Audit 496 — Akun Uji & Referensi Verifikasi

Dokumen ini menyediakan akun uji per role yang di-seed secara idempoten oleh `DatabaseSeeder` untuk keperluan verifikasi dan audit otomatis.

## Akun Uji per Role

Password untuk seluruh akun uji diambil dari environment variable `SEED_PASSWORD` (default pada `backend/.env.example`: `Password123!`).

| Role | Email | Password Env | Keterangan |
|---|---|---|---|
| `student` | `student@volunteermatch.test` | `SEED_PASSWORD` | Akun mahasiswa terhubung dengan kampus uji dan profil student |
| `ngo` | `ngo@volunteermatch.test` | `SEED_PASSWORD` | Akun NGO terverifikasi dengan profil organisasi dan proyek |
| `campus` | `campus@volunteermatch.test` | `SEED_PASSWORD` | Akun kampus untuk verifikasi kredensial dan laporan aktivitas |
| `admin` | `admin@volunteermatch.test` | `SEED_PASSWORD` | Akun administrator platform |

## Menjalankan Seeder

```bash
cd backend
php artisan migrate --seed
```

Seeder bersifat idempoten (`updateOrCreate` / `firstOrCreate`) sehingga aman dijalankan berulang kali.
