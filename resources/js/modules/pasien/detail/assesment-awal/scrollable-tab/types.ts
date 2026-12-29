import type { ASESMEN_AWAL_SECTION_IDS } from "./consts";

export type Umur = "anak" | "dewasa";

export type PoliId = "hd" | "non-hd";

export type RiwayatItem = {
    id: string;
    penyakit: string;
    keterangan: string;
};

export type AlergiJenis = "Obat" | "Makanan" | "Lainnya";

export type AlergiItem = {
    id: string;
    jenisAlergi: AlergiJenis;
    pemicu: string;
    reaksi: string;
    keterangan: string;
};

export type DiagnosaKepItem = {
    id: string;
    kode: string;
    diagnosis: string;
};

export type HeaderPasienState = {
    namaPasien: string;
    noRm: string;
    umur: string;
    subJudul: string;
    triase: string;
    risikoTinggi: boolean;
    riwayatPengobatan: boolean;
    rekonsiliasiAktif: boolean;
};

export type PengkajianKeperawatanState = {
    keluhanUtama: string;
    riwayatSekarang: string;
    rpdList: RiwayatItem[];
    isAddingRpd: boolean;
    rpdPenyakit: string;
    rpdKeterangan: string;
    rpkList: RiwayatItem[];
    isAddingRpk: boolean;
    rpkPenyakit: string;
    rpkKeterangan: string;
    alergiList: AlergiItem[];
    isAddingAlergi: boolean;
    alergiJenis: AlergiJenis;
    alergiNama: string;
    alergiPemicu: string;
    alergiKet: string;
    informasiLain: string;
    metodeAnamnesa: "Auto Anamnesa" | "Allo Anamnesa";
    sumberAnamnesa: string;
    alatBantu: "Tidak" | "Tongkat" | "Kursi Roda";
    cacatAdl: "Tidak" | "Ada";
    cacatAdlKeterangan: string;
};

export type RisikoJatuhState = {
    pegangPenopang: boolean;
    berjalanTidakSeimbang: boolean;
    humptyDumptyScore: string;
    langkahPencegahan: string;
};

export type SkriningGiziState = {
    terlihatKurus: boolean;
    pakaianLonggar: boolean;
    kehilanganBb: boolean;
    penurunanAsupan: boolean;
    lemahLelah: boolean;
    penyakitPerubahanMakan: boolean;
    anakTampakKurus: boolean;
    anakPenurunanBeratBadan: boolean;
    anakDiareMuntah: boolean;
    anakKondisiBerisikoMalnutrisi: boolean;
    kondisiKhusus: boolean;
    rujukAhliGizi: boolean;
};

export type MetodeSkalaNyeri = "Numeric" | "Wong-Baker" | "FLACC" | "NIPS";

export type FlaccScores = {
    face: 0 | 1 | 2;
    legs: 0 | 1 | 2;
    activity: 0 | 1 | 2;
    cry: 0 | 1 | 2;
    consolability: 0 | 1 | 2;
};

export type NipsScores = {
    facialExpression: 0 | 1;
    cry: 0 | 1 | 2;
    breathingPatterns: 0 | 1;
    arms: 0 | 1;
    legs: 0 | 1;
    stateOfArousal: 0 | 1;
};

export type NyeriEdukasiState = {
    tampilkanPanelNyeri: boolean;
    keluhanNyeri: "Tidak Nyeri" | "Ada Nyeri";
    skorNyeri: number;
    kebutuhanEdukasi: "Tidak Ada" | "Ada Kebutuhan";
    kebutuhanEdukasiKeterangan: string;
    modalNyeriOpen: boolean;
    metodeSkala: MetodeSkalaNyeri;
    numericScore: string;
    wongBakerScore: 0 | 2 | 4 | 6 | 8 | 10;
    flacc: FlaccScores;
    nips: NipsScores;
};

export type TindakanDiagnosaState = {
    isOpen: boolean;
    uraianTindakan: string;
    catatanMasalah: string;
    kodeInput: string;
    diagnosisInput: string;
    daftarDiagnosa: DiagnosaKepItem[];
};

