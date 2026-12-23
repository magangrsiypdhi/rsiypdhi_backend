import type { Visit, VisitType } from './types'

export const visits: Visit[] = [
    {
        id: '1',
        visitedAt: '2026-11-30T08:05',
        unit: 'Poli Penyakit Dalam',
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        number: 'RJ-20261130-0014',
        type: 'RJ',
        isMyDoctor: true,
    },
    {
        id: '2',
        visitedAt: '2026-10-12T09:15',
        unit: 'Poli Umum',
        doctor: 'dr. Sinta Maharani',
        number: 'RJ-20261012-0089',
        type: 'RJ',
    },
    {
        id: '3',
        visitedAt: '2026-07-18T14:30',
        unit: 'Bangsal Cempaka 3B',
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        number: 'RI-20260718-0005',
        type: 'RI',
        isMyDoctor: true,
    },
    {
        id: '4',
        visitedAt: '2026-07-18T11:10',
        unit: 'UGD',
        doctor: 'dr. Reza Mahendra',
        number: 'RJ-20260718-0002',
        type: 'UGD',
    },
    {
        id: '5',
        visitedAt: '2026-06-05T10:20',
        unit: 'Poli Jantung dan Pembuluh Darah',
        doctor: 'dr. Budi Santoso, Sp.JP',
        number: 'RJ-20260605-0031',
        type: 'RJ',
    },
    {
        id: '6',
        visitedAt: '2026-04-22T13:00',
        unit: 'Poli Penyakit Dalam',
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        number: 'RJ-20260422-0040',
        type: 'RJ',
        isMyDoctor: true,
    },
    {
        id: '7',
        visitedAt: '2026-03-14T08:45',
        unit: 'Poli Mata',
        doctor: 'dr. Nadia Kusuma, Sp.M',
        number: 'RJ-20260314-0019',
        type: 'RJ',
    },
    {
        id: '8',
        visitedAt: '2026-02-09T16:20',
        unit: 'UGD',
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        number: 'RJ-20260209-0007',
        type: 'UGD',
        isMyDoctor: true,
    },
    {
        id: '9',
        visitedAt: '2026-02-09T18:05',
        unit: 'Bangsal Melati 2A',
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        number: 'RI-20260209-0003',
        type: 'RI',
        isMyDoctor: true,
    },
    {
        id: '10',
        visitedAt: '2026-01-21T09:50',
        unit: 'Poli Paru',
        doctor: 'dr. Agung Pratama, Sp.P',
        number: 'RJ-20260121-0024',
        type: 'RJ',
    },
]

export const legend = [
    { label: 'RI', className: 'bg-emerald-500 border-emerald-500' },
    { label: 'RJ', className: 'bg-neutral-100 border-border' },
    { label: 'UGD', className: 'bg-red-500 border-red-500' },
    { label: 'Dokter Aktif', className: 'bg-yellow-300 border-amber-400' },
]

export const stripe: Record<VisitType, string> = {
    RI: 'border-l-emerald-500',
    RJ: 'border-l-neutral-100',
    UGD: 'border-l-red-500',
}

export const kunjunganData = {
    noKunjungan: 'RJ-20261130-0014',
    tanggal: '2026-11-30 08:05',
    unit: 'Poli Penyakit Dalam',
    dokter: 'dr. Hendra Wijaya, Sp.PD',
    soap: {
        s: 'Nyeri ulu hati sejak 3 hari lalu disertai mual dan cepat kenyang setelah makan.',
        o: 'TD: 128/82 mmHg | Nadi: 84 x/mnt | Suhu: 36.7 °C | RR: 18 x/mnt | SpO2: 99% | Nyeri tekan epigastrium (+).',
        a: '[P] K30 Functional dyspepsia; [S] K21.9 Gastro-esophageal reflux disease without esophagitis',
        p: 'Edukasi pola makan porsi kecil tapi sering, hindari kopi/pedas, terapi PPI oral.',
    },
    catatanTambahan: {
        anjuranRehabilitasi: 'Tidak diperlukan',
        evaluasi: '-',
        suspekPak: 'Tidak',
        frekuensiSiklus: '-',
        tindakanRehabilitasi: '-',
    },
}

export const tindakanMedisData = [
    {
        id: '1',
        nama: 'Pemeriksaan Dokter Spesialis Penyakit Dalam (TND-001)',
        petugas: 'dr. Hendra Wijaya, Sp.PD',
        keterangan: 'Konsultasi & pemeriksaan fisik lengkap',
        waktu: '2026-11-30 08:25',
    },
    {
        id: '2',
        nama: 'Pemeriksaan EKG 12 Lead (TND-014)',
        petugas: 'Ns. Rina Kartika, S.Kep',
        keterangan: 'Irama sinus normal, HR 82 bpm',
        waktu: '2026-11-30 08:15',
    },
]

export const eResepData = [
    {
        id: 'rx-1',
        resep: 'R/ Omeprazole 20 mg Caps No. XX',
        signa: 'S 2 dd 1 caps (30 menit sebelum makan)',
    },
    {
        id: 'rx-2',
        resep: 'R/ Sucralfate Suspensi 100 mL Fls No. I',
        signa: 'S 3 dd 1 Cth (1 jam sebelum makan)',
    },
    {
        id: 'rx-3',
        resep: 'R/ Domperidone 10 mg Tab No. XV',
        signa: 'S 3 dd 1 tab (bila mual)',
    },
]

export const catatanPentingData =
    'Alergi Amoxicillin (ruam kulit & gatal). Hindari obat golongan NSAID tanpa proteksi lambung karena riwayat gastritis erosif.'

export const diagnosisData = [
    {
        urutan: 1,
        kode: 'K30',
        nama: 'Functional dyspepsia',
        tipe: 'Primary',
    },
    {
        urutan: 2,
        kode: 'K21.9',
        nama: 'Gastro-esophageal reflux disease without esophagitis',
        tipe: 'Secondary',
    },
]

export const prosedurData = {
    nama: 'Electrocardiogram',
    kode: '89.52',
}

export const sepData = {
    nomor: '1102R0011126V004829',
    tarifRs: 'Rp 485.000',
    tarifInaCbg: 'Rp 40.000',
}
