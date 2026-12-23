import type { SuratKematianItem } from './columns'

export function fetchSuratKematianData(): SuratKematianItem[] {
    return [
        {
            id: 'skm-1',
            noSurat: 'SKM-2026/12/000015',
            mulaiRawat: 'Jumat, 04 Desember 2026',
            unitRawat: 'ICU 13',
            dokter: 'dr. Muhammad Yusuf Hisam, Sp. An.',
            tanggalMeninggal: '06-12-2026',
            jamMeninggal: '21:08',
            penyebabKematian: 'Gagal napas akut',
            keterangan: 'Sudah dijelaskan kepada keluarga pasien',
        },
        {
            id: 'skm-2',
            noSurat: 'SKM-2026/12/000016',
            mulaiRawat: 'Senin, 07 Desember 2026',
            unitRawat: 'HCU',
            dokter: 'dr. ANDRI RAIS, SP.PD',
            tanggalMeninggal: '08-12-2026',
            jamMeninggal: '14:30',
            penyebabKematian: 'Syok septik',
            keterangan: 'Pemulasaraan jenazah sesuai prosedur',
        },
    ]
}
