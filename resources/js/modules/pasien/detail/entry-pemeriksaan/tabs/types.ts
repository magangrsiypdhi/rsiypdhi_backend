export type BagianPengisianId =
    | "anamnesa"
    | "vital_sign"
    | "permasalahan_medis"
    | "diagnosa_prosedur"
    | "resep_obat"
    | "tata_laksana"
    | "tindakan_billing"
    | "catatan_penting_status"
    | "penunjang_histori";

export type DiagnosaPrioritas = "Primer" | "Sekunder" | "Banding";
export type TindakanMode = "Reguler" | "Cito";
export type EdukasiKepada = "pasien" | "keluarga" | "tidak";
export type StatusKasus = "baru" | "lama";
export type SifatPenyakit = "akut" | "kronis";
export type TingkatPenularan = "tidak-menular" | "menular" | "mudah-menular";
export type RuangIsolasi = "ya" | "tidak";

export type MasalahItem = {
    id: string;
    masalah: string;
    sasaran: string;
};

export type DiagnosaItem = {
    id: string;
    kodeIcd10: string;
    nama: string;
    prioritas: DiagnosaPrioritas;
};

export type ProsedurItem = {
    id: string;
    kodeIcd9: string;
    nama: string;
};

export type ResepItem = {
    id: string;
    kodeObat: string;
    namaObat: string;
    jumlah: string;
    aturanPakai: string;
    catatan: string;
    isRacikan: boolean;
    detailRacikan?: string;
};

export type TindakanItem = {
    id: string;
    kodeTindakan: string;
    namaTindakan: string;
    mode: TindakanMode;
    keterangan: string;
};

export type RiwayatItem = {
    penyakit: string;
    keterangan: string;
};

export type PemeriksaanUIState = {
    poliId: string;
    namaPoli: string;
    keluhanUtama: string;
    rps: string;
    rpd: string;
    rpk: string;
    informasiLain: string;
    alergi: string;
    keadaanUmum: string;
    kesadaran: string;
    pfKepala: string;
    pfLeher: string;
    pfThorax: string;
    pfCor: string;
    pfPulmo: string;
    pfAbdomen: string;
    pfEkstremitas: string;
    pfStatusLokalis: string;
    pfStatusMental: string;
    pfPemLain: string;
    tensi: string;
    nadi: string;
    resp: string;
    suhu: string;
    spo2: string;
    nyeri: string;
    bb: string;
    tb: string;
    lk: string;
    masalahList: MasalahItem[];
    tolakUkur: string;
    diagnosaList: DiagnosaItem[];
    prosedurList: ProsedurItem[];
    resepList: ResepItem[];
    isIter: boolean;
    tglIter: string;
    terapiFT: boolean;
    terapiOT: boolean;
    terapiTW: boolean;
    rehabAnjuran: string;
    rehabFrekuensi: string;
    rehabTindakan: string;
    rehabEvaluasi: string;
    preventif: string;
    promotif: string;
    rehabilitatif: string;
    kuratifTambahan: string;
    rencanaPenunjang: string;
    intervensiSpiritual: string;
    ketIntSpiritual: string;
    ketPulang: string;
    ketPulangDetail: string;
    edukasiKepada: EdukasiKepada;
    namaKeluarga: string;
    hubunganKeluarga: string;
    alasanEdukasi: string;
    tindakanList: TindakanItem[];
    catatanPenting: string;
    statusKasus: StatusKasus;
    sifatPenyakit: SifatPenyakit;
    tingkatPenularan: TingkatPenularan;
    ruangIsolasi: RuangIsolasi;
    isPrmrj: boolean;
    kewaspadaan: string[];
};
