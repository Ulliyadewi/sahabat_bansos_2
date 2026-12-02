-- Sahabat Bansos 2
-- Kebijakan: satu kombinasi desa + kecamatan + kabupaten + provinsi
-- hanya memiliki satu akun Kepala Desa yang menunggu/terverifikasi.
--
-- Jalankan sekali pada Supabase SQL Editor setelah memeriksa duplikasi data.
-- Akun yang ditolak tidak mengunci wilayah sehingga pendaftaran ulang dapat dilakukan.

DO $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM public.users
        WHERE jenis_akun = 'kepala_desa'
          AND status_verifikasi IN ('menunggu', 'terverifikasi')
        GROUP BY
            lower(btrim(nama_desa)),
            lower(btrim(kecamatan_desa)),
            lower(btrim(kabupaten_desa)),
            lower(btrim(provinsi_desa))
        HAVING COUNT(*) > 1
    ) THEN
        RAISE EXCEPTION
            'Ditemukan lebih dari satu akun Kepala Desa aktif/menunggu pada wilayah yang sama. Tinjau dan selesaikan duplikasi sebelum menjalankan migration ini.';
    END IF;
END $$;

CREATE UNIQUE INDEX IF NOT EXISTS uq_users_one_active_village_head
ON public.users (
    lower(btrim(nama_desa)),
    lower(btrim(kecamatan_desa)),
    lower(btrim(kabupaten_desa)),
    lower(btrim(provinsi_desa))
)
WHERE jenis_akun = 'kepala_desa'
  AND status_verifikasi IN ('menunggu', 'terverifikasi');
