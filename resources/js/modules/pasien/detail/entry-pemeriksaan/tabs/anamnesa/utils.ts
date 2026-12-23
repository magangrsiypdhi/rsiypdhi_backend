import type { AnamnesaData, AnamnesaFormValues, SaveAnamnesaPayload } from './types'

export const initialValues: AnamnesaFormValues = {
    subjektif: {
        keluhanUtama: '',
        rps: '',
        rpd: '',
        rpk: '',
        alergi: '',
        informasiLain: '',
    },
    objektif: {
        kepala: '',
        leher: '',
        thorax: '',
        cor: '',
        pulmo: '',
        abdomen: '',
        ekstremitas: '',
        statusLokalis: '',
        statusMental: '',
        pemeriksaanLain: '',
    },
}

export function mapAnamnesa(data: AnamnesaData | null): AnamnesaFormValues {
    if (!data) {
        return initialValues
    }

    return {
        subjektif: {
            keluhanUtama: data.keluhan_utama ?? '',
            rps: data.rps ?? '',
            rpd: data.rpd ?? '',
            rpk: data.rpk ?? '',
            alergi: '',
            informasiLain: data.informasi_lain ?? '',
        },
        objektif: {
            kepala: data.kepala ?? '',
            leher: data.leher ?? '',
            thorax: data.thorax ?? '',
            cor: data.cor ?? '',
            pulmo: data.pulmo ?? '',
            abdomen: data.abdomen ?? '',
            ekstremitas: data.ekstremitas ?? '',
            statusLokalis: data.status_lokalis ?? '',
            statusMental: data.status_mental ?? '',
            pemeriksaanLain: data.pemeriksaan_lain ?? '',
        },
    }
}

export function mapAnamnesaPayload(values: AnamnesaFormValues): SaveAnamnesaPayload {
    const { subjektif, objektif } = values

    return {
        keluhan_utama: subjektif.keluhanUtama,
        rps: subjektif.rps,
        rpd: subjektif.rpd,
        rpk: subjektif.rpk,
        informasi_lain: subjektif.informasiLain,

        kepala: objektif.kepala,
        leher: objektif.leher,
        thorax: objektif.thorax,
        cor: objektif.cor,
        pulmo: objektif.pulmo,
        abdomen: objektif.abdomen,
        ekstremitas: objektif.ekstremitas,
        status_lokalis: objektif.statusLokalis,
        status_mental: objektif.statusMental,
        pemeriksaan_lain: objektif.pemeriksaanLain,
    }
}