export type PsikososialState = {
    isOpen: boolean;
    emosi:
        | "Tenang"
        | "Cemas"
        | "Takut"
        | "Marah"
        | "Sedih"
        | "Kecenderungan Bunuh Diri";
    kecenderunganBunuhDiri: boolean;
    masalahPerilaku: boolean;
    masalahPerilakuKeterangan: string;
    hubunganKeluargaBaik: boolean;
    tempatTinggal: "Sendiri" | "Keluarga" | "Lainnya";
    tempatTinggalKeterangan: string;
    bimbinganSpiritual: boolean;
    bimbinganIbadah: boolean;
    nilaiKebudayaanKhusus: boolean;
    nilaiKebudayaanKhususKeterangan: string;
    statusEkonomi: "Baik" | "Cukup" | "Kurang";
    riwayatGangguanJiwa: boolean;
    riwayatGangguanJiwaKeterangan: string;
    riwayatKeluargaGangguanJiwa: boolean;
};

export type SpiritualState = {
    isOpen: boolean;
    baligh: boolean;
    halanganIbadah: boolean;
    thoharohBerwudhu: boolean;
    posisiSholat: "Berdiri" | "Duduk" | "Berbaring";
    diagnosisSpiritual:
        | "Bisa Melakukan Ibadah Standar"
        | "Perlu Bimbingan"
        | "Lainnya";
    diagnosisSpiritualLainnya: string;
    kondisiEmosionalBerat: boolean;
    hambatanThoharoh: boolean;
    hambatanIbadah: boolean;
    kebutuhanKonseling: boolean;
    faseTerminal: boolean;
    kondisiSekaratulMaut: boolean;
};

export type AsesmenLanjutanState = {
    subAsesmenAktif:
        | "Kebidanan"
        | "Neonatus"
        | "Geriatri"
        | "UGD"
        | "Primary Survey"
        | null;
};

export type AsesmenAwalSectionId = (typeof ASESMEN_AWAL_SECTION_IDS)[number];

/* -------------------------------------------------------------------------- */
/*                               API RESPONSE TYPES                            */
/* -------------------------------------------------------------------------- */

export type AsesmenAwalEnvelope<T> = {
    ok: boolean;
    status_code: number;
    message: string;
    data: T;
    meta?: Record<string, unknown>;
};

export type AsesmenAwalMeta = {
    pasien_id?: string;
    medis_id?: string;
};

export type DiagnosaItem = {
    penyakit_id: string;
    diagnosa: string;
    seq_no: number;
    perawat_id: string;
    nama_perawat: string;
    dt_diagnosa: string;
};

export type RekonsiliasiItem = {
    id_obat: number;
    nama_obat: string;
    dosis: string;
    penggunaan_terakhir: string;
};

export type MasterObatItem = {
    itemCode: string;
    itemName: string;
    qtyStock: number;
    itemPrice: number;
};

export type MasterDiagnosaItem = {
    id: string;
    name: string;
    kode_diagnosa: string;
    id_template: string;
};

/** GET /asesmen_awal/keperawatan */
export type AsesmenKeperawatanResponse = {
    meta?: AsesmenAwalMeta;
    tindakan_keperawatan_mandiri?: string;
    resiko_tinggi?: boolean;
    kondisi_khusus?: string;
    riwayat_pengobatan?: boolean;
    obat_dipakai?: string;
    diagnosa_list?: DiagnosaItem[];
    rekonsiliasi_list?: RekonsiliasiItem[];
};

export type VitalSignPayload = {
    tensi?: string;
    suhu?: string;
    nadi?: string;
    resp?: string;
    bb?: string;
    tb?: string;
    lk?: string;
    spo2?: string;
    keadaan_umum?: string;
    kesadaran?: string;
};

/** GET /asesmen_awal/pengkajian_keperawatan */
export type PengkajianKeperawatanResponse = {
    pasien_id?: string;
    medis_id?: string;
    keluhan_utama?: string;
    rps?: string;
    vital_sign?: VitalSignPayload;
    rpd_list?: RiwayatItem[];
    rpk_list?: RiwayatItem[];
    alergi?: string;
    informasi_lain?: string;
    metode_anamnesa?: "Auto Anamnesa" | "Allo Anamnesa";
    sumber_anamnesa?: string;
    alat_bantu?: PengkajianKeperawatanState["alatBantu"];
    cacat_adl?: PengkajianKeperawatanState["cacatAdl"];
    cacat_adl_keterangan?: string;
};

