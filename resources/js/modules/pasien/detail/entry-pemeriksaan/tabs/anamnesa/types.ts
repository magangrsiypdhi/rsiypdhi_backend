export type RiwayatPenyakitItem = {
    id: string
    penyakit: string
    keterangan: string
}

export type AnamnesaFormValues = {
    subjektif: {
        keluhanUtama: string
        rps: string
        rpdList: RiwayatPenyakitItem[]
        rpkList: RiwayatPenyakitItem[]
        alergiList: RiwayatAlergiItem[]
        informasiLain: string
    }
    objektif: {
        kepala: string
        leher: string
        thorax: string
        cor: string
        pulmo: string
        abdomen: string
        ekstremitas: string
        statusLokalis: string
        statusMental: string
        pemeriksaanLain: string
    }
}

export type AnamnesaData = {
    keluhan_utama?: string | null
    rps?: string | null
    rpd?: string | null
    rpk?: string | null
    alergi?: string | null
    informasi_lain?: string | null

    kepala?: string | null
    leher?: string | null
    thorax?: string | null
    cor?: string | null
    pulmo?: string | null
    abdomen?: string | null
    ekstremitas?: string | null
    status_lokalis?: string | null
    status_mental?: string | null
    pemeriksaan_lain?: string | null
}

export type GetAnamnesaResponse = {
    data: {
        anamnesa_data: AnamnesaData | null
    }
}

export type SaveAnamnesaPayload = {
    keluhan_utama: string
    rps: string
    rpd: string
    rpk: string
    alergi: string
    informasi_lain: string

    kepala: string
    leher: string
    thorax: string
    cor: string
    pulmo: string
    abdomen: string
    ekstremitas: string
    status_lokalis: string
    status_mental: string
    pemeriksaan_lain: string
}

export type AlergiJenis = 'Obat' | 'Makanan' | 'Lainnya'

export type RiwayatAlergiItem = {
    id: string
    jenisAlergi: AlergiJenis
    pemicu: string
    reaksi: string
    keterangan: string
}
