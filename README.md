# Sahabat Bansos — PHP + Supabase PostgreSQL

Aplikasi PHP berbasis PDO untuk tiga role (Masyarakat, Petugas, Admin/Pakar), menggunakan PostgreSQL pada Supabase dan mesin inferensi Forward Chaining.

## Struktur penting

- `config.php` — koneksi PDO PostgreSQL ke Supabase.
- `config.local.example.php` — contoh konfigurasi koneksi; salin menjadi `config.local.php`.
- `includes/repository.php` — query database.
- `includes/actions/` — proses login, pengajuan, survei, review, dan pengelolaan rule.
- `includes/inference.php` — mesin Forward Chaining.
- `database/` — dump dan migration MySQL lama sebagai arsip; jangan jalankan di Supabase.
- `supabase_sahabat_bansos_lengkap.sql` — skema PostgreSQL lengkap 17 tabel dan data dummy untuk database Supabase baru.
- `supabase_upgrade_existing_schema.sql` — tambahan tabel/penyesuaian untuk project Supabase yang sudah menjalankan SQL 11 tabel versi sebelumnya.

## Pilih skrip database yang benar

**A. Project Supabase masih kosong**

Jalankan hanya `supabase_sahabat_bansos_lengkap.sql` melalui Supabase Dashboard > SQL Editor.

**B. Sudah menjalankan `supabase_sahabat_bansos_schema_dan_dummy.sql` versi 11 tabel**

Jalankan hanya `supabase_upgrade_existing_schema.sql`. Jangan jalankan skrip lengkap karena seed bisa duplikat.

Jika sudah ada data penting, backup sebelum menjalankan perubahan.

## Konfigurasi PHP di XAMPP

1. Ekstrak folder ke `C:\xampp\htdocs\sahabat_bansos_php`.
2. Aktifkan Apache di XAMPP.
3. Buka `php.ini` XAMPP, aktifkan `extension=pdo_pgsql` dan `extension=pgsql`, lalu restart Apache.
4. Salin `config.local.example.php` menjadi `config.local.php`.
5. Isi kredensial dari Supabase Dashboard > Connect > Connection string:
   - `$dbHost`: host PostgreSQL Supabase.
   - `$dbPort`: port yang diberikan Supabase (umumnya 5432 direct atau 6543 session pooler).
   - `$dbName`: `postgres`.
   - `$dbUser`: username persis seperti connection string.
   - `$dbPass`: database password Supabase.
6. Buka `http://localhost/sahabat_bansos_php/`.

Contoh:
```php
$dbHost = 'HOST_DARI_SUPABASE';
$dbPort = 5432;
$dbName = 'postgres';
$dbUser = 'postgres';
$dbPass = 'PASSWORD_DATABASE';
```

Jika menggunakan Supavisor Session Pooler, salin username dan port persis dari connection string Supabase; jangan mengasumsikan username `postgres` saja.

## Akun demo

Jika menggunakan skrip database lengkap pada database kosong:
- Masyarakat: `ahmad` / `Demo123!`
- Petugas: `siti` / `Demo123!`
- Admin/Pakar: `admin` / `Demo123!`

Akun dan data tersebut hanya data sintetis untuk pengujian.

## Keamanan

- Jangan commit `config.local.php` ke GitHub. File ini sudah masuk `.gitignore`.
- Jangan menaruh password database atau `service_role` key pada JavaScript/browser.
- Gunakan koneksi server-side PHP. Sebelum memakai data warga sungguhan, terapkan prinsip least privilege, tinjau hak akses database, validasi otorisasi setiap endpoint, dan siapkan kebijakan keamanan/RLS yang sesuai.
- Jangan menggunakan akun demo di lingkungan produksi.

## Catatan kompatibilitas

Kode PHP telah dialihkan dari PDO MySQL ke PDO PostgreSQL: koneksi DSN, `ON CONFLICT`, pengambilan ID sequence, dan pengurutan status MySQL `FIELD()` telah disesuaikan. File SQL migration di `database/migrations/` masih berformat MySQL dan hanya disimpan sebagai referensi historis.
