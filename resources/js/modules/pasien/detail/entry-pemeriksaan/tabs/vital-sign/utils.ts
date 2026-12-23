import type { VitalSignData, VitalSignFormValues, VitalSignPayload } from './types'

export const initialVitalSignValues: VitalSignFormValues = {
    keadaanUmum: '',
    kesadaran: '',
    sistolik: '',
    diastolik: '',
    nadi: '',
    resp: '',
    suhu: '',
    spo2: '',
    nyeri: '',
    bb: '',
    tb: '',
    lk: '',
}

export function mapVitalSign(data: VitalSignData): VitalSignFormValues {
    const [sistolik = '', diastolik = ''] = (data.tensi ?? '').split('/', 2)

    return {
        keadaanUmum: data.ku ?? '',
        kesadaran: data.kesadaran ?? '',
        sistolik: sistolik.trim(),
        diastolik: diastolik.trim(),
        nadi: data.nadi ?? '',
        resp: data.resp ?? '',
        suhu: data.suhu ?? '',
        spo2: data.saturasi ?? '',
        nyeri: data.nyeri ?? '',
        bb: data.bb ?? '',
        tb: data.tb ?? '',
        lk: data.lk ?? '',
    }
}

export function mapVitalSignPayload(values: VitalSignFormValues): VitalSignPayload {
    const sistolik = values.sistolik.trim()
    const diastolik = values.diastolik.trim()

    return {
        tensi: sistolik || diastolik ? `${sistolik}/${diastolik}` : '',
        suhu: values.suhu.trim(),
        nadi: values.nadi.trim(),
        resp: values.resp.trim(),
        ku: values.keadaanUmum,
        bb: values.bb.trim(),
        tb: values.tb.trim(),
        nyeri: values.nyeri.trim(),
        lk: values.lk.trim(),
        kesadaran: values.kesadaran,
        saturasi: values.spo2.trim(),
    }
}
