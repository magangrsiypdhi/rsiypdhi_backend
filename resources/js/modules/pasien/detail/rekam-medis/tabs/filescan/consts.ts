import type { BerkasScanItem } from './types'

export const berkasScanData = {
    noRm: '135157',
    items: [
        {
            id: 'scan-1',
            tanggal: '2026-07-20',
            judul: 'Hasil Endoskopi Saluran Cerna Atas',
            deskripsi: 'Gastritis erosif ringan antrum, tidak tampak ulkus maupun massa.',
        },
        {
            id: 'scan-2',
            tanggal: '2026-10-12',
            judul: 'Surat Rujukan FKTP Puskesmas Depok',
            deskripsi: 'Rujukan tingkat pertama untuk evaluasi dispepsia berulang.',
        },
        {
            id: 'scan-3',
            tanggal: '2026-11-30',
            judul: 'General Consent & Persetujuan Tindakan',
            deskripsi: 'Dokumen persetujuan umum pelayanan rawat jalan tertandatangani.',
        },
    ] satisfies BerkasScanItem[],
}
