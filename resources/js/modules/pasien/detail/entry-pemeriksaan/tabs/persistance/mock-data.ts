import type { PemeriksaanUIState } from "../types";

export const HARDCODED_PEMERIKSAAN_STATE: PemeriksaanUIState = {
    poliId: "PO01",
    namaPoli: "Poli Penyakit Dalam",
    keluhanUtama: "Nyeri ulu hati disertai mual sejak 3 hari yang lalu.",
    rps: "Keluhan muncul setelah makan pedas dan asam, membaik sesaat setelah makan, namun kambuh kembali terutama malam hari. Tidak ada muntah darah atau BAB hitam.",
    rpd: "Gastritis kronis | Terkontrol sejak 2024\nHipertensi | Rutin amlodipine 5mg",
    rpk: "Diabetes Melitus | Ayah\nHipertensi | Ibu",
    informasiLain:
        "Konsumsi kopi 2 gelas per hari dan sering telat makan saat lembur.",
    alergi: "Alergi obat NSAID (ibuprofen memicu biduran)",
    keadaanUmum: "Baik",
    kesadaran: "Compos Mentis",
    pfKepala: "CA(-/-) SI(-/-)",
    pfLeher: "Lnn ttb. JVP tidak meningkat",
    pfThorax: "Simetris (+), Jejas (-)",
    pfCor: "s1s2 Reg, Bising (-)",
    pfPulmo: "SDV (+/+) Rh(-/-) Whz(-/-)",
    pfAbdomen:
        "supel (+) BU (+) N, NT (+) epigastrium, Hepar dan splin tidak teraba, Jejas (-), Ascites (-)",
    pfEkstremitas: "akral hangat (+) nadi kuat (+) CRT<2",
    pfStatusLokalis: "-",
    pfStatusMental: "Compos mentis, kooperatif",
    pfPemLain: "-",
    tensi: "130/85",
    nadi: "84",
    resp: "20",
    suhu: "36.7",
    spo2: "99",
    nyeri: "4",
    bb: "68",
    tb: "170",
    lk: "56",
    masalahList: [
        {
            id: "m-1",
            masalah: "Nyeri akut epigastrium",
            sasaran:
                "Skala nyeri turun dari 4 menjadi kurang dari 2 dalam 3 hari.",
        },
        {
            id: "m-2",
            masalah: "Risiko kekambuhan gastritis",
            sasaran:
                "Pasien mematuhi pola makan teratur dan menghindari pemicu asam lambung.",
        },
    ],
    tolakUkur:
        "Nyeri epigastrium berkurang signifikan, mual hilang, dan pasien memahami diet lambung.",
    diagnosaList: [
        {
            id: "dx-1",
            kodeIcd10: "K29.5",
            nama: "Chronic gastritis, unspecified",
            prioritas: "Primer",
        },
        {
            id: "dx-2",
            kodeIcd10: "I10",
            nama: "Essential (primary) hypertension",
            prioritas: "Sekunder",
        },
    ],
    prosedurList: [
        {
            id: "pr-1",
            kodeIcd9: "89.03",
            nama: "Interview and evaluation, described as brief",
        },
    ],
    resepList: [
        {
            id: "rx-1",
            kodeObat: "OBT-1",
            namaObat: "Omeprazole 20 mg Kapsul",
            jumlah: "10",
            aturanPakai: "1x1",
            catatan: "30 menit sebelum makan pagi",
            isRacikan: false,
        },
        {
            id: "rx-2",
            kodeObat: "OBT-2",
            namaObat: "Sucralfate 500 mg/5 mL Suspensi",
            jumlah: "1",
            aturanPakai: "3x1",
            catatan: "1 jam sebelum makan",
            isRacikan: false,
        },
    ],
    isIter: false,
    tglIter: "",
    terapiFT: false,
    terapiOT: false,
    terapiTW: false,
    rehabAnjuran: "",
    rehabFrekuensi: "",
    rehabTindakan: "",
    rehabEvaluasi: "",
    preventif:
        "Hindari makanan pedas, asam, berlemak tinggi, kafein berlebih, serta konsumsi NSAID tanpa anjuran dokter.",
    promotif:
        "Edukasi makan porsi kecil tapi sering secara teratur dan manajemen stres kerja.",
    rehabilitatif:
        "Pemulihan mukosa lambung dan evaluasi toleransi diet bertahap.",
    kuratifTambahan:
        "Kompres hangat area epigastrium bila nyeri ringan muncul.",
    rencanaPenunjang:
        "Darah rutin, gula darah puasa, dan evaluasi keluhan saat kontrol 5 hari.",
    intervensiSpiritual: "Bimbingan Doa",
    ketIntSpiritual: "",
    ketPulang: "Kontrol Ulang",
    ketPulangDetail: "",
    edukasiKepada: "pasien",
    namaKeluarga: "",
    hubunganKeluarga: "",
    alasanEdukasi: "",
    tindakanList: [
        {
            id: "tnd-1",
            kodeTindakan: "B10001",
            namaTindakan: "Konsultasi & Pemeriksaan Dokter Spesialis",
            mode: "Reguler",
            keterangan: "Rawat jalan poli",
        },
    ],
    catatanPenting: "Riwayat alergi NSAID dan hipertensi terkontrol.",
    statusKasus: "lama",
    sifatPenyakit: "kronis",
    tingkatPenularan: "tidak-menular",
    ruangIsolasi: "tidak",
    isPrmrj: true,
    kewaspadaan: [],
};
