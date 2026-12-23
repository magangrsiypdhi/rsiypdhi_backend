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
    NAME: string | null
    PEMERIKSAAN: string | null
    REHAB_ANJURAN: string | null
    REHAB_EVALUASI: string | null
    REHAB_SUSPEK_PENYAKIT_KERJA: string | null
    REHAB_FREKUENSI_TINDAKAN_SIKLUS: string | null
    REHAB_TINDAKAN: string | null
}

export type PemeriksaanDokterFallback = {
    DOKTER: string | null
}

export type PemeriksaanResult = PemeriksaanRsPeriksa | PemeriksaanDokterFallback | null

export type TindakanItem = {
    TINDAKAN: string | null
    TINDAKAN_NAME: string | null
    PETUGAS_NAME: string | null
    NOTE: string | null
    DATE_TIME: string | null
}

export type ProsedurItem = {
    ICD9: string | null
    NAMA: string | null
    MODIDATE: string | null
    nmDokter: string | null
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
    RESEP: string | null
}

export type ResepNoteItem = {
    NOTE: string | null
}

export type ResepResult = ResepAntriItem | ResepNoteItem[] | null

// Kolom spesifik pada RS_CATATAN_MEDIS_PASIEN tidak tercantum eksplisit di query;
// gunakan Record<string, unknown> atau perketat sesuai kolom tabel aktual.
export type CatatanMedisPasienItem = Record<string, unknown>

export type AlergiResult = {
    ALERGI: string | null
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
