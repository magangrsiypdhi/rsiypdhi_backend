export type PermasalahanMedisItem = {
    id: number
    seq_no: string
    nama_masalah: string
    sasaran: string
}

export type PermasalahanMedisSummary = {
    masalah_medis: string
    tolak_ukur: string
}

export type GetPermasalahanMedisResponse = {
    trx_id: string
    items: PermasalahanMedisItem[]
    summary: PermasalahanMedisSummary
}

export type AddPermasalahanMedisPayload = {
    nama_masalah: string
    sasaran: string
}

export type DeletePermasalahanMedisPayload = {
    trx_id: string
    id: number
}
