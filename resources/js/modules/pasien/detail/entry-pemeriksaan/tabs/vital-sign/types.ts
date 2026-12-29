export type VitalSignData = {
    source: string;
    trx_id: string;
    tensi: string;
    suhu: string;
    nadi: string;
    resp: string;
    ku: string;
    bb: string;
    tb: string;
    nyeri: string;
    lk: string;
    kesadaran: string;
    saturasi: string;
};

export type GetVitalSignResponse = {
    vital_sign_data: VitalSignData | null;
    list_riwayat_vital_sign: VitalSignData[];
};

export type VitalSignFormValues = {
    keadaanUmum: string;
    kesadaran: string;
    sistolik: string;
    diastolik: string;
    nadi: string;
    resp: string;
    suhu: string;
    spo2: string;
    nyeri: string;
    bb: string;
    tb: string;
    lk: string;
};

export type VitalSignPayload = {
    tensi: string;
    suhu: string;
    nadi: string;
    resp: string;
    ku: string;
    bb: string;
    tb: string;
    nyeri: string;
    lk: string;
    kesadaran: string;
    saturasi: string;
};
