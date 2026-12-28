# Spesifikasi Entry Pemeriksaan Utama (SOAP, Fisik, Rehab, Edukasi & Vital Signs)

Dokumen ini merangkum seluruh operasi database (SQL) yang terjadi pada modul **Entry Pemeriksaan Utama** pada sistem rekam medis rawat jalan.

---

## Daftar Isi

1. [Entry Pemeriksaan Utama](#1-entry-pemeriksaan-utama)
2. [Entry Catatan Penting & Status Pasien](#2-entry-catatan-penting--status-pasien)
3. [Entry Diagnosa & Medical Record](#3-entry-diagnosa--medical-record)
4. [Entry Prosedur ICD-9 & Masalah Medis](#4-entry-prosedur-icd-9--masalah-medis)
5. [Entry Tindakan & Bacaan EKG](#5-entry-tindakan--bacaan-ekg)
6. [Entry Resep & CPPT](#6-entry-resep--cppt)
7. [Ringkasan Tabel yang Terlibat](#ringkasan-tabel-yang-terlibat)

---

## 1. Entry Pemeriksaan Utama

Dipanggil oleh prosedur `isiPeriksa()` setiap kali kolom kehilangan fokus (`LostFocus`) atau saat tombol **Simpan** ditekan.

### 1.1 Cek Keberadaan Data Pemeriksaan & Asesmen Awal

```sql
SELECT * FROM rs_ass_rawat_jalan WHERE trx_id = @TRX_ID;
SELECT trx_id FROM rs_periksa WHERE trx_id = @TRX_ID;
```

### 1.2 Insert Pemeriksaan Baru (`RS_PERIKSA`)

```sql
INSERT INTO rs_periksa (
    TRX_ID, PEMERIKSAAN, DT_PERIKSA, DR_ID, SEQ,
    SUBYEKTIF, OBYEKTIF, ASSESMENT, PLANING,
    tensi, suhu, nadi, resp, bb, tb, nyeri, LK,
    TOLAK_UKUR, MASALAH_MEDIS, INTERVENSI_SPIRITUAL,
    KET_PULANG, KET_INT_SPIRITUAL, KET_PULANG_DETAIL,
    JENIS_KEWASPADAAN, TINGKAT_PENULARAN, RUANG_ISOLASI,
    STATUS_ASSESMEN, DAFTAR_KEBUTUHAN,
    EDUKASI_KEPADA, NAMA_KELUARGA, HUBUNGAN_KELUARGA, ALASAN_EDUKASI,
    KELUHAN_UTAMA, RPS, RPD, RPK, INFORMASI_LAIN,
    PF_KEPALA, PF_LEHER, PF_COR, PF_PULMO, PF_ABDOMEN, PF_EKSTREMIS,
    PF_STATUS_LOKALIS, PF_PEM_LAIN, KEADAAN_UMUM, KESADARAN,
    REHAB_ANJURAN, REHAB_EVALUASI, REHAB_SUSPEK_PENYAKIT_KERJA,
    PF_STATUS_MENTAL, CATATAN_PENTING,
    PREVENTIF, PROMOTIF, REHABILITATIF, KURATIF, PENUNJANG,
    REHAB_FREKUENSI_TINDAKAN_SIKLUS, REHAB_TINDAKAN
) VALUES (
    @TRX_ID, @sNote, @DT_PERIKSA, @sDr, 1,
    @subjAkhir, @objAkhir, @ass, @plan,
    @tensi, @suhu, @nadi, @resp, @bb, @tb, @nyeri, @LK,
    @tolakUkur, @txtMasalahMedis, @Combo1,
    @Combo2, @Text8, @Text9,
    @RiP, @tingkatPenularan, @ruangIsolasi,
    @ket_ass, @kebutuhan,
    @edukasiKepada, @Text13, @Text15, @Text14,
    @subj1, @subj2, @subj3, @subj4, @subj5,
    @obj1, @obj2, @obj3, @obj4, @obj5, @obj6,
    @obj7, @obj8, @Text33, @Text34,
    @anjuran, @evaluasi, @suspekPenyakit,
    @obj10, @TxCatatan,
    @txPreventif, @txPromotif, @txRehab, @sKuratif, @txtPenunjang,
    @fpst, @tindakanRehab
);
```

### 1.3 Update Pemeriksaan (`RS_PERIKSA`)

```sql
UPDATE rs_periksa SET
    PEMERIKSAAN = @sNote,
    DT_PERIKSA = @DT_PERIKSA,
    DR_ID = @sDr,
    SEQ = 1,
    SUBYEKTIF = @subjAkhir,
    OBYEKTIF = @objAkhir,
    ASSESMENT = @ass,
    PLANING = @plan,
    tensi = @tensi, suhu = @suhu, nadi = @nadi, resp = @resp,
    bb = @bb, tb = @tb, nyeri = @nyeri, LK = @LK,
    TOLAK_UKUR = @tolakUkur,
    MASALAH_MEDIS = @txtMasalahMedis,
    INTERVENSI_SPIRITUAL = @Combo1,
    KET_PULANG = @Combo2,
    KET_INT_SPIRITUAL = @Text8,
    KET_PULANG_DETAIL = @Text9,
    JENIS_KEWASPADAAN = @RiP,
    TINGKAT_PENULARAN = @tingkatPenularan,
    RUANG_ISOLASI = @ruangIsolasi,
    STATUS_ASSESMEN = @ket_ass,
    EDUKASI_KEPADA = @edukasiKepada,
    NAMA_KELUARGA = @Text13,
    HUBUNGAN_KELUARGA = @Text15,
    ALASAN_EDUKASI = @Text14,
    KELUHAN_UTAMA = @subj1, RPS = @subj2, RPD = @subj3, RPK = @subj4, INFORMASI_LAIN = @subj5,
    PF_KEPALA = @obj1, PF_LEHER = @obj2, PF_COR = @obj3, PF_PULMO = @obj4,
    PF_ABDOMEN = @obj5, PF_EKSTREMIS = @obj6, PF_STATUS_LOKALIS = @obj7,
    PF_STATUS_MENTAL = @obj10, PF_PEM_LAIN = @obj8, PF_THORAX = @obj9,
    KEADAAN_UMUM = @Text33, KESADARAN = @Text34,
    DAFTAR_KEBUTUHAN = @kebutuhan,
    REHAB_ANJURAN = @anjuran,
    REHAB_EVALUASI = @evaluasi,
    REHAB_SUSPEK_PENYAKIT_KERJA = @suspekPenyakit,
    REHAB_FREKUENSI_TINDAKAN_SIKLUS = @fpst,
    REHAB_TINDAKAN = @tindakanRehab,
    CATATAN_PENTING = @TxCatatan,
    PREVENTIF = @txPreventif,
    PROMOTIF = @txPromotif,
    REHABILITATIF = @txRehab,
    KURATIF = @sKuratif,
    PENUNJANG = @txtPenunjang
WHERE trx_id = @TRX_ID;
```

### 1.4 Update Vital Signs di `RS_PASIEN_MEDIS` (prosedur `updateVS`)

```sql
UPDATE rs_pasien_medis SET
    tensi = @tensi,
    nadi = @nadi,
    suhu = @suhu,
    respirasi = @resp,
    bb = @bb,
    tb = @tb,
    nyeri = @nyeri,
    subjektif = @subj,
    lk = @lk
WHERE medis_id = @TRX_ID;
```

### 1.5 Entry Permintaan Terapi Rehab (FT, OT, TW) & Log Petugas

```sql
-- Jika FT/OT/TW dicentang dan belum ada
INSERT INTO rs_pesan_kontrol (opname_id, tgl, klinik, dokter, send, uji_kepuasan, KET, KETBULAN, NO, SNO)
VALUES (@TRX_ID, @tgl, 'REHABILITASI MEDIS', @sDr, 'no', 'no', 'RMD', @tahunBulan, @NOS, @SNO);

INSERT INTO RS_TEMP_TERAPI (TRX_ID, FT, OT, TW, MODIDATE, KET, KETS, KETBULAN, NO, SNO)
VALUES (@TRX_ID, @FT, @OT, @TW, GETDATE(), 'BLM', 'RMD', @tahunBulan, @NOS, @SNO);

-- Jika sudah ada
UPDATE RS_TEMP_TERAPI SET FT = @FT, OT = @OT, TW = @TW, MODIDATE = GETDATE(), KET = 'BLM'
WHERE trx_id = @TRX_ID;

-- Jika tidak dicentang
DELETE FROM RS_TEMP_TERAPI WHERE trx_id = @TRX_ID;

-- Tracking petugas
INSERT INTO RS_TRACKING_PETUGAS (MEDIS_ID, PETUGAS, TGL_KONTAK, NO_RM, BAGIAN, KETERANGAN)
VALUES (@TRX_ID, @gUSERID, GETDATE(), @noRM, 'RAWAT JALAN', 'PENGISIAN ERM');
```

---

## 2. Entry Catatan Penting & Status Pasien

### 2.1 Catatan Penting (`TxCatatan_LostFocus`)

```sql
UPDATE RS_CATATAN_MEDIS_PASIEN SET STATUS = 0
WHERE PASIEN_ID = @PASIEN_ID AND DOKTER_ID = @sDr;

INSERT INTO RS_CATATAN_MEDIS_PASIEN (PASIEN_ID, DOKTER_ID, CATATAN, STATUS, MODIDATE, MODIBY)
VALUES (@PASIEN_ID, @sDr, @TxCatatan, 1, GETDATE(), @gUSERID);
```

### 2.2 PRMRJ, Kasus Baru/Lama, Kronis/Akut, COVID

```sql
UPDATE RS_PASIEN_MEDIS SET PRMRJ = @val WHERE MEDIS_ID = @TRX_ID;
UPDATE rs_pasien SET prmrj = '1' WHERE pasien_id = @PASIEN_ID;

-- 0 = Baru, 1 = Lama
UPDATE RS_PASIEN_MEDIS SET STATUS_KASUS = @val WHERE MEDIS_ID = @TRX_ID;
UPDATE RS_PASIEN_MEDIS SET STATUS_KRONIS_AKUT = @val WHERE MEDIS_ID = @TRX_ID;

UPDATE RS_PASIEN SET STATUS_COVID = @isiCovid WHERE PASIEN_ID = @PASIEN_ID;
UPDATE RS_PASIEN_MEDIS SET STATUS_COVID = @isiCovid WHERE MEDIS_ID = @TRX_ID;
```

---

## 3. Entry Diagnosa & Medical Record

Dipicu oleh `cmbDiagnosa_Click`.

```sql
INSERT INTO RS_DIAGNOSA (
    DIAGNOSA_ID, SEQ_NO, DIAGNOSA, DIAGNOSA_TYPE, DR_ID, DT_DIAGNOSA,
    MODIBY, MODIDATE, PS, APPROVED, ACTIVE
) VALUES (
    @TRX_ID, @intSeqNo, @sDiagnosa, @tipeRawat, @sDr, @dtDate,
    @gUSERID, GETDATE(), @ps, 0, 1
);

INSERT INTO RS_DIAGNOSA_DOKTER (
    DIAGNOSA_ID, SEQ_NO, DIAGNOSA, DIAGNOSA_TYPE, DR_ID, DT_DIAGNOSA, NOTE,
    MODIBY, MODIDATE, PS, APPROVED, ACTIVE
) VALUES (
    @TRX_ID, @intSeqNo, @sDiagnosa, @tipeRawat, @sDr, @dtDate, @sNote,
    @gUSERID, GETDATE(), @ps, 0, 1
);

INSERT INTO RS_MEDICAL_RECORD (
    PASIEN_ID, SEQ_NO, DATA_MEDIS, NOTE, DT_RECORD, DR_ID,
    MODIBY, MODIDATE, DIAGNOSA_ID, SEQ_NO1
) VALUES (
    @PASIEN_ID, @intSeqNo, @sDiagnosa, @sNote, @dtDate, @sDr,
    @gUSERID, GETDATE(), @TRX_ID, @intSeqNo
);
```

---

## 4. Entry Prosedur ICD-9 & Masalah Medis

Dipicu oleh `Command2_Click` dan `cmdAddPermasalahanMedis_Click`.

```sql
INSERT INTO RS_PROCEDURE_PASIEN (TRX_ID, MODIBY, MODIDATE, nama, ACTIVE)
VALUES (@TRX_ID, @sDr, GETDATE(), @txtProsedur, 1);

INSERT INTO RS_PROCEDURE_PASIEN_DOKTER (TRX_ID, MODIBY, MODIDATE, nama, ACTIVE)
VALUES (@TRX_ID, @sDr, GETDATE(), @txtProsedur, 1);

INSERT INTO RS_PERMASALAHAN_MEDIS_PASIEN (MEDIS_ID, SEQ_NO, NAMA_MASALAH, SASARAN, MODIDATE, MODIBY)
VALUES (@TRX_ID, '', @Text30, @Text32, GETDATE(), @gUSERID);
```

---

## 5. Entry Tindakan & Bacaan EKG

Dipicu oleh `cmbTindakan_Click`, `addTindakanEKG`, dan `bacaanEKG_Click`.

```sql
-- Rawat Jalan
INSERT INTO RS_MEDIS_TINDAKAN (
    MEDIS_ID, SEQ_NO, TINDAKAN_ID, DR_ID, DATE_TIME, NOTE,
    PERAWAT_ID, TINDAKAN_MODE, HARGA, BILL_TYPE, MODIBY, MODIDATE
) VALUES (
    @TRX_ID, @intSeqNo, @sId, @sDr, @dtDate, @sNote,
    NULL, @sTindakanMode, @dPrice, '1', @gUSERID, GETDATE()
);

-- Rawat Inap
INSERT INTO RS_OPNAME_TINDAKAN (
    OPNAME_ID, SEQ_NO, TINDAKAN_ID, DR_ID, DATE_TIME, NOTE,
    PERAWAT_ID, TINDAKAN_MODE, HARGA, BILL_TYPE, MODIBY, MODIDATE
) VALUES (
    @TRX_ID, @intSeqNo, @sId, @sDr, @dtDate, @sNote,
    NULL, @sTindakanMode, @dPrice, '1', @gUSERID, GETDATE()
);

-- Bacaan EKG / Note Tindakan
UPDATE RS_MEDIS_TINDAKAN SET NOTE = @sHasil
WHERE MEDIS_ID = @TRX_ID AND TINDAKAN_ID = 'B10002';

UPDATE rs_periksa SET ekg = @sHasil WHERE trx_id = @TRX_ID;
```

---

## 6. Entry Resep & CPPT

Dipicu oleh `SimpanResep`, `SimpanDetailResep`, dan `simpanCPPT`.

### 6.1 Header Resep

```sql
EXEC rs.SP_SAVE_ANTRI_RESEP @Perawatan, @PASIEN_ID, @TRX_ID, @sDr, @gUSERID, @NM_POLI;

INSERT INTO RS_ANTRI_RESEP (RESEP_ID, RESEP, DOKTER_ID, MODIBY, MODIDATE, KET, PASIEN_ID, APPROVED, RESEP_FIX)
VALUES (@TRX_ID, @txtResep, @sDr, @gUSERID, GETDATE(), @ket, @PASIEN_ID, 0, @txtResep);

UPDATE RS_ANTRI_RESEP SET
    PASIEN_ID = @PASIEN_ID, APPROVED = 0, RESEP_FIX = @txtResep,
    RESEP = @txtResep, DOKTER_ID = @sDr, MODIBY = @gUSERID, MODIDATE = GETDATE()
WHERE RESEP_ID = @TRX_ID;
```

### 6.2 Detail Resep

```sql
INSERT INTO RS_ANTRI_RESEP_DETAIL (
    RESEP_ID, KDOBAT, NAMA, JUMLAH, ATURAN_PAKAI, CATATAN,
    AKTIF, MODIBY, MODIDATE, DESKRIPSI, RAWAT, DR_ID, POLI_ID, JENIS_OBAT, IDANTRI
) VALUES (
    @TRX_ID, @kdObat, @nama, @jumlah, @aturan, @catatan,
    '1', @gUSERID, GETDATE(), @deskripsi, 'RJ', @sDr, @Poli_id, '0', @DouAntriID
);
```

### 6.3 Simpan CPPT

```sql
INSERT INTO rs_cppt (
    opname_id, modidate, ppa, nama, catatan, instruksi, verif, STATUS,
    tensi, suhu, nadi, resp, bb, tb, nyeri, lk, resep, kesadaran,
    tgl_cppt, modiby, subjektif, objektif, asesmen, planing
) VALUES (
    @TRX_ID, GETDATE(), @sIdPPA, @nmDokter, @sNoteCppt, @pP, 'BELUM', 'ACTIVE',
    @tensi, @suhu, @nadi, @resp, @bb, @tb, @nyeri, @LK, @txtResep, @Text34,
    GETDATE(), @gUSERID, @subjAkhir, @objAkhir, @ass, @plan
);
```

---

## Ringkasan Tabel yang Terlibat

| No  | Tabel                          | Fungsi                                          |
| :-- | :----------------------------- | :---------------------------------------------- |
| 1   | `rs_ass_rawat_jalan`           | Cek asesmen awal                                |
| 2   | `rs_periksa`                   | Pemeriksaan utama (SOAP, fisik, rehab, edukasi) |
| 3   | `rs_pasien_medis`              | Vital signs & status pasien                     |
| 4   | `rs_pasien`                    | Status COVID, PRMRJ                             |
| 5   | `rs_pesan_kontrol`             | Permintaan terapi rehab                         |
| 6   | `RS_TEMP_TERAPI`               | Temp terapi FT/OT/TW                            |
| 7   | `RS_TRACKING_PETUGAS`          | Log petugas ERM                                 |
| 8   | `RS_CATATAN_MEDIS_PASIEN`      | Catatan penting                                 |
| 9   | `RS_DIAGNOSA`                  | Diagnosa utama                                  |
| 10  | `RS_DIAGNOSA_DOKTER`           | Diagnosa per dokter                             |
| 11  | `RS_MEDICAL_RECORD`            | Rekam medis                                     |
| 12  | `RS_PROCEDURE_PASIEN`          | Prosedur ICD-9                                  |
| 13  | `RS_PROCEDURE_PASIEN_DOKTER`   | Prosedur per dokter                             |
| 14  | `RS_PERMASALAHAN_MEDIS_PASIEN` | Masalah medis                                   |
| 15  | `RS_MEDIS_TINDAKAN`            | Tindakan rawat jalan                            |
| 16  | `RS_OPNAME_TINDAKAN`           | Tindakan rawat inap                             |
| 17  | `RS_ANTRI_RESEP`               | Header resep                                    |
| 18  | `RS_ANTRI_RESEP_DETAIL`        | Detail resep                                    |
| 19  | `rs_cppt`                      | CPPT                                            |
