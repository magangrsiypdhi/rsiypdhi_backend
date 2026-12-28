# TODO

## 1. Hardcoded & Mock Data

- [ ] **Nama perawat hardcoded**
    - **File:** `app/Http/Services/PasienService.php` (`getRadiologi()`, `getLab()`)
    - **Masalah:** `DB::raw("'RAFIQ' AS PERAWAT_NAME")` masih hardcoded.

- [ ] **Data master masih menggunakan mock**
    - **File:** `app/Http/Helpers/EntryPemeriksaanHelper.php` & `EntryPemeriksaanService`
    - **Masalah:** `mockSearchProcedureMaster()`, `mockSearchMasalahMedis()`, dan `mockSearchDiagnosaMaster()` masih mengembalikan array statis dan masih dipanggil oleh `EntryPemeriksaanService`.

- [ ] **Data dummy & mapping hardcoded pada banner pasien**
    - **File:** `app/Http/Services/BannerPasienService.php`
    - **Masalah:**
        - Nilai statis: `occupation => 'Web Developer'`, `status => 'Aktif'`, `type => 'Rawat Jalan'`, `category => 'Umum'`.
        - Mapping gender, agama, asuransi/BPJS, dan daftar poli HD masih hardcoded.

- [ ] **Asesmen awal dinonaktifkan / fallback hardcoded**
    - **File:** `app/Http/Services/AsesmenAwalService.php`, `AsesmenAwalController`, `InertiaAsesmenAwalController`
    - **Masalah:**
        - `persistAssAwalHd()` masih kosong.
        - `$hdRow = null` pada `getDetailRisikoJatuhGizi()`.
        - `hd_intervensi_suggestions` masih `[]`.
        - Default/fallback user `'SYSTEM'` masih tersebar di beberapa method & controller.

- [ ] **Data radiologi masih memakai data lab**
    - **File:** `app/Http/Controllers/Inertia/InertiaPasienController.php`
    - **Masalah:** `'radiologi' => $labData['data'] ?? []` seharusnya mengambil dari data radiologi.

- [ ] **Stored procedure & penunjang lain**
    - **File:** `app/Http/Services/PasienService.php`
    - **Masalah:** Pemanggilan `'EXEC rs.SP_GET_RME_PENUNJANG_LAIN ?'` masih ditandai hardcoded, dan `getPenunjangLain()` masih berstatus TODO karena tabel belum tersedia.

---

## 2. Bug & Fitur Belum Berjalan (Asesmen Awal)

- [ ] Riwayat penyakit dahulu (insert/update tidak bisa)
- [ ] Riwayat alergi obat dan makanan (insert/update tidak bisa)
- [ ] Riwayat penyakit keluarga (insert/update tidak bisa)
- [ ] Risiko jatuh dewasa _(error jika checkbox dipilih lebih dari 1)_
- [ ] Tindakan keperawatan mandiri _(input riwayat gangguan jiwa tidak bisa disimpan)_

---

## 3. Tabel Belum Tersedia di Database (`rspdhi`)

### Asesmen & Keperawatan

- [ ] `RS_ASS_RAWAT_JALAN_HD`
- [ ] `RS_ASSESMEN_AWAL_HEMODIALISA`
- [ ] `RS_INTERVENSI_KEPERAWATAN`
- [ ] `RS_DATA_INTERVENSI_KEPERAWATAN`

### Pemeriksaan, Tindakan & Master

- [ ] `RS_OPERASI`
- [ ] `RS_PERSALINAN`
- [ ] `RS_PPA`
- [ ] `RS_PENYAKIT`
- [ ] `RS_PROSEDUR`
- [ ] `RS_PERMASALAHAN_MEDIS`

### Resep, Racik & Etiket

- [ ] `RS_ANTRI_RESEP_DETAIL`
- [ ] `RS_ANTRI_RESEP_RACIK_DETAIL`
- [ ] `RS_TEMPLATE_RESEP`
- [ ] `RS_TEMPLATE_RESEP_DETAIL`
- [ ] `RS_TEMPLATE_RACIK`
- [ ] `RS_TEMPLATE_RACIK_DETAIL`
- [ ] `RS_ETIKET`

### Template & Lainnya

- [ ] `RS_TEMPLATE_SASARAN_DOKTER`
- [ ] `RS_TEMPLATE_FREKUENSI_REHAB_MEDIS`
- [ ] `RS_TEMP_TERAPI`
- [ ] `RS_ANTRIAN`
- [ ] `RS_VIA`
- [ ] `RS_CPPT`