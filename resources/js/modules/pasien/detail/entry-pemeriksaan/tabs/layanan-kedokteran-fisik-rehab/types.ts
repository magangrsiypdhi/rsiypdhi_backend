export type SuspekPak = 'ya' | 'tidak' | ''

export type KfrData = {
    anjuran: string
    suspek_pak: SuspekPak
    suspek_pak_keterangan: string
    frekuensi_per_siklus: string
    tindakan: string
    evaluasi: string
}

export type GetKfrResponse = {
    data: {
        kfr_data: KfrData | null
    }
}

export type KfrFormValues = {
    anjuran: string
    suspekPak: SuspekPak
    suspekPakKeterangan: string
    frekuensiPerSiklus: string
    tindakan: string
    evaluasi: string
}
