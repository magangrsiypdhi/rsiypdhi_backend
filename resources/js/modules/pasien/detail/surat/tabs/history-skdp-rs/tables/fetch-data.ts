import type { HistorySkdpRsItem } from './columns'

export function fetchHistorySkdpRsData(): HistorySkdpRsItem[] {
    return [
        {
            id: 'hist-skdp-1',
            tanggal: '07 Dec 2026',
            klinik: 'KLINIK SYARAF',
            dokter: 'dr. Airin Angelina, Sp. S',
            ket: 'SKDP',
            diagnosa: 'capsulitis adhesiva shoulder bilateral',
        },
        {
            id: 'hist-skdp-2',
            tanggal: '18 Nov 2026',
            klinik: 'KLINIK PENYAKIT DALAM',
            dokter: 'dr. ANDRI RAIS, SP.PD',
            ket: 'SKDP',
            diagnosa: 'DMT2 uncontrolled (), HT sekunder ()',
        },
        {
            id: 'hist-skdp-3',
            tanggal: '06 Nov 2026',
            klinik: 'KLINIK SYARAF',
            dokter: 'dr. Airin Angelina, Sp. S',
            ket: 'SKDP',
            diagnosa: 'capsulitis adhesiva shoulder bilateral',
        },
        {
            id: 'hist-skdp-4',
            tanggal: '21 Sep 2026',
            klinik: 'KLINIK SYARAF',
            dokter: 'dr. Airin Angelina, Sp. S',
            ket: 'SKDP',
            diagnosa: 'capsulitis adhesiva shoulder bilateral',
        },
        {
            id: 'hist-skdp-5',
            tanggal: '15 Sep 2026',
            klinik: 'KLINIK PENYAKIT DALAM',
            dokter: 'dr. ANDRI RAIS, SP.PD',
            ket: 'SKDP',
            diagnosa: 'Dislipidemia hiperlipidemia',
        },
    ]
}
