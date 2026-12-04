-- Sahabat Bansos — pembatasan penugasan petugas berdasarkan kecamatan.
-- Jalankan SATU KALI melalui Supabase SQL Editor setelah migration
-- 20261203_admin_assignment_and_application_documents.sql.
-- Trigger ini melindungi penugasan meskipun request tidak melalui antarmuka PHP.

BEGIN;

CREATE OR REPLACE FUNCTION public.validate_permohonan_petugas_kecamatan()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_kecamatan text;
    v_kabupaten text;
    v_provinsi text;
BEGIN
    IF NEW.id_petugas IS NULL THEN
        RETURN NEW;
    END IF;

    SELECT kepala.kecamatan_desa, kepala.kabupaten_desa, kepala.provinsi_desa
      INTO v_kecamatan, v_kabupaten, v_provinsi
      FROM public.users petugas
      JOIN public.users kepala
        ON kepala.id_user = petugas.id_kepala_desa
       AND kepala.role = 'masyarakat'
       AND kepala.jenis_akun = 'kepala_desa'
       AND kepala.status_verifikasi = 'terverifikasi'
     WHERE petugas.id_user = NEW.id_petugas
       AND petugas.role = 'petugas';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Petugas harus terhubung dengan akun Kepala Desa yang sudah terverifikasi.';
    END IF;

    IF regexp_replace(regexp_replace(lower(btrim(coalesce(NEW.kecamatan, ''))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g') <> regexp_replace(regexp_replace(lower(btrim(coalesce(v_kecamatan, ''))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
       OR regexp_replace(regexp_replace(lower(btrim(coalesce(NEW.kabupaten_kota, ''))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g') <> regexp_replace(regexp_replace(lower(btrim(coalesce(v_kabupaten, ''))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g')
       OR regexp_replace(regexp_replace(lower(btrim(coalesce(NEW.provinsi, ''))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g') <> regexp_replace(regexp_replace(lower(btrim(coalesce(v_provinsi, ''))), '^(provinsi|kabupaten|kab[.]?|kota|administrasi|kecamatan|kec[.]?|kelurahan|kel[.]?|desa)[[:space:]]*', '', 'i'), '[^a-z0-9]', '', 'g') THEN
        RAISE EXCEPTION 'Penugasan ditolak: petugas hanya dapat menerima permohonan dari kecamatan, kabupaten/kota, dan provinsi wilayah tugasnya.';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_validate_permohonan_petugas_kecamatan ON public.permohonan;

CREATE TRIGGER trg_validate_permohonan_petugas_kecamatan
BEFORE INSERT OR UPDATE OF id_petugas, kecamatan, kabupaten_kota, provinsi
ON public.permohonan
FOR EACH ROW
EXECUTE FUNCTION public.validate_permohonan_petugas_kecamatan();

COMMIT;
