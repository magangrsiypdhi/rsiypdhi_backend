<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder kunjungan rawat jalan untuk tanggal hari ini.
 *
 * Memakai konstanta master dari DrAlip2Seeder agar selalu sinkron,
 * membuat MEDIS_ID baru untuk hari ini dengan penyakit berbeda dari
 * kunjungan sebelumnya, dan mengisi data selengkapnya.
 *
 * Jalankan dengan: php artisan db:seed --class=PasienHariIniSeeder
 */
class PasienHariIniSeeder extends Seeder
{
    private const USER_ID = DrAlip2Seeder::USER_ID;

    private const DOKTER_ID = DrAlip2Seeder::DOKTER_ID;

    private const POLIS = DrAlip2Seeder::POLIS;

    /**
     * Kunjungan hari ini per pasien (penyakit baru).
     *
     * @var array<string, array<string, mixed>>
     */
    private const TODAY_VISITS = [
        'ALIP00000001' => [
            'jam' => '08:00',
            'poli_id' => 'POAL',
            'status_antri' => 1,
            'antrian' => 1,
            'group_antrian' => 'A',
            'konfirmasi' => 1,
            'status_bayar' => '0',
            'diagnosa' => [
                'kode' => 'A09',
                'nama' => 'Infectious gastroenteritis and colitis, unspecified',
            ],
            'prosedur' => [
                'kode' => '89.7',
                'nama' => 'General physical examination',
            ],
            'keluhan' => 'Diare dan mual sejak 2 hari',
            'riwayat_dahulu' => 'Tidak ada riwayat penyakit kronis',
            'riwayat_keluarga' => 'Tidak ada riwayat penyakit keluarga',
            'informasi_lain' => 'Pasien mengeluh BAB cair 5x dalam 2 hari',
            'diagnosa_keperawatan' => [['kode' => 'D.0020', 'nama' => 'Diare']],
            'masalah_medis' => [
                'nama' => 'Diare',
                'sasaran' => 'Frekuensi BAB tidak lebih dari 3x dalam 24 jam',
            ],
            'obat_dipakai' => 'Oralit 240 ml tiap kali diare',
        ],
        'ALIP00000002' => [
            'jam' => '08:15',
            'poli_id' => 'POAL2',
            'status_antri' => 1,
            'antrian' => 2,
            'group_antrian' => 'A',
            'konfirmasi' => 1,
            'status_bayar' => '0',
            'diagnosa' => [
                'kode' => 'R51',
                'nama' => 'Headache',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Sakit kepala sebelah sejak 1 hari',
            'riwayat_dahulu' => 'Tidak ada riwayat penyakit kronis',
            'riwayat_keluarga' => 'Ibu memiliki riwayat migrain',
            'informasi_lain' => 'Keluhan membaik setelah istirahat',
            'diagnosa_keperawatan' => [
                ['kode' => 'D.0077', 'nama' => 'Nyeri Akut'],
            ],
            'masalah_medis' => [
                'nama' => 'Nyeri akut',
                'sasaran' => 'Skor nyeri tidak lebih dari 3 dalam skala 0-10',
            ],
            'obat_dipakai' => 'Paracetamol 500 mg bila nyeri',
        ],
        'ALIP00000003' => [
            'jam' => '08:45',
            'poli_id' => 'POAL4',
            'status_antri' => 1,
            'antrian' => 3,
            'group_antrian' => 'A',
            'konfirmasi' => 1,
            'status_bayar' => '0',
            'diagnosa' => [
                'kode' => 'K29.5',
                'nama' => 'Chronic gastritis, unspecified',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Perut kembung dan nyeri lambung sejak 5 hari',
            'riwayat_dahulu' => 'Gastritis kronis (3 tahun), kontrol berkala',
            'riwayat_keluarga' => 'Ayah memiliki riwayat penyakit lambung',
            'informasi_lain' => 'Sering telat makan dan makanan pedas',
            'diagnosa_keperawatan' => [
                [
                    'kode' => 'D.0021',
                    'nama' => 'Disfungsi Motalitas Gastrointestinal',
                ],
            ],
            'masalah_medis' => [
                'nama' => 'Disfungsi motilitas gastrointestinal',
                'sasaran' => 'Keluhan nyeri lambung berkurang dan toleransi makanan meningkat',
            ],
            'obat_dipakai' => 'Omeprazole 20 mg 1x1 sebelum makan',
        ],
        'ALIP00000004' => [
            'jam' => '09:00',
            'poli_id' => 'POAL3',
            'status_antri' => 2,
            'antrian' => 1,
            'group_antrian' => 'B',
            'konfirmasi' => 1,
            'status_bayar' => '0',
            'diagnosa' => [
                'kode' => 'J45.9',
                'nama' => 'Asthma, unspecified',
            ],
            'prosedur' => [
                'kode' => '89.7',
                'nama' => 'General physical examination',
            ],
            'keluhan' => 'Sesak napas dan mengi sejak 1 hari',
            'riwayat_dahulu' => 'Asma sejak kanak-kanak, sering kambuh saat debu',
            'riwayat_keluarga' => 'Adik memiliki riwayat asma',
            'informasi_lain' => 'Riwayat alergi debu, membawa inhaler sendiri',
            'diagnosa_keperawatan' => [
                ['kode' => 'D.0005', 'nama' => 'Pola Napas Tidak Efektif'],
                [
                    'kode' => 'D.0001',
                    'nama' => 'Bersihan Jalan Napas Tidak Efektif',
                ],
            ],
            'masalah_medis' => [
                'nama' => 'Asma tidak terkontrol',
                'sasaran' => 'Sesak napas berkurang, SpO2 minimal 95%',
            ],
            'obat_dipakai' => 'Salbutamol inhaler 2x sehari',
        ],
        'ALIP00000005' => [
            'jam' => '09:15',
            'poli_id' => 'POAL4',
            'status_antri' => 2,
            'antrian' => 2,
            'group_antrian' => 'B',
            'konfirmasi' => 1,
            'status_bayar' => '1',
            'diagnosa' => [
                'kode' => 'J06.9',
                'nama' => 'Acute upper respiratory infection, unspecified',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Batuk dan pilek sejak 2 hari',
            'riwayat_dahulu' => 'Tidak ada riwayat penyakit kronis',
            'riwayat_keluarga' => 'Tidak ada riwayat penyakit keluarga',
            'informasi_lain' => 'Bekerja di luar ruangan, sering kehujanan',
            'diagnosa_keperawatan' => [
                [
                    'kode' => 'D.0001',
                    'nama' => 'Bersihan Jalan Napas Tidak Efektif',
                ],
            ],
            'masalah_medis' => [
                'nama' => 'Infeksi saluran napas atas',
                'sasaran' => 'Keluhan batuk dan pilek berkurang dalam 3 hari',
            ],
            'obat_dipakai' => 'Cetirizine 10 mg 1x1 malam hari',
        ],
        'ALIP00000006' => [
            'jam' => '09:30',
            'poli_id' => 'POAL',
            'status_antri' => 1,
            'antrian' => 3,
            'group_antrian' => 'B',
            'konfirmasi' => 0,
            'status_bayar' => '0',
            'diagnosa' => [
                'kode' => 'M54.5',
                'nama' => 'Low back pain',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Nyeri punggung bawah sejak 3 hari',
            'riwayat_dahulu' => 'Tidak ada riwayat penyakit kronis',
            'riwayat_keluarga' => 'Tidak ada riwayat penyakit keluarga',
            'informasi_lain' => 'Banyak duduk saat kuliah dan bekerja',
            'diagnosa_keperawatan' => [
                ['kode' => 'D.0077', 'nama' => 'Nyeri Akut'],
            ],
            'masalah_medis' => [
                'nama' => 'Nyeri muskuloskeletal',
                'sasaran' => 'Nyeri berkurang dan mobilitas meningkat',
            ],
            'obat_dipakai' => 'Ibuprofen 400 mg 3x1 setelah makan',
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->ensurePoliklinik();
            $this->ensureDokter();
            $this->ensureJadwal();
            $this->ensurePasien();
            $this->seedKunjungan();
        });

        // Kunjungan uji lama yang belum punya data tarif
        (new DrAlip2Seeder)->backfillTarifKlaim();

        // Pemeriksaan uji lama yang belum punya data rehab
        (new DrAlip2Seeder)->backfillPemeriksaan();

        // Kunjungan uji lama yang belum punya penunjang lain
        (new DrAlip2Seeder)->backfillPenunjangLain();
    }

    private function ensurePoliklinik(): void
    {
        foreach (self::POLIS as $poliId => $poli) {
            $this->upsert(
                'rs.RS_POLIKLINIK',
                ['poli_id' => $poliId],
                [
                    'name' => $poli['name'],
                    'description' => 'Poliklinik untuk pengujian UI '.self::USER_ID,
                    'modiby' => self::USER_ID,
                    'modidate' => now(),
                    'cek_diagnosa' => 1,
                    'image' => null,
                    'map_bpjs' => null,
                    'active' => 1,
                    'antrian' => 'AUTO',
                    'santrianonline' => 0,
                    'ket_anjungan' => '1',
                    'tampilkan' => '1',
                    'sep_anjungan' => '1',
                ],
            );
        }
    }

    private function ensureDokter(): void
    {
        $this->upsert(
            'rs.RS_DOKTER',
            ['dr_id' => self::DOKTER_ID],
            [
                'name' => 'dr. Alip Test, Sp.PD',
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'poli_id' => DrAlip2Seeder::POLI_ID,
                'aktif' => 1,
                'max_pasien' => 1000,
                'exp_sip' => now()->addYears(5)->format('Y-m-d H:i:s'),
                'exp_str' => now()->addYears(5)->format('Y-m-d H:i:s'),
                'nama_dokter_asli' => 'dr. Alip Test, Sp.PD',
                'status_str' => 'Aktif',
            ],
        );
    }

    private function ensureJadwal(): void
    {
        foreach (range(0, 6) as $hari) {
            foreach (self::POLIS as $poli) {
                $this->upsert(
                    'rs.RS_DOKTER_JADWAL',
                    [
                        'dr_id' => self::DOKTER_ID,
                        'hari' => (string) $hari,
                        'tempat' => $poli['name'],
                    ],
                    [
                        'time_start' => '1900-01-01 '.$poli['time_start'],
                        'time_end' => '1900-01-01 '.$poli['time_end'],
                        'note' => 'Jadwal testing UI',
                        'modiby' => self::USER_ID,
                        'modidate' => now(),
                        'kuota' => 100,
                        'kuota_online' => 50,
                        'kuota_offline' => 50,
                        'check_assesmen' => '1',
                    ],
                );
            }
        }
    }

    private function ensurePasien(): void
    {
        foreach (DrAlip2Seeder::PATIENTS as $pasienId => $patient) {
            $tglLahir = Carbon::parse($patient['tgl_lahir']);

            $this->upsert(
                'rs.RS_PASIEN',
                ['pasien_id' => $pasienId],
                [
                    'no_rm' => $patient['no_rm'],
                    'tipe_pasien' => '1',
                    'dr_id' => self::DOKTER_ID,
                    'name' => $patient['name'],
                    'address' => $patient['address'],
                    'tempat_lahir' => $patient['tempat_lahir'],
                    'tgl_lahir' => $tglLahir->format('Y-m-d 00:00:00'),
                    'umur' => $tglLahir->age,
                    'gol_darah' => $patient['gol_darah'],
                    'berat' => $patient['berat'],
                    'tinggi' => $patient['tinggi'],
                    'agama_id' => 'AG01',
                    'gender' => $patient['gender'],
                    'status_kawin' => $patient['status_kawin'],
                    'telephone' => $patient['telephone'],
                    'mobile' => $patient['telephone'],
                    'tgl_daftar' => now()->format('Y-m-d H:i:s'),
                    'asuransi_id' => 'UMUM',
                    'alergi' => $patient['alergi'],
                    'modiby' => self::USER_ID,
                    'modidate' => now(),
                    'status_aktif' => 1,
                ],
            );
        }
    }

    private function seedKunjungan(): void
    {
        foreach (self::TODAY_VISITS as $pasienId => $visit) {
            $patient = array_merge(DrAlip2Seeder::PATIENTS[$pasienId], $visit);
            $this->seedVisit($pasienId, $patient);
        }
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedVisit(string $pasienId, array $patient): void
    {
        $datetime = Carbon::today()->setTimeFromTimeString(
            $patient['jam'].':00',
        );
        $medisId = $this->makeMedisId($pasienId, $datetime);
        $isSelesai = (int) $patient['status_antri'] === 2;
        $diagnosaNama = $patient['diagnosa']['nama'];

        $this->upsert(
            'rs.RS_PASIEN_MEDIS',
            ['medis_id' => $medisId],
            [
                'pasien_id' => $pasienId,
                'dr_id' => self::DOKTER_ID,
                'poli_id' => $patient['poli_id'],
                'radio_id' => null,
                'lab_id' => null,
                'diagnosa' => $diagnosaNama,
                'status_bayar' => $patient['status_bayar'],
                'note' => null,
                'datetime_medis' => $datetime->format('Y-m-d H:i:s'),
                'medis_type' => '1',
                'medis_trx_type' => '1',
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'rujukan_id' => 'RJ00',
                'nama_rujukan' => null,
                'rujukan_data_id' => 'NR001',
                'antrian' => $patient['antrian'],
                'trranap' => 0,
                'norujukan' => '',
                'tglrujukan' => $datetime->format('Y-m-d 00:00:00'),
                'tensi' => '120/80',
                'nadi' => '80',
                'suhu' => '36.8',
                'respirasi' => '20',
                'bb' => (string) $patient['berat'],
                'tb' => (string) $patient['tinggi'],
                'nyeri' => '0',
                'subjektif' => 'Keluhan Utama: '.$patient['keluhan'],
                'status_antri' => $patient['status_antri'],
                'lk' => '40',
                'potensi_prb' => '0',
                'srb' => '0',
                'status_srb' => '0',
                'asuransi_id' => 'UMUM',
                'tgl_cetak_checklist' => $datetime->format('Y-m-d H:i:s'),
                'tgl_diperiksa_dokter' => $isSelesai
                    ? $datetime->copy()->addMinutes(15)->format('Y-m-d H:i:s')
                    : null,
                'group_antrian' => $patient['group_antrian'],
                'skip' => 0,
                'konfirmasi_kedatangan' => $patient['konfirmasi'],
                'tgl_konfirmasi_kedatangan' => $patient['konfirmasi']
                    ? $datetime->format('Y-m-d H:i:s')
                    : null,
                'waktu_cek_in' => $patient['konfirmasi']
                    ? $datetime->format('H:i')
                    : null,
                'pasien_baru' => 0,
                'status_jpk' => 0,
                'status_kasus' => 0,
                'status_assesmen' => '1',
            ],
        );

        $this->seedTriase($medisId, $patient, $datetime);
        $this->seedPeriksa($medisId, $patient, $datetime);
        $this->seedAsesmen($medisId, $patient, $datetime);
        $this->seedPermasalahanMedis($medisId, $patient, $datetime);
        $this->seedDiagnosaKeperawatan($medisId, $patient, $datetime);
        $this->seedDiagnosa($medisId, $patient, $datetime);
        $this->seedProsedur($medisId, $patient);
        $this->seedTindakan($medisId, $datetime);
        $this->seedResep($medisId, $pasienId, $patient, $datetime);
        $this->seedPenunjang($medisId, $datetime);
        (new DrAlip2Seeder)->seedPenunjangLain($medisId, $pasienId, $patient, $datetime);
        $this->seedCatatan($pasienId, $patient, $medisId, $datetime);
        $this->seedTarifKlaim($medisId, $patient, $datetime);
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedTriase(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $this->upsert(
            'rs.RS_TRIASE',
            ['medis_id' => $medisId],
            [
                'cara_masuk' => 'Jalan',
                'sudah_terpasang' => '-',
                'alasan_datang' => 'Datang Sendiri',
                'kendaraan' => '-',
                'nama_pengantar' => '-',
                'no_telp_pengantar' => '-',
                'kasus' => 'Non Trauma',
                'icd_10' => $patient['diagnosa']['kode'].
                    ' - '.
                    $patient['diagnosa']['nama'],
                'keluhan_utama' => $patient['keluhan'],
                'level_triase' => 'PACS 3',
                'kesadaran' => 'Sadar Penuh',
                'tekanan_darah' => '120/80',
                'pernapasan' => '20',
                'saturasi' => '98',
                'nadi' => '80',
                'temperatur' => '36.8',
                'nyeri' => '0',
                'bb' => (string) $patient['berat'],
                'tb' => (string) $patient['tinggi'],
                'skor' => '3',
                'keputusan' => 'Ruang Pemeriksaan',
                'modidate' => now(),
                'modiby' => self::USER_ID,
                'resiko' => 'TIDAK',
                'warna_wpss' => 'KODE HIJAU',
                'warna_keputusan' => 'KODE HIJAU',
                'catatan' => 'Data testing UI '.self::USER_ID,
                'usia_tahun' => (string) Carbon::parse($patient['tgl_lahir'])
                    ->age,
                'crt' => '2',
                'wpss_kesadaran' => '0',
                'wpss_sistolik' => '0',
                'wpss_nadi' => '0',
                'wpss_respirasi' => '0',
                'wpss_temperatur' => '0',
                'wpss_saturasi' => '0',
                'wpss_crt' => '',
                'norm' => 'ALIP'.substr($patient['no_rm'], -3),
                'nama' => $patient['name'],
                'tgllahir' => Carbon::parse($patient['tgl_lahir'])->format(
                    'd-M-Y',
                ),
                'kontak_awal' => $datetime->format('d-M-Y, H:i'),
                'status_hamil' => null,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedPeriksa(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $keluhan = $patient['keluhan'];
        $diagnosa = $patient['diagnosa']['nama'];
        $planing = 'Terapi medikamentosa, edukasi dan kontrol sesuai keluhan';

        $this->upsert(
            'rs.RS_PERIKSA',
            ['trx_id' => $medisId],
            [
                'pemeriksaan' => DrAlip2Seeder::buatTeksPemeriksaan($patient, $planing),
                'dt_periksa' => $datetime
                    ->copy()
                    ->addMinutes(15)
                    ->format('Y-m-d H:i:s'),
                'dr_id' => self::DOKTER_ID,
                'seq' => 1,
                'subyektif' => "Keluhan Utama: {$keluhan}\r\n".
                    "Riwayat Penyakit Sekarang: {$keluhan}\r\n".
                    "Riwayat Penyakit Dahulu: {$patient['riwayat_dahulu']}\r\n".
                    "Riwayat Penyakit Keluarga: {$patient['riwayat_keluarga']}\r\n".
                    "Informasi Lain: {$patient['informasi_lain']}",
                'obyektif' => "Kepala: Normocephal\r\n".
                    "Leher: Tidak ada pembesaran KGB\r\n".
                    "Thorax: Simetris\r\n".
                    "Cor: S1 S2 reguler\r\n".
                    "Pulmo: Vesikuler, tidak ada ronki/wheezing\r\n".
                    "Abdomen: Supel, BU normal\r\n".
                    "Ekstremitas: Akral hangat, CRT < 2 detik\r\n".
                    "Status Lokalis: -\r\n".
                    "Pemeriksaan Lain: -\r\n".
                    'Status Mental: Compos mentis, kooperatif',
                'assesment' => $diagnosa,
                'planing' => $planing,
                'tensi' => '120/80',
                'suhu' => '36.8',
                'nadi' => '80',
                'resp' => '20',
                'bb' => (string) $patient['berat'],
                'tb' => (string) $patient['tinggi'],
                'nyeri' => '0',
                'lk' => '40',
                'spo2' => '98',
                'keadaan_umum' => 'Baik',
                'kesadaran' => 'Compos mentis',
                'keluhan_utama' => 'Keluhan Utama: '.$keluhan,
                'rps' => 'Riwayat Penyakit Sekarang: '.$keluhan,
                'rpd' => 'Riwayat Penyakit Dahulu: '.$patient['riwayat_dahulu'],
                'rpk' => 'Riwayat Penyakit Keluarga: '.
                    $patient['riwayat_keluarga'],
                'informasi_lain' => 'Informasi Lain: '.$patient['informasi_lain'],
                'pf_kepala' => 'Kepala: Normocephal',
                'pf_leher' => 'Leher: Tidak ada pembesaran KGB',
                'pf_thorax' => 'Thorax: Simetris',
                'pf_cor' => 'Cor: S1 S2 reguler',
                'pf_pulmo' => 'Pulmo: Vesikuler, tidak ada ronki/wheezing',
                'pf_abdomen' => 'Abdomen: Supel, BU normal',
                'pf_ekstremis' => 'Ekstremitas: Akral hangat, CRT < 2 detik',
                'pf_status_lokalis' => 'Status Lokalis: -',
                'pf_pem_lain' => 'Pemeriksaan Lain: -',
                'pf_status_mental' => 'Status Mental: Compos mentis, kooperatif',
                ...DrAlip2Seeder::REHAB_PERIKSA,
                'status_assesmen' => '1',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedAsesmen(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $obatDipakai = trim((string) ($patient['obat_dipakai'] ?? ''));
        $hasObatDipakai = $obatDipakai !== '';

        $this->upsert(
            'rs.RS_ASS_RAWAT_JALAN',
            ['trx_id' => $medisId],
            [
                'riwayat_pengobatan' => $hasObatDipakai ? '1' : '0',
                'metode_nyeri' => null,
                'nilai_nyeri' => '0',
                'ket_nyeri' => 'Tidak nyeri',
                'wajib_ibadah' => 'baligh',
                'thoharoh' => 'berwudhu',
                'sholat' => 'berdiri',
                'diagnosa_spiritual' => 'bisa melakukan ibadah standar',
                'ass_psikologis' => 'tenang',
                'jenis_skrining_gizi' => 'dewasa',
                'kesimpulan' => 'Pasien tidak beresiko malnutrisi',
                'kondisi_khusus' => 'bukan kondisi khusus',
                'rujuk_ahli_gizi' => 'tidak perlu rujuk ahli gizi',
                'skor_gizi' => '0',
                'jenis_resiko_jatuh' => 'jatuh dewasa',
                'nilai_resiko_jatuh' => '0',
                'ket_resiko_jatuh' => 'Tidak Beresiko',
                'diagnosa_keperawatan' => $patient['diagnosa_keperawatan'][0]['nama'],
                'status_pernikahan' => $patient['status_kawin'] === '1'
                        ? 'menikah'
                        : 'belum menikah',
                'hub_dengan_keluarga' => 'baik',
                'tempat_tinggal' => 'tinggal di rumah sendiri',
                'agama' => 'islam',
                'pekerjaan' => 'swasta',
                'bimbingan' => 'motivasi kesembuhan',
                'nilai_keyakinan' => 'tidak',
                'status_ekonomi' => 'baik',
                'masalah_perilaku' => 'tidak ada',
                'modidate' => now(),
                'modiby' => self::USER_ID,
                'tgl_assesmen' => $datetime->format('Y-m-d H:i:s'),
                'masalah_keperawatan' => '',
                'keluhan_utama' => $patient['keluhan'],
                'nyeri' => 'tidak',
                'halangan' => 'tidak halangan',
                'alat_bantu' => 'tidak',
                'cacat_tubuh' => 'tidak',
                'keb_edukasi' => 'tidak',
                'tindakan_kep_mandiri' => 'edukasi pasien dan monitor tttv',
                'ket_cacat_tubuh' => '',
                'ket_keb_edukasi' => '',
                'metode_anamnesa' => 'auto anamnesa',
                'ket_anamnesa' => '',
                'gangguan_jiwa' => 'tidak ada',
                'keluarga_gangguan_jiwa' => 'tidak ada',
                'obat_dipakai' => $obatDipakai,
                'tindakan_resiko_jatuh' => 'Edukasi pencegahan risiko jatuh, pastikan lingkungan aman, orientasikan pasien terhadap lingkungan',
                'tambahan_spiritual' => '',
            ],
        );

        $this->upsert(
            'rs.RS_ASS_GIZI',
            ['trx_id' => $medisId],
            [
                'gd1' => '0',
                'gd2' => '0',
                'gd3' => '0',
                'gd4' => '0',
                'gd5' => '0',
                'gd6' => '0',
                'ga1' => '0',
                'ga2' => '0',
                'ga3' => '0',
                'ga4' => '0',
                'skor' => '0',
                'keterangan' => 'Tidak Beresiko Malnutrisi',
                'rujuk_ag' => '0',
                'resiko_tinggi' => '0',
            ],
        );

        $this->upsert(
            'rs.RS_ASS_JATUH',
            ['trx_id' => $medisId],
            [
                'rjd1' => '0',
                'rjd2' => '0',
                'rja1' => '0',
                'rja2' => '0',
                'hasil' => 'Tidak Berisiko',
            ],
        );

        $this->upsert(
            'rs.RS_REKONSILIASI_OBAT_RAJAL',
            [
                'trx_id' => $medisId,
                'nama_obat' => 'Paracetamol 500 mg',
            ],
            [
                'dosis' => '3x1 tablet',
                'penggunaan_terakhir' => 'Sesuai keluhan',
                'modidate' => now(),
                'modiby' => self::USER_ID,
            ],
        );

        if ($hasObatDipakai) {
            $this->upsert(
                'rs.RS_REKONSILIASI_OBAT_RAJAL',
                [
                    'trx_id' => $medisId,
                    'nama_obat' => $obatDipakai,
                ],
                [
                    'dosis' => 'Sesuai resep dokter',
                    'penggunaan_terakhir' => 'Rutin',
                    'modidate' => now(),
                    'modiby' => self::USER_ID,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedPermasalahanMedis(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $masalah = $patient['masalah_medis'];

        $this->upsert(
            'rs.RS_PERMASALAHAN_MEDIS_PASIEN',
            [
                'medis_id' => $medisId,
            ],
            [
                'seq_no' => '1',
                'nama_masalah' => $masalah['nama'],
                'sasaran' => $masalah['sasaran'],
                'modidate' => $datetime->format('Y-m-d H:i:s'),
                'modiby' => self::USER_ID,
            ],
        );

        $this->upsert(
            'rs.RS_PERIKSA',
            ['trx_id' => $medisId],
            [
                'masalah_medis' => $masalah['nama'],
                'tolak_ukur' => $masalah['sasaran'],
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedDiagnosaKeperawatan(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        foreach ($patient['diagnosa_keperawatan'] as $index => $diagnosa) {
            $this->upsert(
                'rs.RS_DATA_DIAGNOSA_KEPERAWATAN',
                [
                    'diagnosa_id' => $medisId,
                    'seq_no' => $index + 1,
                ],
                [
                    'perawat_id' => self::USER_ID,
                    'diagnosa' => $diagnosa['nama'],
                    'note' => 'Diagnosa keperawatan testing UI',
                    'dt_diagnosa' => $datetime
                        ->copy()
                        ->addMinutes(15)
                        ->format('Y-m-d H:i:s'),
                    'modiby' => self::USER_ID,
                    'modidate' => now(),
                    'penyakit_id' => $diagnosa['kode'],
                    'nama_perawat' => 'dr. Alip Test, Sp.PD',
                    'created_id' => self::USER_ID,
                    'active' => 1,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedDiagnosa(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $payload = [
            'diagnosa_type' => '2',
            'dr_id' => self::DOKTER_ID,
            'diagnosa' => $patient['diagnosa']['nama'],
            'note' => 'Diagnosa testing UI (kunjungan hari ini)',
            'dt_diagnosa' => $datetime
                ->copy()
                ->addMinutes(15)
                ->format('Y-m-d H:i:s'),
            'modiby' => self::USER_ID,
            'modidate' => now(),
            'penyakit_id' => $patient['diagnosa']['kode'],
            'ps' => 1,
            'approved' => 0,
            'active' => 1,
        ];

        $this->upsert(
            'rs.RS_DIAGNOSA_DOKTER',
            [
                'diagnosa_id' => $medisId,
                'seq_no' => 1,
            ],
            $payload,
        );

        $this->upsert(
            'rs.RS_DIAGNOSA',
            [
                'diagnosa_id' => $medisId,
                'seq_no' => 1,
            ],
            $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedProsedur(string $medisId, array $patient): void
    {
        $payload = [
            'icd9' => $patient['prosedur']['kode'],
            'modidate' => now(),
            'modiby' => self::DOKTER_ID,
            'nama' => $patient['prosedur']['nama'],
            'keterangan' => 'Prosedur testing UI',
            'active' => 1,
        ];

        $this->upsert(
            'rs.RS_PROCEDURE_PASIEN_DOKTER',
            [
                'trx_id' => $medisId,
                'nama' => $patient['prosedur']['nama'],
            ],
            $payload,
        );

        $this->upsert(
            'rs.RS_PROCEDURE_PASIEN',
            [
                'trx_id' => $medisId,
                'nama' => $patient['prosedur']['nama'],
            ],
            $payload,
        );
    }

    private function seedTindakan(string $medisId, Carbon $datetime): void
    {
        $this->upsert(
            'rs.RS_MEDIS_TINDAKAN',
            [
                'medis_id' => $medisId,
                'seq_no' => 1,
            ],
            [
                'tindakan_id' => 'E16003',
                'operasi_id' => null,
                'persalinan_id' => null,
                'dr_id' => self::DOKTER_ID,
                'date_time' => $datetime
                    ->copy()
                    ->addMinutes(20)
                    ->format('Y-m-d H:i:s'),
                'note' => 'Tindakan testing UI',
                'harga' => 187500,
                'trx_pasien_mode' => '1',
                'bill_type' => '1',
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'perawat_id' => null,
                'tindakan_mode' => '0',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedResep(
        string $medisId,
        string $pasienId,
        array $patient,
        Carbon $datetime,
    ): void {
        $resep = $patient['obat_dipakai']
            ? strtoupper($patient['obat_dipakai']).
                "\n".
                "Jumlah: 10, 3x1 / 1 Tablet\n".
                "Catatan: diminum setelah makan\n".
                "___________________________________\n"
            : "PARACETAMOL 500 MG TABLET\n".
                "Jumlah: 10, 3x1 / 1 Tablet\n".
                "Catatan: diminum setelah makan\n".
                "___________________________________\n";

        $this->upsert(
            'rs.RS_ANTRI_RESEP',
            [
                'resep_id' => $medisId,
                'pasien_id' => $pasienId,
            ],
            [
                'resep' => $resep,
                'dokter_id' => self::DOKTER_ID,
                'modiby' => self::USER_ID,
                'modidate' => $datetime
                    ->copy()
                    ->addMinutes(20)
                    ->format('Y-m-d H:i:s'),
                'cetak' => null,
                'proses' => null,
                'selesai' => null,
                'ket' => 'RAJAL - '.
                    (self::POLIS[$patient['poli_id']]['name'] ?? ''),
                'approved' => 1,
                'approved_by' => self::USER_ID,
                'approved_time' => now(),
                'resep_fix' => $resep,
                'iter' => null,
                'created_id' => self::USER_ID,
                'edit_resep' => '0',
                'distribusi' => $datetime->toDateString(),
                'status' => 3,
                'type' => '1',
            ],
        );
    }

    private function seedPenunjang(string $medisId, Carbon $datetime): void
    {
        $this->upsert(
            'rs.RS_MEDIS_DETAIL',
            [
                'medis_id' => $medisId,
                'detail_code' => 'LB01G11003',
            ],
            [
                'detail_type' => '1',
                'dr_id' => self::DOKTER_ID,
                'note' => 'Hemoglobin: 13.5 g/dL, Hematokrit: 40 %, Lekosit: 7.2 10^3/uL, Trombosit: 250 10^3/uL',
                'rpt_filename' => null,
                'seq_no' => 1,
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'perawat_id' => null,
                'info_01' => null,
                'info_02' => null,
                'info_03' => null,
                'harga' => 73000,
            ],
        );

        $this->upsert(
            'rs.RS_MEDIS_DETAIL',
            [
                'medis_id' => $medisId,
                'detail_code' => 'F10001',
            ],
            [
                'detail_type' => '2',
                'dr_id' => self::DOKTER_ID,
                'note' => 'Kesan: Tidak tampak kelainan radiologis.',
                'rpt_filename' => null,
                'seq_no' => 2,
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'perawat_id' => null,
                'info_01' => null,
                'info_02' => null,
                'info_03' => null,
                'harga' => 114000,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedCatatan(
        string $pasienId,
        array $patient,
        string $medisId,
        Carbon $datetime,
    ): void {
        $this->upsert(
            'rs.RS_CATATAN_MEDIS_PASIEN',
            [
                'pasien_id' => $pasienId,
                'dokter_id' => self::DOKTER_ID,
                'status' => 1,
            ],
            [
                'catatan' => 'Catatan testing UI untuk '.$patient['name'],
                'modidate' => now(),
                'modiby' => self::USER_ID,
            ],
        );

        $this->upsert(
            'rs.RS_PASIEN_CATATAN_DOKTER',
            [
                'id_pasien' => $pasienId,
                'id_dokter' => self::DOKTER_ID,
            ],
            [
                'catatan' => 'Kontrol ulang 7 hari, diagnosa '.
                    $patient['diagnosa']['nama'],
                'modiby' => self::USER_ID,
                'modidate' => now(),
            ],
        );

        $seqNo = $this->resolveMedicalRecordSeq($pasienId, $medisId);

        $this->upsert(
            'rs.RS_MEDICAL_RECORD',
            [
                'pasien_id' => $pasienId,
                'seq_no' => $seqNo,
            ],
            [
                'data_medis' => $patient['diagnosa']['nama'],
                'note' => 'Data testing UI '.self::USER_ID,
                'dt_record' => $datetime->format('Y-m-d H:i:s'),
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'dr_id' => self::DOKTER_ID,
                'diagnosa_id' => $medisId,
                'seq_no1' => $seqNo,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    private function seedTarifKlaim(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $nomorSep = 'SEP-'.$medisId;
        $antrianOffset = ((int) ($patient['antrian'] ?? 1)) * 10000;
        $konsultasi = 50000 + $antrianOffset;
        $keperawatan = 15000;
        $penunjang = 25000;
        $laboratorium = 45000;
        $obat = 35000 + $antrianOffset;
        $bmhp = 10000;
        $totalCbg = 225000 + ($antrianOffset * 2);

        $this->upsert(
            'rs.INA_PASIEN',
            ['TRXID' => $medisId],
            [
                'nomor_sep' => $nomorSep,
                'nomor_rm' => $patient['no_rm'],
                'nama_pasien' => $patient['name'],
                'tgl_lahir' => $patient['tgl_lahir'].' 00:00:00',
                'gender' => $patient['gender'],
                'tgl_input' => $datetime->format('Y-m-d H:i:s'),
            ],
        );

        $this->upsert(
            'rs.INA_DATA_KLAIM',
            ['nomor_sep' => $nomorSep],
            [
                'tgl_masuk' => $datetime->format('Y-m-d H:i:s'),
                'tgl_pulang' => $datetime->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
                'prosedur_non_bedah' => '0',
                'konsultasi' => (string) $konsultasi,
                'tenaga_ahli' => '0',
                'keperawatan' => (string) $keperawatan,
                'penunjang' => (string) $penunjang,
                'radiologi' => '0',
                'laboratorium' => (string) $laboratorium,
                'pelayanan_darah' => '0',
                'rehabilitasi' => '0',
                'kamar' => '0',
                'rawat_intensif' => '0',
                'obat' => (string) $obat,
                'alkes' => '0',
                'bmhp' => (string) $bmhp,
                'sewa_alat' => '0',
                'prosedur_bedah' => '0',
            ],
        );

        $this->upsert(
            'rs.INA_GROUPER',
            ['NOSEP' => $nomorSep],
            [
                'total' => (string) $totalCbg,
                'tglgrouper' => $datetime->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
                'modidate' => now(),
                'modiby' => self::USER_ID,
            ],
        );
    }

    private function resolveMedicalRecordSeq(
        string $pasienId,
        string $medisId,
    ): int {
        $existingSeq = DB::table('rs.RS_MEDICAL_RECORD')
            ->where('pasien_id', $pasienId)
            ->where('diagnosa_id', $medisId)
            ->value('seq_no');

        if ($existingSeq !== null) {
            return (int) $existingSeq;
        }

        $maxSeq = DB::table('rs.RS_MEDICAL_RECORD')
            ->where('pasien_id', $pasienId)
            ->max('seq_no');

        return ((int) $maxSeq) + 1;
    }

    private function makeMedisId(string $pasienId, Carbon $datetime): string
    {
        return $pasienId.$datetime->format('YmdHi');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    private function upsert(
        string $table,
        array $attributes,
        array $values,
    ): void {
        DB::table($table)->updateOrInsert($attributes, $values);
    }
}
