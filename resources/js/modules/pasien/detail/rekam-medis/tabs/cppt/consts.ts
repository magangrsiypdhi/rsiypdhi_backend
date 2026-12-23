import type { CpptEntry } from './types'

export const cpptData: CpptEntry[] = [
    {
        id: 'cppt-1',
        role: 'DOKTER',
        petugas: 'dr. Hendra Wijaya, Sp.PD',
        waktu: '2026-11-30 08:28',
        soap: {
            s: 'Nyeri epigastrium berkurang dibanding kunjungan lalu, mual kadang muncul.',
            o: 'KU baik, CM, TD 128/82 mmHg, N 84x/m, S 36.7°C.',
            a: 'Dispepsia fungsional + GERD.',
            p: 'Lanjut PPI 2x20 mg, sucralfate 3x1 Cth, kontrol 2 minggu.',
        },
    },
    {
        id: 'cppt-2',
        role: 'PERAWAT',
        petugas: 'Ns. Rina Kartika, S.Kep',
        waktu: '2026-11-30 08:08',
        soap: {
            s: 'Pasien mengeluh perih di perut bagian atas sejak 3 hari.',
            o: 'BB 68 kg, TB 170 cm, IMT 23.5, Skala Nyeri 4 (NRS), Risiko jatuh rendah.',
            a: 'Nyeri akut b.d iritasi mukosa lambung.',
            p: 'Kolaborasi DPJP, edukasi teknik relaksasi napas dalam.',
        },
    },
]
