# Database Migration & Mapping Todo List

**Modul:** Pemeriksaan Poli (`FrmRPemeriksaan`), Rekam Medis (`FrmRRekamMedis`), Input Rekam Medis (`FrmRRekamMedisAdd`), & Asesmen Awal

---

## 1. Data Master & Konfigurasi Sistem

- [ ] `RS_PASIEN` _(Semua Modul)_ — Data identitas pasien, nomor RM, alergi, status PRMRJ, status COVID
- [ ] `RS_ASURANSI` _(Semua Modul)_ — Master penjamin / asuransi
- [ ] `RS_DOKTER` _(Pemeriksaan, Rekam Medis, Input RM)_ — Master data dokter, STR/SIP, `ID_BPJS`, pengaturan grup antrian
- [ ] `RS_POLIKLINIK` _(Pemeriksaan, Rekam Medis)_ — Master poliklinik
- [ ] `RS_PERAWAT` _(Rekam Medis, Input RM)_ — Master perawat / petugas penunjang
- [ ] `RS_PPA` _(Input RM)_ — Master Profesional Pemberi Asuhan untuk CPPT
- [ ] `RS_USER` _(Pemeriksaan, Input RM)_ — Master pengguna, grup otoritas, dan autentikasi login
- [ ] `RS_PARAM` _(Pemeriksaan, Input RM, Asesmen Awal)_ — Konfigurasi parameter sistem & template diagnosa intervensi HD
- [ ] `RS_DOKTER_JADWAL` _(Pemeriksaan)_ — Jadwal praktik dokter & aturan wajib asesmen
- [ ] `RS_MASTER_ITEM` _(Pemeriksaan, Input RM, Asesmen Awal)_ — Master item obat, stok, dan harga
- [ ] `RS_ETIKET` _(Input RM)_ — Master aturan pakai / etiket obat
- [ ] `RS_PENYAKIT` _(Input RM)_ — Master kode diagnosa ICD-10
- [ ] `RS_PROSEDUR` _(Input RM)_ — Master kode prosedur ICD-9-CM
- [ ] `RS_TINDAKAN` _(Rekam Medis, Input RM)_ — Master tindakan medis
- [ ] `RS_OPERASI` _(Input RM)_ — Master tindakan operasi
- [ ] `RS_PERSALINAN` _(Input RM)_ — Master tindakan persalinan
- [ ] `RS_LAB_ITEM` _(Rekam Medis)_ — Master item pemeriksaan laboratorium
- [ ] `RS_RADIOLOGI` _(Rekam Medis)_ — Master item pemeriksaan radiologi
- [ ] `RS_DIAGNOSA_KEPERAWATAN` _(Pemeriksaan, Asesmen Awal)_ — Master diagnosa keperawatan
- [ ] `RS_INTERVENSI_KEPERAWATAN` _(Asesmen Awal)_ — Master intervensi keperawatan
- [ ] `RS_STATUS_FUNGSIONAL` _(Pemeriksaan)_ — Master konten edukasi & status fungsional
- [ ] `RS_PERMASALAHAN_MEDIS` _(Input RM)_ — Master daftar permasalahan medis dan sasaran terapi
- [ ] `RS_TEMPLATE_SASARAN_DOKTER` _(Input RM)_ — Template sasaran terapi per dokter
- [ ] `RS_TEMPLATE_FREKUENSI_REHAB_MEDIS` _(Input RM)_ — Master pilihan frekuensi tindakan rehabilitasi medik

## 2. Kunjungan, Antrian & Pelayanan

- [ ] `RS_PASIEN_MEDIS` _(Semua Modul)_ — Transaksi kunjungan rawat jalan, status antrian, vital sign, kasus baru/lama, kronis/akut
- [ ] `RS_PASIEN_OPNAME` _(Pemeriksaan, Rekam Medis)_ — Transaksi kunjungan rawat inap / opname
- [ ] `RS_VIA` _(Input RM)_ — Log jalur pendaftaran kunjungan pasien
- [ ] `RS_ANTRIAN` _(Input RM)_ — Jadwal antrian / jadwal operasi terakhir dokter
- [ ] `ANTRIAN_PENDAFTARAN` _(Pemeriksaan)_ — Log waktu panggilan antrian poli
- [ ] `ANTRIAN_PANGGILAN` _(Pemeriksaan)_ — Antrian display/panggilan suara poli
- [ ] `RS_TRACKING_PETUGAS` _(Pemeriksaan, Input RM)_ — Log audit NIK petugas pengisi vital sign dan ERM
- [ ] `RS_KONSULTASI` _(Pemeriksaan, Input RM)_ — Data rujukan/konsultasi internal antar poli
- [ ] `RS_PESAN_KONTROL` _(Pemeriksaan, Input RM)_ — Data surat kontrol, SKDP, dan rujukan rehabilitasi medik

