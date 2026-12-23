export type DiagnosaJenis = 'primer' | 'sekunder' | 'banding'
export type StatusKasusKey = 'baru' | 'lama'

export type DiagnosaItem = {
    seq_no: number
    ps: number
    jenis: DiagnosaJenis
    jenis_label: string
    icd10: string
    diagnosa: string
    dt_diagnosa: string
}

export type GetDiagnosaResponse = {
    trx_id: string
    status_kasus: number
    status_kasus_key: StatusKasusKey
    has_primer: boolean
    items: DiagnosaItem[]
}

export type AddDiagnosaPayload = {
    trx_id: string
    pasien_id: string
    dr_id: string
    user_id: string
    perawatan: string
    kode_icd10: string
    diagnosa: string
    jenis: DiagnosaJenis
    ps: number
    status_kasus: number
    note: string
    dt_diagnosa: string
}

export type DeleteDiagnosaPayload = {
    trx_id: string
    diagnosa: string
}

export type UpdateStatusKasusPayload = {
    trx_id: string
    status_kasus: number
}

export type ProsedurItem = {
    id: number
    kode_icd9: string
    nama: string
}

export type GetProsedurResponse = {
    trx_id: string
    items: ProsedurItem[]
}

export type AddProsedurPayload = {
    trx_id: string
    dr_id: string
    kode_icd9: string
    nama: string
}

export type DeleteProsedurPayload = {
    trx_id: string
    id: string
}
