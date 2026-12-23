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
