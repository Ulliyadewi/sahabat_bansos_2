# Setup Supabase untuk Sahabat Bansos

## 1. Siapkan project Supabase
1. Buka Supabase Dashboard dan pilih project Sahabat Bansos.
2. Buka **Connect** lalu pilih **Connection string**.
3. Pilih URI/Session pooler jika jaringan lokal tidak mendukung direct connection IPv6.
4. Catat host, port, database, username, dan password. Jangan membagikan password.

## 2. Buat struktur database
1. Buka **SQL Editor** > **New query**.
2. Jalankan file `supabase_sahabat_bansos_lengkap.sql` dari paket ini.
3. File ini membuat 17 tabel termasuk tabel audit, dokumen, snapshot rule, dan pemetaan rekomendasi.
4. Periksa Table Editor.

Jalankan skrip ini pada database baru/kosong. Jika skema sebelumnya sudah pernah dijalankan, jangan jalankan ulang karena seed dapat bertabrakan dengan data yang ada. Buat backup dan siapkan migrasi upgrade yang sesuai kondisi tabel.

## 3. Siapkan PHP XAMPP
1. Pastikan Apache aktif.
2. Buka `php.ini` yang dipakai XAMPP.
3. Aktifkan ekstensi `pdo_pgsql` dan `pgsql` (hapus tanda `;` di depannya jika tersedia).
4. Restart Apache.
5. Salin `config.local.example.php` menjadi `config.local.php`.
6. Isi kredensial sesuai Supabase **Connect**.
7. Buka `http://localhost/sahabat_bansos_php/`.

## 4. Contoh konfigurasi
```php
$dbHost = 'HOST_DARI_SUPABASE';
$dbPort = 5432; // gunakan port yang ditampilkan Supabase
$dbName = 'postgres';
$dbUser = 'postgres'; // untuk pooler, gunakan username lengkap dari Supabase
$dbPass = 'PASSWORD_DATABASE';
```

## 5. Akun demo
- Masyarakat: `ahmad` / `Demo123!`
- Petugas: `siti` / `Demo123!`
- Admin/Pakar: `admin` / `Demo123!`

## Catatan keamanan
- Jangan commit `config.local.php` ke GitHub.
- Jangan menaruh `service_role` key atau password database di JavaScript/browser.
- Jangan membuka akses tabel warga tanpa kebijakan otorisasi yang tepat.
- File migration SQL lama dalam `database/migrations/` adalah sintaks MySQL dan hanya arsip; jangan jalankan pada PostgreSQL.
- Password demo dan data dummy hanya untuk pengujian.