## 3. Pemeriksaan Klinis, Asesmen, CPPT & Catatan Medis

- [ ] `RS_PERIKSA` _(Semua Modul)_ — Pemeriksaan fisik per organ, SOAP, anamnesis, vital sign, edukasi, rehabilitasi medik
- [ ] `RS_ASS_RAWAT_JALAN` _(Semua Modul)_ — Asesmen awal keperawatan rawat jalan, skor nyeri, psikologis, spiritual, sosial ekonomi, alat bantu, cacat tubuh
- [ ] `RS_ASS_RAWAT_JALAN_HD` _(Asesmen Awal)_ — Asesmen risiko jatuh dan pengkajian nutrisi khusus pasien Hemodialisis
- [ ] `RS_ASSESMEN_AWAL_HEMODIALISA` _(Asesmen Awal)_ — Pengecekan kelengkapan asesmen awal khusus pasien Hemodialisis
- [ ] `RS_CPPT` _(Input RM)_ — Catatan Perkembangan Pasien Terintegrasi
- [ ] `RS_PASIEN_CATATAN_DOKTER` _(Pemeriksaan, Rekam Medis)_ — Catatan khusus pasien per dokter
- [ ] `RS_CATATAN_MEDIS_PASIEN` _(Rekam Medis, Input RM)_ — Catatan medis aktif pasien
- [ ] `RS_MEDICAL_RECORD` _(Rekam Medis, Input RM, Asesmen Awal)_ — Log ringkasan riwayat rekam medis
- [ ] `RS_PERMASALAHAN_MEDIS_PASIEN` _(Rekam Medis, Input RM)_ — Daftar masalah medis dan sasaran pasien
- [ ] `RS_TRIASE` _(Pemeriksaan, Asesmen Awal)_ — Skrining triase pasien (keluhan utama dan vital sign awal)
- [ ] `RS_ASS_GIZI` _(Pemeriksaan, Asesmen Awal)_ — Skrining & asesmen gizi pasien dewasa maupun anak
- [ ] `RS_ASS_JATUH` _(Pemeriksaan, Asesmen Awal)_ — Asesmen risiko jatuh dewasa dan Humpty Dumpty
- [ ] `RS_VAKSIN` _(Pemeriksaan)_ — Pencatatan data vaksinasi
- [ ] `RS_REKONSILIASI_OBAT_RAJAL` _(Pemeriksaan, Asesmen Awal)_ — Daftar rekonsiliasi obat pasien rawat jalan
- [ ] `RS_DATA_DIAGNOSA_KEPERAWATAN` _(Pemeriksaan, Input RM, Asesmen Awal)_ — Inputan diagnosa keperawatan pasien
- [ ] `RS_DATA_INTERVENSI_KEPERAWATAN` _(Asesmen Awal)_ — Inputan intervensi keperawatan pasien

## 4. Diagnosa & Prosedur Medis

- [ ] `RS_DIAGNOSA` _(Semua Modul)_ — Diagnosa ICD-10 (hasil coding / final / salinan riwayat)
- [ ] `RS_DIAGNOSA_DOKTER` _(Rekam Medis, Input RM)_ — Diagnosa inputan langsung dokter
- [ ] `RS_PROCEDURE_PASIEN` _(Rekam Medis, Input RM)_ — Prosedur ICD-9-CM (hasil coding)
- [ ] `RS_PROCEDURE_PASIEN_DOKTER` _(Rekam Medis, Input RM)_ — Prosedur inputan langsung dokter

## 5. Resep, Template Resep, Tindakan & Penunjang Medis

