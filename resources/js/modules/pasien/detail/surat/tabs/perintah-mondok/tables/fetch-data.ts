import type { SuratPerintahMondokItem } from './columns'

export function fetchSuratPerintahMondokData(): SuratPerintahMondokItem[] {
    return [
        {
            id: 'spm-1',
            noSurat: '1601',
            kodeSurat: 'SPM',
            tanggalRujukan: 'Jumat, 04 Desember 2026',
            rujukan: '-',
            ruang: 'dr. Aisyah Nur Syifa, Sp.P',
            kondisiPasien: 'lemas, E2V1M4',
            indikasiMondok: 'gangguan pernapasan',
            kronologis: '-',
            diagnosa: 'Pneumonia ()',
        },
        {
            id: 'spm-2',
            noSurat: '1602',
            kodeSurat: 'SPM',
            tanggalRujukan: 'Rabu, 09 Desember 2026',
            rujukan: 'IGD RSUD Sleman',
            ruang: 'Bangsal Melati / Kelas II',
            kondisiPasien: 'compos mentis, sesak ringan',
            indikasiMondok: 'observasi dan terapi intravena',
            kronologis: 'Keluhan sesak napas dan batuk sejak 2 hari lalu',
            diagnosa: 'Asma bronkiale eksaserbasi ringan ()',
        },
    ]
}
