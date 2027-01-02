# Alur Tombol Gunakan / Copy (Web Laravel + Inertia + React)

Dokumentasi alur kerja empat tombol salin data dari kunjungan lama (`source_trx_id`) ke kunjungan aktif hari ini (`target_trx_id`) pada komponen `riwayat-kunjungan-detail`.

## Aturan Tampil Tombol (Frontend)

- **Gunakan Subjektif & Gunakan Objektif**: tampil di kanan header section `Pemeriksaan` jika data `rsPeriksa` tersedia.
- **Gunakan Diagnosa**: tampil di samping kiri badge total pada section `Diagnosa` jika `diagnosa.dokter.length > 0`.
- **Gunakan Procedure**: tampil di samping kiri badge total pada section `Prosedur` jika `prosedur.dokter.length > 0`.

## Alur Umum Request

1. User klik salah satu tombol di `riwayat-kunjungan-detail`.
2. Frontend memanggil callback (`onGunakanSubjektif`, `onGunakanObjektif`, `onGunakanDiagnosa`, `onGunakanProcedure`) dengan mengirim payload ke endpoint `POST` Laravel di bawah middleware session web (`auth` dan `ensureWebUserMiddleware`), agar autentikasi memakai session Inertia yang sama.
3. Controller meneruskan parameter ke method di `PasienService`.
4. `PasienService` menjalankan query di SQL Server (menggunakan `DB::transaction` untuk operasi multi-tabel).
5. Setelah berhasil, frontend memicu `router.reload` untuk memperbarui prop yang relevan.

Endpoint copy berada di `/dashboard/rawat_jalan/pasien/{pasien_id}/rekam_medis/copy-*`; request harus membawa cookie session dan token CSRF yang dikelola Axios.

## 1. Gunakan Diagnosa (`PasienService::copyDiagnosa`)

**Payload:** `source_trx_id`, `target_trx_id`, `pasien_id`, `dr_id`, `user_id`, `perawatan`.

1. Ambil diagnosa dokter aktif dari kunjungan lama (`rs.RS_DIAGNOSA_DOKTER` dengan `DIAGNOSA_ID = source_trx_id` dan `ACTIVE = 1`).
2. Jika kosong, kembalikan `['status' => false, 'copied' => 0]`.
3. Di dalam `DB::transaction`:
    - Nonaktifkan diagnosa pada kunjungan aktif (`ACTIVE = 0`) di `rs.RS_DIAGNOSA_DOKTER` dan `rs.RS_DIAGNOSA`.
    - Ambil `MAX(SEQ_NO)` dari `rs.RS_DIAGNOSA` untuk `target_trx_id` (default `0`).
    - Loop setiap item (lewati jika kosong atau `"...."`):
        - Tambah `noSeq` sebesar `1`.
        - Set `DIAGNOSA_TYPE`: `2` jika `RJ`, `1` jika `RI`.
        - Set `PS`: `1` untuk item pertama, `0` untuk berikutnya.
        - `INSERT` ke `rs.RS_DIAGNOSA` (`APPROVED = 0`, `ACTIVE = 1`, `STATUS_COPY = 1`).
        - `INSERT` ke `rs.RS_DIAGNOSA_DOKTER` (`APPROVED = 0`, `ACTIVE = 1`).
    - Hapus `rs.RS_MEDICAL_RECORD` untuk `DIAGNOSA_ID = target_trx_id`.
    - Hitung `MAX(SEQ_NO) + 1` berdasarkan `PASIEN_ID`, lalu `INSERT` setiap diagnosa ke `rs.RS_MEDICAL_RECORD` dengan `intSeqNo` yang diincrement setiap baris.
4. Kembalikan `['status' => $copied > 0, 'copied' => $copied]`.

## 2. Gunakan Procedure (`PasienService::copyProcedure`)

**Payload:** `source_trx_id`, `target_trx_id`, `dr_id`, `procedures` (opsional array nama procedure).

1. Jika array `procedures` kosong dan `source_trx_id` ada, ambil daftar `NAMA` dari `rs.RS_PROCEDURE_PASIEN_DOKTER` (`TRX_ID = source_trx_id`, `ACTIVE = 1`).
2. Jika tetap kosong, kembalikan `['status' => false, 'copied' => 0]`.
3. Di dalam `DB::transaction`:
    - Nonaktifkan procedure lama (`ACTIVE = 0`) di `rs.RS_PROCEDURE_PASIEN_DOKTER` dan `rs.RS_PROCEDURE_PASIEN` untuk `target_trx_id`.
    - Loop setiap nama procedure dan `INSERT` ke `rs.RS_PROCEDURE_PASIEN_DOKTER` (`TRX_ID`, `MODIBY = dr_id`, `MODIDATE = GETDATE()`, `NAMA`, `ACTIVE = 1`).
4. Kembalikan `['status' => true, 'copied' => count($inputProcedures)]`.

## 3. Gunakan Subjektif (`PasienService::copySubjektif`)

**Payload:** `source_trx_id`, `target_trx_id`.

1. Validasi `source_trx_id` dan `target_trx_id` tidak kosong.
2. Ambil `KELUHAN_UTAMA`, `RPS`, `RPD`, `rpk`, `INFORMASI_LAIN` dari `rs.RS_PERIKSA` berdasarkan `source_trx_id`.
3. Jika tidak ditemukan, kembalikan `['status' => false]`.
4. Jalankan `updateOrInsert` ke `rs.RS_PERIKSA` dengan kunci `TRX_ID = target_trx_id` untuk kelima kolom tersebut.
5. Kembalikan `['status' => true, 'data' => $source]`.

## 4. Gunakan Objektif (`PasienService::copyObjektif`)

**Payload:** `source_trx_id`, `target_trx_id`.

1. Validasi `source_trx_id` dan `target_trx_id` tidak kosong.
2. Ambil `PF_KEPALA`, `PF_LEHER`, `PF_COR`, `PF_PULMO`, `PF_ABDOMEN`, `PF_EKSTREMIS`, `PF_STATUS_LOKALIS`, `PF_PEM_LAIN` dari `rs.RS_PERIKSA` berdasarkan `source_trx_id`.
3. Jika tidak ditemukan, kembalikan `['status' => false]`.
4. Jalankan `updateOrInsert` ke `rs.RS_PERIKSA` dengan kunci `TRX_ID = target_trx_id` untuk kedelapan kolom tersebut.
5. Kembalikan `['status' => true, 'data' => $source]`.