- [ ] `RS_ANTRI_RESEP` _(Pemeriksaan, Rekam Medis, Input RM)_ — Header antrian e-resep elektronik
- [ ] `RS_ANTRI_RESEP_DETAIL` _(Input RM)_ — Detail item obat pada antrian e-resep
- [ ] `RS_ANTRI_RESEP_RACIK_DETAIL` _(Input RM)_ — Komposisi obat racikan pada antrian e-resep
- [ ] `RS_RESEP` _(Rekam Medis, Input RM)_ — Data resep terverifikasi farmasi
- [ ] `RS_TEMPLATE_RESEP` _(Input RM)_ — Header template resep dokter
- [ ] `RS_TEMPLATE_RESEP_DETAIL` _(Input RM)_ — Detail item obat dalam template resep
- [ ] `RS_TEMPLATE_RACIK` _(Input RM)_ — Header template obat racikan dokter
- [ ] `RS_TEMPLATE_RACIK_DETAIL` _(Input RM)_ — Detail komposisi obat dalam template racikan
- [ ] `RS_MEDIS_TINDAKAN` _(Rekam Medis, Input RM)_ — Tindakan medis dan pembacaan EKG rawat jalan
- [ ] `RS_OPNAME_TINDAKAN` _(Rekam Medis, Input RM)_ — Tindakan medis rawat inap
- [ ] `RS_TEMP_TERAPI` _(Input RM)_ — Permintaan terapi rehabilitasi medik (FT, OT, TW)
- [ ] `RS_MEDIS_DETAIL` _(Rekam Medis)_ — Detail order/hasil lab & radiologi rawat jalan
- [ ] `RS_OPNAME_DETAIL` _(Rekam Medis)_ — Detail order/hasil lab & radiologi rawat inap
- [ ] `RS_TEMPLAB` _(Rekam Medis)_ — Header transaksi laboratorium
- [ ] `RS_TEMPLAB_REPORT` _(Rekam Medis)_ — Detail laporan hasil laboratorium
- [ ] `vRad` _(View - Rekam Medis)_ — View hasil radiologi yang sudah selesai

## 6. Medical Check-Up (MCU)

- [ ] `MCU_DETAIL_PENDAFTARAN` _(Rekam Medis)_ — Detail pendaftaran paket MCU
- [ ] `MCU_PEMERIKSAAN_AWAL` _(Rekam Medis)_ — Pemeriksaan fisik awal MCU
- [ ] `MCU_PEMERIKSAAN_DOKTER` _(Rekam Medis)_ — Pemeriksaan dokter & visus MCU

## 7. Kasir, Billing & Klaim BPJS

- [ ] `RS_KASIR` _(Pemeriksaan)_ — Transaksi pembayaran kasir
- [ ] `RS_SEP` _(Pemeriksaan)_ — Data Surat Eligibilitas Peserta BPJS
- [ ] `RS_TRX_PASIEN` _(Rekam Medis)_ — Rincian transaksi billing pasien
- [ ] `INA_PASIEN` _(Rekam Medis)_ — Data registrasi klaim SEP pasien
- [ ] `INA_GROUPER` _(Rekam Medis)_ — Hasil grouping tarif INA-CBGs
- [ ] `INA_DATA_KLAIM` _(Rekam Medis)_ — Rincian komponen tarif klaim rumah sakit

## 8. Stored Procedure & Scalar Function

- [ ] `SP_SAVE_GET_TOKEN_JADWAL_OP` _(Pemeriksaan, Rekam Medis)_
- [ ] `rs.SP_SAVE_PASIEN_ODC` _(Pemeriksaan)_
- [ ] `rs.SP_GET_HISTORY_RAWAT_PASIEN_REV1` _(Rekam Medis)_
- [ ] `SP_GET_PEMERIKSAAN_TERAKHIR` _(Rekam Medis)_
- [ ] `rs.SP_GET_RME_PENUNJANG_LAIN` _(Rekam Medis)_
- [ ] `rs.SP_RANAP_TINDAKAN_OPERASI` _(Rekam Medis)_
- [ ] `rs.SP_GET_ANTRI_RESEP` _(Input RM)_
- [ ] `rs.SP_SAVE_ANTRI_RESEP` _(Input RM)_
- [ ] `rs.SP_GET_CARI_DATA_OBAT_REV` _(Input RM)_
- [ ] `SP_GET_HISTORY_RAWAT_PASIEN` _(Input RM)_
- [ ] `rs.SP_GET_DATA_PEMERIKSAAN_TERAKHIR` _(Input RM)_
- [ ] `rs.SP_GET_CHECK_PESAN_ANTRIAN` _(Input RM)_
- [ ] `rs.SP_SIMPAN_KONSULTASI_JAWABAN_RJ` _(Input RM)_
- [ ] `rs.FN_GET_UMUR_PASIEN_LENGKAP` _(Scalar Function - Rekam Medis)_
- [ ] `RS.FN_GET_ANTRIAN_AKHIR_BARU` _(Scalar Function - Input RM)_
