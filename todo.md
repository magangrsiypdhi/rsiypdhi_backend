# TODO

## Hardcoded

- [ ] **Nama perawat hardcoded** — `app/Http/Services/PasienService.php` (`getRadiologi()` dan `getLab()`): `DB::raw("'RAFIQ' AS PERAWAT_NAME")` masih hardcoded.
- [ ] **Data master masih mock** — `app/Http/Helpers/EntryPemeriksaanHelper.php`: `mockSearchProcedureMaster()`, `mockSearchMasalahMedis()`, dan `mockSearchDiagnosaMaster()` masih mengembalikan array statis; `EntryPemeriksaanService` masih memanggil method mock tersebut.
- [ ] **Data dummy & mapping hardcoded pada banner pasien** — `app/Http/Services/BannerPasienService.php`: `occupation => 'Web Developer'`, `status => 'Aktif'`, `type => 'Rawat Jalan'`, `category => 'Umum'`, mapping gender, agama, asuransi/BPJS, dan daftar poli HD masih hardcoded.
- [ ] **Asesmen awal masih dinonaktifkan/fallback hardcoded** — `app/Http/Services/AsesmenAwalService.php`: `persistAssAwalHd()` masih kosong, `$hdRow = null` pada `getDetailRisikoJatuhGizi()`, default user `'SYSTEM'` di beberapa method, serta `hd_intervensi_suggestions` masih `[]`; fallback `'SYSTEM'` juga ada di `AsesmenAwalController` dan `InertiaAsesmenAwalController`.
- [ ] **Radiologi masih memakai data lab** — `app/Http/Controllers/Inertia/InertiaPasienController.php`: `'radiologi' => $labData['data'] ?? []` seharusnya memakai data radiologi.
- [ ] **Stored procedure & TODO penunjang lain** — `app/Http/Services/PasienService.php`: pemanggilan `'EXEC rs.SP_GET_RME_PENUNJANG_LAIN ?'` masih ditandai hardcoded, dan `getPenunjangLain()` masih TODO karena tabel belum tersedia.

## Tabel Belum Ada di Database (`rspdhi`)

### Asesmen & Keperawatan
- [ ] `RS_ASS_RAWAT_JALAN_HD`
- [ ] `RS_ASSESMEN_AWAL_HEMODIALISA`
- [ ] `RS_INTERVENSI_KEPERAWATAN`
- [ ] `RS_DATA_INTERVENSI_KEPERAWATAN`

### Pemeriksaan, Tindakan, Master & Lainnya
- [ ] `RS_OPERASI`
- [ ] `RS_PERSALINAN`
- [ ] `RS_PPA`
- [ ] `RS_PENYAKIT`
- [ ] `RS_PROSEDUR`
- [ ] `RS_PERMASALAHAN_MEDIS`
- [ ] `RS_TEMPLATE_SASARAN_DOKTER`
- [ ] `RS_TEMPLATE_FREKUENSI_REHAB_MEDIS`
- [ ] `RS_TEMP_TERAPI`
- [ ] `RS_ANTRIAN`
- [ ] `RS_VIA`
- [ ] `RS_CPPT`
- [ ] `RS_ETIKET`
- [ ] `RS_ANTRI_RESEP_DETAIL`
- [ ] `RS_ANTRI_RESEP_RACIK_DETAIL`
- [ ] `RS_TEMPLATE_RESEP`
- [ ] `RS_TEMPLATE_RESEP_DETAIL`
- [ ] `RS_TEMPLATE_RACIK`
- [ ] `RS_TEMPLATE_RACIK_DETAIL`
