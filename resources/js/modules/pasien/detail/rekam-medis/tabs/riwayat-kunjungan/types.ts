export type VisitType = 'RI' | 'RJ' | 'UGD'

export type Visit = {
    id: string
    visitedAt: string
    unit: string
    doctor: string
    number: string
    type: VisitType
    isMyDoctor?: boolean
}

export type RiwayatKunjunganItem = {
    trxid: string
    datetime: string
    rawat: string
    nmdokter: string
    tempat: string
    dr_id: string
    konsul_id: string | null
}

export type RawatType = 'RJ' | 'RI' | (string & {})

export type DetailRiwayatKunjunganParams = {
    trx_id: string
    pasien_id: string
    dr_id?: string
    rawat: RawatType
}

export type PemeriksaanRsPeriksa = {
    name: string | null
    pemeriksaan: string | null
    rehab_anjuran: string | null
    rehab_evaluasi: string | null
    rehab_suspek_penyakit_kerja: string | null
    rehab_frekuensi_tindakan_siklus: string | null
    rehab_tindakan: string | null
}

export type PemeriksaanDokterFallback = {
    dokter: string | null
}

export type PemeriksaanResult = PemeriksaanRsPeriksa | PemeriksaanDokterFallback | null

export type TindakanItem = {
    tindakan: string | null
    tindakan_name: string | null
    petugas_name: string | null
    note: string | null
    date_time: string | null
}

export type ProsedurItem = {
    icd9: string | null
    nama: string | null
    modidate: string | null
    nmdokter: string | null
}

export type ProsedurGroup = {
    dokter: ProsedurItem[]
    coding: ProsedurItem[]
}

export type DiagnosaItem = {
    diagnosa: string | null
}

export type DiagnosaGroup = {
    dokter: DiagnosaItem[]
    coding: DiagnosaItem[]
}

export type ResepAntriItem = {
    resep: string | null
}

export type ResepNoteItem = {
    note: string | null
}

export type ResepResult = ResepAntriItem | ResepNoteItem[] | null

// Kolom spesifik pada RS_CATATAN_MEDIS_PASIEN tidak tercantum eksplisit di query;
// gunakan Record<string, unknown> atau perketat sesuai kolom tabel aktual.
export type CatatanMedisPasienItem = Record<string, unknown>

export type AlergiResult = {
    alergi: string | null
} | null

export type TarifKunjungan = {
    nomor_sep: string | null
    tarif_rumah_sakit: string | number | null
    tarif_cbg: string | number | null
} | null

// Output SP_GET_RME_PENUNJANG_LAIN bergantung pada stored procedure di SQL Server.
export type PenunjangLainItem = Record<string, unknown>

export type DetailRiwayatKunjungan = {
    pemeriksaan: PemeriksaanResult
    tindakan: TindakanItem[]
    prosedur: ProsedurGroup
    diagnosa: DiagnosaGroup
    resep: ResepResult
    catatan_pasien: CatatanMedisPasienItem[]
    alergi: AlergiResult
    penunjang_lain: PenunjangLainItem[]
}

export type LabItem = {
    lab_code: string
    name: string
    note: string | null
    seq_no: number
    modidate: string
    dokter_name: string | null
    perawat_name: string | null
}

export type RadiologiItem = {
    radio_id?: string
    lab_code?: string
    name: string
    note?: string | null
    seq_no: number
    modidate?: string
    dokter_name?: string | null
    perawat_name?: string | null
}

export type PenunjangMedisLabRadiologi = {
    lab: LabItem[]
    radiologi: RadiologiItem[]
}