/** GET /asesmen_awal/pengkajian_keperawatan/latest */
export type PengkajianKeperawatanLatestResponse = {
    medis_id?: string | null;
    keluhan_utama?: string;
    rps?: string;
    rpd_list?: RiwayatItem[];
    rpk_list?: RiwayatItem[];
    informasi_lain?: string;
};

/** GET /asesmen_awal/risiko_jatuh_gizi */
export type SkriningGiziApiResponse = {
    terlihat_kurus?: boolean;
    pakaian_longgar?: boolean;
    kehilangan_bb?: boolean;
    penurunan_asupan?: boolean;
    lemah_lelah?: boolean;
    penyakit_perubahan_makan?: boolean;
    anak_tampak_kurus?: boolean;
    anak_penurunan_berat_badan?: boolean;
    anak_diare_muntah?: boolean;
    anak_kondisi_berisiko_malnutrisi?: boolean;
    jenis?: string;
    skor?: number;
    keterangan?: string;
    kesimpulan?: string;
    rujuk_ahli_gizi?: boolean;
    kondisi_khusus?: boolean;
};

export type RisikoJatuhGiziResponse = {
    meta?: AsesmenAwalMeta;
    risiko_jatuh?: {
        pegang_penopang?: boolean;
        berjalan_tidak_seimbang?: boolean;
        /** Stored as 1/0 in RS_ASS_JATUH.RJA1 */
        humpty_dumpty_score?: string;
        hasil?: string;
        jenis?: string;
        nilai?: string;
        keterangan?: string;
        tindakan?: string;
    };
    skrining_gizi?: SkriningGiziApiResponse;
    nyeri?: {
        nyeri?: string;
        metode?: string;
        nilai?: string;
        keterangan?: string;
    };
    kebutuhan_edukasi?: {
        ada?: string;
        keterangan?: string;
    };
    hemodialisis?: Record<string, unknown> | null;
};

/** GET /asesmen_awal/psikososial */
export type PsikososialResponse = {
    meta?: AsesmenAwalMeta;
    ass_psikologis?: string;
    masalah_perilaku?: boolean;
    masalah_perilaku_keterangan?: string;
    gangguan_jiwa?: boolean;
    gangguan_jiwa_keterangan?: string;
    riwayat_gangguan_jiwa?: boolean;
    riwayat_gangguan_jiwa_keterangan?: string;
    keluarga_gangguan_jiwa?: boolean;
    hub_dengan_keluarga?: string;
    tempat_tinggal?: string;
    tempat_tinggal_keterangan?: string;
    status_ekonomi?: string;
    bimbingan_spiritual?: boolean;
    bimbingan_ibadah?: boolean;
    nilai_keyakinan?: boolean;
    nilai_keyakinan_keterangan?: string;
    riwayat_pengobatan?: boolean;
    obat_dipakai?: string;
};

/** GET /asesmen_awal/spiritual */
export type SpiritualResponse = {
    meta?: AsesmenAwalMeta;
    baligh?: boolean;
    halangan_ibadah?: boolean;
    thoharoh_berwudhu?: boolean;
    posisi_sholat?: string;
    diagnosa_spiritual?: string;
    diagnosa_spiritual_lainnya?: string;
    bimbingan_spiritual?: boolean;
    bimbingan_ibadah?: boolean;
    nilai_keyakinan?: boolean;
    nilai_keyakinan_keterangan?: string;
    tambahan_spiritual?: string[];
};

/** GET /asesmen_awal/lanjutan */
export type AsesmenLanjutanResponse = {
    meta?: AsesmenAwalMeta;
    is_saved?: boolean;
    jenis_resiko_jatuh?: string;
    nilai_resiko_jatuh?: string;
    ket_resiko_jatuh?: string;
    tindakan_resiko_jatuh?: string;
};

export type RisikoJatuhSectionOutput = {
    risikoJatuh: RisikoJatuhState;
    skriningGizi: SkriningGiziState;
    nyeriEdukasi: NyeriEdukasiState;
    giziAssessment: {
        jenis: "dewasa" | "anak";
        skor: number;
        keterangan: string;
        kesimpulan: string;
    };
    asesmenHd: Record<string, unknown> | null;
};
