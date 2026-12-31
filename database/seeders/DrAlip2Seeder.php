<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder master testing (poliklinik, dokter, user, jadwal, pasien)
 * beserta riwayat kunjungan (kemarin & minggu lalu), lalu memanggil
 * PasienHariIniSeeder untuk kunjungan hari ini.
 *
 * Jalankan dengan: php artisan db:seed --class=DrAlip2Seeder
 */
class DrAlip2Seeder extends Seeder
{
    public const USER_ID = 'dr_alip2';

    public const DOKTER_ID = 'dr_alip2';

    public const OTHER_DOKTER_ID = 'dr_budi2';

    public const EXTRA_DOKTERS = [
        'dr_budi2' => [
            'name' => 'dr. Budi Santoso, Sp.PD',
            'poli_id' => 'POAL2',
            'id_bpjs' => 'BUDI0002',
            'ihs' => '10000000002',
            'nik' => '3201000000000002',
            'nip' => '198202022007011002',
            'jenis_kelamin' => '1',
        ],
        'dr_citra2' => [
            'name' => 'dr. Citra Dewi, Sp.P',
            'poli_id' => 'POAL3',
            'id_bpjs' => 'CITR0003',
            'ihs' => '10000000003',
            'nik' => '3201000000000003',
            'nip' => '198505052010012003',
            'jenis_kelamin' => '2',
        ],
        'dr_hendra2' => [
            'name' => 'dr. Hendra Wijaya, Sp.JP',
            'poli_id' => 'POAL4',
            'id_bpjs' => 'HEND0004',
            'ihs' => '10000000004',
            'nik' => '3201000000000004',
            'nip' => '197909092006011004',
            'jenis_kelamin' => '1',
        ],
    ];

    public const POLI_ID = 'POAL';

    /**
     * Nilai kolom REHAB_* pada rs.RS_PERIKSA untuk pemeriksaan uji.
     *
     * @var array<string, string>
     */
    public const REHAB_PERIKSA = [
        'rehab_anjuran' => 'Kontrol fisioterapi 1x seminggu selama 4 minggu',
        'rehab_evaluasi' => 'Keluhan membaik setelah terapi',
        'rehab_suspek_penyakit_kerja' => 'Tidak ada suspek penyakit kerja',
        'rehab_frekuensi_tindakan_siklus' => '3x seminggu, 12 siklus',
        'rehab_tindakan' => 'Latihan rentang gerak sendi dan latihan kekuatan',
    ];

    /**
     * Poliklinik yang dapat dilayani dokter testing.
     *
     * @var array<string, array{name: string, time_start: string, time_end: string}>
     */
    public const POLIS = [
        'POAL' => [
            'name' => 'KLINIK TEST DR ALIP',
            'time_start' => '08:00:00',
            'time_end' => '10:00:00',
        ],
        'POAL2' => [
            'name' => 'KLINIK TEST DR ALIP 2',
            'time_start' => '10:00:00',
            'time_end' => '12:00:00',
        ],
        'POAL3' => [
            'name' => 'KLINIK TEST DR ALIP 3',
            'time_start' => '13:00:00',
            'time_end' => '15:00:00',
        ],
        'POAL4' => [
            'name' => 'KLINIK TEST DR ALIP 4',
            'time_start' => '15:00:00',
            'time_end' => '17:00:00',
        ],
    ];

    private const DEFAULT_PASSWORD_HASH = '20445520820448522620452522220447521110008';

    /**
     * Pasien deterministic untuk UI testing (riwayat lama).
     *
     * @var array<string, array<string, mixed>>
     */
    public const PATIENTS = [
        'ALIP00000001' => [
            'no_rm' => 'RM-ALIP-001',
            'name' => 'Ahmad Fauzi',
            'gender' => '1',
            'tgl_lahir' => '1985-04-12',
            'tempat_lahir' => 'Yogyakarta',
            'address' => 'Jl. Melati No. 1, Yogyakarta',
            'telephone' => '081200000001',
            'gol_darah' => 'O',
            'berat' => 70,
            'tinggi' => 170,
            'status_kawin' => '1',
            'alergi' => 'Tidak ada',
            'diagnosa' => [
                'kode' => 'J06.9',
                'nama' => 'Acute upper respiratory infection, unspecified',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Batuk pilek sejak 3 hari',
            'riwayat_dahulu' => 'Tidak ada riwayat penyakit kronis',
            'riwayat_keluarga' => 'Tidak ada riwayat alergi atau asma',
            'informasi_lain' => 'Pasien datang bersama keluarga',
            'diagnosa_keperawatan' => [
                [
                    'kode' => 'D.0001',
                    'nama' => 'Bersihan Jalan Napas Tidak Efektif',
                ],
            ],
            'obat_dipakai' => null,
        ],
        'ALIP00000002' => [
            'no_rm' => 'RM-ALIP-002',
            'name' => 'Siti Aminah',
            'gender' => '2',
            'tgl_lahir' => '1990-09-21',
            'tempat_lahir' => 'Sleman',
            'address' => 'Jl. Kenanga No. 2, Sleman',
            'telephone' => '081200000002',
            'gol_darah' => 'A',
            'berat' => 55,
            'tinggi' => 158,
            'status_kawin' => '1',
            'alergi' => 'Udang',
            'diagnosa' => [
                'kode' => 'K30',
                'nama' => 'Functional dyspepsia',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Nyeri ulu hati dan mual',
            'riwayat_dahulu' => 'Gastritis (2 tahun)',
            'riwayat_keluarga' => 'Tidak ada riwayat penyakit keluarga',
            'informasi_lain' => 'Alergi udang',
            'diagnosa_keperawatan' => [
                ['kode' => 'D.0077', 'nama' => 'Nyeri Akut'],
            ],
            'obat_dipakai' => null,
        ],
        'ALIP00000003' => [
            'no_rm' => 'RM-ALIP-003',
            'name' => 'Budi Santoso',
            'gender' => '1',
            'tgl_lahir' => '1978-01-15',
            'tempat_lahir' => 'Bantul',
            'address' => 'Jl. Anggrek No. 3, Bantul',
            'telephone' => '081200000003',
            'gol_darah' => 'B',
            'berat' => 82,
            'tinggi' => 172,
            'status_kawin' => '1',
            'alergi' => 'Tidak ada',
            'diagnosa' => [
                'kode' => 'I10',
                'nama' => 'Essential (primary) hypertension',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Kontrol tekanan darah',
            'riwayat_dahulu' => 'Hipertensi (5 tahun), rutin kontrol',
            'riwayat_keluarga' => 'Ayah memiliki riwayat hipertensi',
            'informasi_lain' => 'Pasien kontrol rutin bulanan',
            'diagnosa_keperawatan' => [
                ['kode' => 'D.0080', 'nama' => 'Ansietas'],
            ],
            'obat_dipakai' => 'Amlodipine 5 mg 1x1',
        ],
        'ALIP00000004' => [
            'no_rm' => 'RM-ALIP-004',
            'name' => 'Dewi Lestari',
            'gender' => '2',
            'tgl_lahir' => '1995-06-30',
            'tempat_lahir' => 'Yogyakarta',
            'address' => 'Jl. Mawar No. 4, Yogyakarta',
            'telephone' => '081200000004',
            'gol_darah' => 'AB',
            'berat' => 60,
            'tinggi' => 160,
            'status_kawin' => '0',
            'alergi' => 'Debu',
            'diagnosa' => [
                'kode' => 'E11.9',
                'nama' => 'Type 2 diabetes mellitus without complications',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Lemas dan sering haus',
            'riwayat_dahulu' => 'Diabetes mellitus tipe 2 (3 tahun)',
            'riwayat_keluarga' => 'Ibu memiliki riwayat diabetes mellitus',
            'informasi_lain' => 'Riwayat alergi debu',
            'diagnosa_keperawatan' => [
                [
                    'kode' => 'D.0038',
                    'nama' => 'Risiko Ketidakstabilan Kadar Glukosa Darah',
                ],
                ['kode' => 'D.0077', 'nama' => 'Nyeri Akut'],
            ],
            'obat_dipakai' => 'Metformin 500 mg 2x1',
        ],
        'ALIP00000005' => [
            'no_rm' => 'RM-ALIP-005',
            'name' => 'Rudi Hartono',
            'gender' => '1',
            'tgl_lahir' => '1965-11-08',
            'tempat_lahir' => 'Klaten',
            'address' => 'Jl. Flamboyan No. 5, Klaten',
            'telephone' => '081200000005',
            'gol_darah' => 'O',
            'berat' => 75,
            'tinggi' => 168,
            'status_kawin' => '1',
            'alergi' => 'Tidak ada',
            'diagnosa' => [
                'kode' => 'M54.5',
                'nama' => 'Low back pain',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Nyeri pinggang bawah',
            'riwayat_dahulu' => 'Low back pain berulang (1 tahun)',
            'riwayat_keluarga' => 'Tidak ada riwayat penyakit keluarga',
            'informasi_lain' => 'Pekerjaan duduk lama',
            'diagnosa_keperawatan' => [
                ['kode' => 'D.0077', 'nama' => 'Nyeri Akut'],
            ],
            'obat_dipakai' => 'Ibuprofen 400 mg bila nyeri',
        ],
        'ALIP00000006' => [
            'no_rm' => 'RM-ALIP-006',
            'name' => 'Nur Aini',
            'gender' => '2',
            'tgl_lahir' => '2001-02-14',
            'tempat_lahir' => 'Sleman',
            'address' => 'Jl. Cempaka No. 6, Sleman',
            'telephone' => '081200000006',
            'gol_darah' => 'A',
            'berat' => 50,
            'tinggi' => 155,
            'status_kawin' => '0',
            'alergi' => 'Tidak ada',
            'diagnosa' => [
                'kode' => 'J00',
                'nama' => 'Acute nasopharyngitis (common cold)',
            ],
            'prosedur' => [
                'kode' => '89.03',
                'nama' => 'Interview and evaluation, described as brief',
            ],
            'keluhan' => 'Hidung tersumbat',
            'riwayat_dahulu' => 'Tidak ada riwayat penyakit kronis',
            'riwayat_keluarga' => 'Tidak ada riwayat penyakit keluarga',
            'informasi_lain' => 'Pasien pertama kali berobat',
            'diagnosa_keperawatan' => [
                [
                    'kode' => 'D.0001',
                    'nama' => 'Bersihan Jalan Napas Tidak Efektif',
                ],
            ],
            'obat_dipakai' => null,
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedPoliklinik();
            $this->seedDokter();
            $this->seedUser();
            $this->seedJadwal();
            $this->seedPasien();
            $this->seedRiwayatKunjungan();
        });

        // Sinkronkan kunjungan hari ini (penyakit baru & data lengkap)
        $this->call(PasienHariIniSeeder::class);

        // Kunjungan uji yang dibuat sebelum fitur tarif ditambahkan
        $this->backfillTarifKlaim();

        // Pemeriksaan uji yang dibuat sebelum kolom rehab ikut di-seed
        $this->backfillPemeriksaan();

        // Kunjungan uji yang sudah diperiksa tetapi belum punya penunjang lain
        $this->backfillPenunjangLain();
    }

    private function seedPoliklinik(): void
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

    private function seedDokter(): void
    {
        $this->upsert(
            'rs.RS_DOKTER',
            ['dr_id' => self::DOKTER_ID],
            [
                'name' => 'dr. Alip Test, Sp.PD',
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'poli_id' => self::POLI_ID,
                'pass' => self::DEFAULT_PASSWORD_HASH,
                'aktif' => 1,
                'exp_sip' => now()->addYears(5)->format('Y-m-d H:i:s'),
                'max_pasien' => 1000,
                'id_ppa' => 'DU',
                'id_bpjs' => 'ALIP0001',
                'exp_str' => now()->addYears(5)->format('Y-m-d H:i:s'),
                'nama_dokter_asli' => 'dr. Alip Test, Sp.PD',
                'status_str' => 'Aktif',
                'dr_id_pengganti_str' => null,
                'isgroup' => 0,
                'ihs' => '10000000001',
                'nik' => '3201000000000001',
                'bedah' => 0,
                'nip' => '198001012005011001',
                'jenis_kelamin' => '1',
                'reservasi_skdp' => '0',
            ],
        );

        foreach (self::EXTRA_DOKTERS as $drId => $dokter) {
            $this->upsert(
                'rs.RS_DOKTER',
                ['dr_id' => $drId],
                [
                    'name' => $dokter['name'],
                    'modiby' => self::USER_ID,
                    'modidate' => now(),
                    'poli_id' => $dokter['poli_id'],
                    'pass' => self::DEFAULT_PASSWORD_HASH,
                    'aktif' => 1,
                    'exp_sip' => now()->addYears(5)->format('Y-m-d H:i:s'),
                    'max_pasien' => 1000,
                    'id_ppa' => 'DU',
                    'id_bpjs' => $dokter['id_bpjs'],
                    'exp_str' => now()->addYears(5)->format('Y-m-d H:i:s'),
                    'nama_dokter_asli' => $dokter['name'],
                    'status_str' => 'Aktif',
                    'dr_id_pengganti_str' => null,
                    'isgroup' => 0,
                    'ihs' => $dokter['ihs'],
                    'nik' => $dokter['nik'],
                    'bedah' => 0,
                    'nip' => $dokter['nip'],
                    'jenis_kelamin' => $dokter['jenis_kelamin'],
                    'reservasi_skdp' => '0',
                ],
            );
        }
    }

    private function seedUser(): void
    {
        $this->upsert(
            'rs.RS_USER',
            ['user_id' => self::USER_ID],
            [
                'group_id' => 'dokter',
                'user_name' => self::USER_ID,
                'password' => self::DEFAULT_PASSWORD_HASH,
                'login_status' => '0',
                'last_login' => null,
                'lock_status' => '0',
                'change_password' => '0',
                'password_date' => now(),
                'user_rule' => '1111',
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'default_poli' => self::POLI_ID,
                'default_bangsal' => null,
                'dr_id' => self::DOKTER_ID,
                'perawat_id' => null,
                'md5' => null,
                'nik_karyawan' => 'ALIP0001',
                'user_asli' => '1',
                'menu_user' => null,
            ],
        );
    }

    private function seedJadwal(): void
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
                        'antrian' => null,
                        'estimasi_pelayanan' => null,
                        'antrian_panggil' => null,
                        'kuota_jkn' => 50,
                        'kuota_non_jkn' => 50,
                        'catatan' => null,
                        'check_assesmen' => '1',
                    ],
                );
            }
        }
    }

    private function seedPasien(): void
    {
        foreach (self::PATIENTS as $pasienId => $patient) {
            $tglLahir = Carbon::parse($patient['tgl_lahir']);

            $this->upsert(
                'rs.RS_PASIEN',
                ['pasien_id' => $pasienId],
                [
                    'no_rm' => $patient['no_rm'],
                    'tipe_pasien' => '1',
                    'dr_id' => self::DOKTER_ID,
                    'name' => $patient['name'],
                    'family_name' => null,
                    'address' => $patient['address'],
                    'prop_id' => 'PV14',
                    'kab_id' => 'PV1402',
                    'kec_id' => 'PV140210',
                    'kel_id' => 'PV14021001',
                    'postcode' => '55281',
                    'tempat_lahir' => $patient['tempat_lahir'],
                    'tgl_lahir' => $tglLahir->format('Y-m-d 00:00:00'),
                    'umur' => $tglLahir->age,
                    'gol_darah' => $patient['gol_darah'],
                    'berat' => $patient['berat'],
                    'tinggi' => $patient['tinggi'],
                    'agama_id' => 'AG01',
                    'gender' => $patient['gender'],
                    'status_kawin' => $patient['status_kawin'],
                    'pasangan' => '',
                    'warga_negara' => 'WNI',
                    'nama_ayah' => '',
                    'nama_ibu' => '',
                    'pend_id' => 'PD03',
                    'pek_id' => 'PK01',
                    'ras_id' => 'RA03',
                    'telephone' => $patient['telephone'],
                    'mobile' => $patient['telephone'],
                    'email' => str_replace(' ', '', strtolower($patient['name'])).
                        '@example.test',
                    'tgl_daftar' => now()->format('Y-m-d H:i:s'),
                    'asuransi_id' => 'UMUM',
                    'prsh_id' => '',
                    'kelas_asuransi' => '',
                    'jenis_anggota' => '',
                    'no_asuransi' => null,
                    'asuransi_type_id' => '',
                    'asuransi_info' => '',
                    'asuransi_parent' => '',
                    'asuransi_polis' => null,
                    'rm_pos' => null,
                    'modiby' => self::USER_ID,
                    'modidate' => now(),
                    'status_rm' => '0',
                    'status_drm' => '0',
                    'status_daftar' => '0',
                    'alergi' => $patient['alergi'],
                    'status_covid' => null,
                    'tgl_kematian' => null,
                    'tgl_akhir_ralan' => null,
                    'tgl_akhir_ranap' => null,
                    'medis_id_akhir_ralan' => null,
                    'opname_id_akhir_ranap' => null,
                    'no_passport' => null,
                    'prmrj' => null,
                    'email_asli' => null,
                    'user_mobile' => null,
                    'validasi_nik' => 1,
                    'validasi_hp' => 1,
                    'panggilan' => null,
                    'ihs' => null,
                    'mobile_jkn' => null,
                    'status_aktif' => 1,
                    'ket_status' => null,
                    'tgl_non_aktif' => null,
                    'nik_ibu' => null,
                ],
            );
        }
    }

    /**
     * Hanya mengisi riwayat kunjungan (kemarin & minggu lalu).
     * Kunjungan hari ini ditangani oleh PasienHariIniSeeder.
     */
    private function seedRiwayatKunjungan(): void
    {
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();
        $lastWeek = $today->copy()->subWeek();

        $visits = [
            // Kemarin: sudah diperiksa & lunas (untuk riwayat kunjungan).
            [
                'pasien_id' => 'ALIP00000003',
                'poli_id' => 'POAL2',
                'datetime' => $yesterday->copy()->setTime(8, 0),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // Kemarin: belum diperiksa.
            [
                'pasien_id' => 'ALIP00000001',
                'poli_id' => 'POAL3',
                'datetime' => $yesterday->copy()->setTime(8, 30),
                'status_antri' => 1,
                'antrian' => 2,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '0',
                'full' => false,
            ],
            // Minggu lalu: sudah diperiksa & lunas.
            [
                'pasien_id' => 'ALIP00000002',
                'poli_id' => 'POAL4',
                'datetime' => $lastWeek->copy()->setTime(9, 0),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // Minggu lalu: riwayat kedua pasien ALIP00000005 untuk detail riwayat medis.
            [
                'pasien_id' => 'ALIP00000005',
                'poli_id' => 'POAL2',
                'datetime' => $lastWeek->copy()->setTime(10, 0),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // Minggu lalu: riwayat Ahmad Fauzi (ALIP00000001) dengan dokter lain (dr_budi2) untuk uji filter "Dokter Saya".
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => self::OTHER_DOKTER_ID,
                'poli_id' => 'POAL2',
                'datetime' => $lastWeek->copy()->setTime(11, 0),
                'status_antri' => 2,
                'antrian' => 2,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // 2 minggu lalu: Ahmad Fauzi dengan dr_citra2
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => 'dr_citra2',
                'poli_id' => 'POAL3',
                'datetime' => $today->copy()->subWeeks(2)->setTime(9, 15),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // 3 minggu lalu: Ahmad Fauzi dengan dr_hendra2
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => 'dr_hendra2',
                'poli_id' => 'POAL4',
                'datetime' => $today->copy()->subWeeks(3)->setTime(14, 0),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'B',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // 1 bulan lalu: Ahmad Fauzi dengan dr_budi2
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => 'dr_budi2',
                'poli_id' => 'POAL2',
                'datetime' => $today->copy()->subMonth()->setTime(10, 30),
                'status_antri' => 2,
                'antrian' => 3,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // 2 bulan lalu: Ahmad Fauzi dengan dr_alip2
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => self::DOKTER_ID,
                'poli_id' => 'POAL',
                'datetime' => $today->copy()->subMonths(2)->setTime(8, 45),
                'status_antri' => 2,
                'antrian' => 2,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // 3 bulan lalu: Ahmad Fauzi dengan dr_citra2
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => 'dr_citra2',
                'poli_id' => 'POAL3',
                'datetime' => $today->copy()->subMonths(3)->setTime(13, 15),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // 6 bulan lalu: Ahmad Fauzi dengan dr_hendra2
            [
                'pasien_id' => 'ALIP00000001',
                'dr_id' => 'dr_hendra2',
                'poli_id' => 'POAL4',
                'datetime' => $today->copy()->subMonths(6)->setTime(15, 30),
                'status_antri' => 2,
                'antrian' => 2,
                'group_antrian' => 'B',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
        ];

        foreach ($visits as $visit) {
            $this->seedVisit($visit);
        }
    }

    /**
     * @param  array<string, mixed>  $visit
     */
    private function seedVisit(array $visit): void
    {
        $patient = self::PATIENTS[$visit['pasien_id']];
        $poliName = self::POLIS[$visit['poli_id']]['name'];
        $datetime = $visit['datetime'];
        $drId = (string) ($visit['dr_id'] ?? self::DOKTER_ID);
        $medisId = $this->makeMedisId($visit['pasien_id'], $datetime);
        $isFull = $visit['full'];

        $this->upsert(
            'rs.RS_PASIEN_MEDIS',
            ['medis_id' => $medisId],
            [
                'pasien_id' => $visit['pasien_id'],
                'dr_id' => $drId,
                'poli_id' => $visit['poli_id'],
                'radio_id' => null,
                'lab_id' => null,
                'diagnosa' => $isFull ? $patient['diagnosa']['nama'] : null,
                'status_bayar' => $visit['status_bayar'],
                'note' => null,
                'datetime_medis' => $datetime->format('Y-m-d H:i:s'),
                'medis_type' => '1',
                'medis_trx_type' => '1',
                'paket_id' => null,
                'storage_id' => null,
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'rujukan_id' => 'RJ00',
                'nama_rujukan' => null,
                'rujukan_data_id' => 'NR001',
                'antrian' => $visit['antrian'],
                'trranap' => 0,
                'norujukan' => '',
                'tglrujukan' => $datetime->format('Y-m-d 00:00:00'),
                'opname_id' => null,
                'tensi' => $isFull ? '120/80' : null,
                'nadi' => $isFull ? '80' : null,
                'suhu' => $isFull ? '36.8' : null,
                'respirasi' => $isFull ? '20' : null,
                'bb' => $isFull ? (string) $patient['berat'] : null,
                'tb' => $isFull ? (string) $patient['tinggi'] : null,
                'ketsep' => null,
                'nyeri' => $isFull ? '0' : null,
                'subjektif' => $isFull
                    ? 'Keluhan Utama: '.$patient['keluhan']
                    : null,
                'status_antri' => $visit['status_antri'],
                'status_berkas' => null,
                'lk' => $isFull ? '40' : null,
                'catatan' => null,
                'potensi_prb' => '0',
                'srb' => '0',
                'status_srb' => '0',
                'asuransi_id' => 'UMUM',
                'tgl_cetak_checklist' => $datetime->format('Y-m-d H:i:s'),
                'tgl_diperiksa_dokter' => $isFull
                    ? $datetime->copy()->addMinutes(15)->format('Y-m-d H:i:s')
                    : null,
                'prmrj' => null,
                'group_antrian' => $visit['group_antrian'],
                'status_panggil_antri' => null,
                'skip' => 0,
                'konfirmasi_kedatangan' => $visit['konfirmasi'],
                'tgl_konfirmasi_kedatangan' => $visit['konfirmasi']
                    ? $datetime->format('Y-m-d H:i:s')
                    : null,
                'status_kronis_akut' => $isFull ? 0 : null,
                'status_dns' => $isFull ? 0 : null,
                'status_covid' => null,
                'survei_rapid' => null,
                'fix_prb' => null,
                'status_kronis_akut_farmasi' => null,
                'waktu_cek_in' => $visit['konfirmasi']
                    ? $datetime->format('H:i')
                    : null,
                'prb' => null,
                'prioritas' => null,
                'pasien_baru' => 0,
                'status_jpk' => 0,
                'status_kasus' => $isFull ? 0 : null,
                'antrol' => null,
                'status_assesmen' => $isFull ? '1' : null,
                'konsul_id' => null,
                'biometrik' => null,
                'encounter' => null,
            ],
        );

        $this->seedTriase($medisId, $patient, $datetime, $isFull);
        $this->seedTarifKlaim($medisId, $patient, $datetime);

        if (! $isFull) {
            return;
        }

        $this->seedPeriksa($medisId, $patient, $datetime, $drId);
        $this->seedAsesmen($medisId, $patient, $datetime);
        $this->seedDiagnosaKeperawatan($medisId, $patient, $datetime);
        $this->seedDiagnosa($medisId, $patient, $datetime, $drId);
        $this->seedProsedur($medisId, $patient, $drId);
        $this->seedTindakan($medisId, $datetime, $drId);
        $this->seedResep(
            $medisId,
            $visit['pasien_id'],
            $patient,
            $datetime,
            $poliName,
            $drId,
        );
        $this->seedPenunjang($medisId, $datetime, $drId);
        $this->seedPenunjangLain($medisId, $visit['pasien_id'], $patient, $datetime, $drId);
        $this->seedCatatan($visit['pasien_id'], $patient, $medisId, $datetime, $drId);
    }

    private function seedTriase(
        string $medisId,
        array $patient,
        Carbon $datetime,
        bool $isFull,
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
                'mekanisme_trauma' => null,
                'icd_10' => $patient['diagnosa']['kode'].
                    ' - '.
                    $patient['diagnosa']['nama'],
                'keluhan_utama' => $patient['keluhan'],
                'level_triase' => 'PACS 3',
                'kesadaran' => 'Sadar Penuh',
                'tekanan_darah' => $isFull ? '120/80' : '130/85',
                'pernapasan' => $isFull ? '20' : '18',
                'saturasi' => '98',
                'nadi' => $isFull ? '80' : '84',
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
                'usia_bulan' => null,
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
     * Susun isi kolom PEMERIKSAAN gaya catatan SOAP lengkap untuk uji UI.
     *
     * @param  array<string, mixed>  $patient
     */
    public static function buatTeksPemeriksaan(array $patient, string $planing): string
    {
        $keluhan = (string) $patient['keluhan'];
        $diagnosa = (string) $patient['diagnosa']['nama'];
        $masalah = $patient['masalah_medis'] ?? null;

        return implode("\r\n", [
            '- Subyektif: Keluhan Utama: '.$keluhan,
            'Riwayat Penyakit Sekarang: '.$keluhan,
            'Riwayat Penyakit Dahulu: '.$patient['riwayat_dahulu'],
            'Riwayat Penyakit Keluarga: '.$patient['riwayat_keluarga'],
            'Informasi Lain: '.$patient['informasi_lain'],
            '',
            '- Obyektif: Kepala: Normocephal',
            'Leher: Tidak ada pembesaran KGB',
            'Thorax: Simetris',
            'Cor: S1 S2 reguler',
            'Pulmo: Vesikuler, tidak ada ronki/wheezing',
            'Abdomen: Supel, BU normal',
            'Ekstremitas: Akral hangat, CRT < 2 detik',
            'Status Lokalis: -',
            'Pemeriksaan Lain: -',
            'Status Mental: Compos mentis, kooperatif',
            '',
            '  * Vital Signs:',
            'TD: 120/80 mmHg',
            'N: 80 x/menit',
            'RR: 20 x/menit',
            'S: 36.8 °C',
            'Nyeri: 0',
            'BB: '.$patient['berat'].' KG',
            'TB: '.$patient['tinggi'].' CM',
            'LK: 40 CM',
            'SPO2: 98 %',
            '',
            '- Assesment:',
            'Diagnosa dokter:',
            '° '.$diagnosa,
            '',
            '- Planing/ Terapi: '.$planing,
            '',
            '- Permasalahan Medis:',
            '° '.($masalah['nama'] ?? $diagnosa),
            '',
            '- Sasaran: '.($masalah['sasaran'] ?? 'Gejala dan keluhan membaik setelah terapi.'),
        ]);
    }

    private function seedPeriksa(
        string $medisId,
        array $patient,
        Carbon $datetime,
        string $drId = self::DOKTER_ID,
    ): void {
        $keluhan = $patient['keluhan'];
        $diagnosa = $patient['diagnosa']['nama'];
        $planing = 'Terapi medikamentosa dan edukasi';

        $this->upsert(
            'rs.RS_PERIKSA',
            ['trx_id' => $medisId],
            [
                'pemeriksaan' => self::buatTeksPemeriksaan($patient, $planing),
                'dt_periksa' => $datetime
                    ->copy()
                    ->addMinutes(15)
                    ->format('Y-m-d H:i:s'),
                'dr_id' => $drId,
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
                ...self::REHAB_PERIKSA,
                'status_assesmen' => '1',
            ],
        );
    }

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

    private function seedDiagnosa(
        string $medisId,
        array $patient,
        Carbon $datetime,
        string $drId = self::DOKTER_ID,
    ): void {
        $payload = [
            'diagnosa_type' => '2',
            'dr_id' => $drId,
            'diagnosa' => $patient['diagnosa']['nama'],
            'note' => 'Diagnosa testing UI',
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

    private function seedProsedur(
        string $medisId,
        array $patient,
        string $drId = self::DOKTER_ID,
    ): void {
        $payload = [
            'icd9' => $patient['prosedur']['kode'],
            'modidate' => now(),
            'modiby' => $drId,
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

    private function seedTindakan(
        string $medisId,
        Carbon $datetime,
        string $drId = self::DOKTER_ID,
    ): void {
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
                'dr_id' => $drId,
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

    private function seedResep(
        string $medisId,
        string $pasienId,
        array $patient,
        Carbon $datetime,
        string $poliName,
        string $drId = self::DOKTER_ID,
    ): void {
        $resep =
            "PARACETAMOL 500 MG TABLET\n".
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
                'dokter_id' => $drId,
                'modiby' => self::USER_ID,
                'modidate' => $datetime
                    ->copy()
                    ->addMinutes(20)
                    ->format('Y-m-d H:i:s'),
                'cetak' => null,
                'proses' => null,
                'selesai' => null,
                'ket' => 'RAJAL - '.$poliName,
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

    /**
     * Sinkronkan rs.RS_PERIKSA untuk semua kunjungan uji (ALIP%) yang sudah
     * diperiksa, termasuk kunjungan lama yang dibuat sebelum isi pemeriksaan
     * lengkap dan kolom rehab di-seed.
     */
    public function backfillPemeriksaan(): void
    {
        $visits = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->where('A.pasien_id', 'LIKE', 'ALIP%')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('rs.RS_PERIKSA AS B')
                    ->whereColumn('B.TRX_ID', 'A.MEDIS_ID');
            })
            ->get([
                'A.MEDIS_ID as medis_id',
                'A.PASIEN_ID as pasien_id',
                'A.DR_ID as dr_id',
                'A.DATETIME_MEDIS as datetime_medis',
            ]);

        foreach ($visits as $visit) {
            $patient = self::PATIENTS[$visit->pasien_id] ?? null;

            if ($patient === null) {
                continue;
            }

            $this->seedPeriksa(
                (string) $visit->medis_id,
                $patient,
                Carbon::parse($visit->datetime_medis),
                (string) $visit->dr_id,
            );
        }
    }

    private function seedPenunjang(
        string $medisId,
        Carbon $datetime,
        string $drId = self::DOKTER_ID,
    ): void {
        $this->upsert(
            'rs.RS_MEDIS_DETAIL',
            [
                'medis_id' => $medisId,
                'detail_code' => 'LB01G11003',
            ],
            [
                'detail_type' => '1',
                'dr_id' => $drId,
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
                'dr_id' => $drId,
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
     * Data penunjang lain (echocardiography) untuk uji UI riwayat kunjungan.
     *
     * rs.RS_PERMINTAAN_PENUNJANG memakai identity pada ID_PERMINTAAN,
     * jadi barisnya di-insert dulu lalu ID hasilnya dipakai di rs.RS_PERIKSA_ECHO.
     *
     * @param  array<string, mixed>  $patient
     */
    public function seedPenunjangLain(
        string $medisId,
        string $pasienId,
        array $patient,
        Carbon $datetime,
        string $drId = self::DOKTER_ID,
    ): void {
        $idPermintaan = DB::table('rs.RS_PERMINTAAN_PENUNJANG')
            ->where('MEDIS_ID', $medisId)
            ->where('ID_PENUNJANG', 'ECHO')
            ->value('ID_PERMINTAAN');

        if ($idPermintaan === null) {
            $idPermintaan = DB::table('rs.RS_PERMINTAAN_PENUNJANG')->insertGetId([
                'MEDIS_ID' => $medisId,
                'PASIEN_ID' => $pasienId,
                'ID_PENUNJANG' => 'ECHO',
                'TGL_PERMINTAAN' => $datetime->format('Y-m-d H:i:s'),
                'DR_PENGIRIM' => $drId,
                'KET' => 'Pemeriksaan echocardiography untuk uji UI',
                'STATUS' => 1,
                'TGL_PROSES' => $datetime->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
                'TGL_PEMERIKSAAN' => $datetime->copy()->addMinutes(45)->format('Y-m-d H:i:s'),
                'MODIBY' => self::USER_ID,
                'MODIDATE' => now(),
            ]);
        }

        $this->upsert(
            'rs.RS_PERIKSA_ECHO',
            ['MEDIS_ID' => $medisId],
            [
                'DR_ID' => $drId,
                'TGL_ECHO' => $datetime->copy()->addMinutes(45)->format('Y-m-d H:i:s'),
                'ID_PERMINTAAN' => $idPermintaan,
                'AORTA_DIAMETER' => '28',
                'ATRIUM_KI_DIMENSI' => '32',
                'ATRIUM_KA_DIMENSI' => '34',
                'VENTRIKEL_KA_DIMENSI' => '26',
                'FUNGSI_LV_EF' => '65',
                'VENTRIKEL_KI_LVIDd' => '42',
                'VENTRIKEL_KI_LVIDs' => '21',
                'WALL_MOTION' => 'Normokinetik',
                'KATUP_JAN_MITRAL' => 'Regurgitasi mild',
                'KATUP_JAN_AORTA' => '3 cuspis, anatomi dan fungsi normal',
                'KATUP_JAN_TRIKUSPID' => 'Anatomi dan fungsi normal',
                'KATUP_JAN_PULMONAL' => 'Anatomi dan fungsi normal',
                'LAIN_LAIN' => 'Efusi perikard (-), trombus (-)',
                'KESIMPULAN' => 'Fungsi sistolik global LV normal EF 65% (Teich)'.
                    "\r\nNormokinetik\r\nMR mild",
                'TB' => (string) $patient['tinggi'],
                'BB' => (string) $patient['berat'],
                'MODIBY' => self::USER_ID,
                'MODIDATE' => now(),
            ],
        );
    }

    /**
     * Lengkapi data echocardiography untuk kunjungan uji (ALIP%) yang sudah
     * diperiksa tetapi belum punya baris di rs.RS_PERIKSA_ECHO, misalnya
     * kunjungan yang dibuat sebelum fitur penunjang lain ditambahkan.
     */
    public function backfillPenunjangLain(): void
    {
        $visits = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->join('rs.RS_PASIEN AS B', 'B.pasien_id', '=', 'A.pasien_id')
            ->where('A.pasien_id', 'LIKE', 'ALIP%')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('rs.RS_PERIKSA AS C')
                    ->whereColumn('C.TRX_ID', 'A.MEDIS_ID');
            })
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('rs.RS_PERIKSA_ECHO AS D')
                    ->whereColumn('D.MEDIS_ID', 'A.MEDIS_ID');
            })
            ->get([
                'A.MEDIS_ID as medis_id',
                'A.PASIEN_ID as pasien_id',
                'A.DR_ID as dr_id',
                'A.DATETIME_MEDIS as datetime_medis',
                'B.tinggi as tinggi',
                'B.berat as berat',
            ]);

        foreach ($visits as $visit) {
            $this->seedPenunjangLain(
                (string) $visit->medis_id,
                (string) $visit->pasien_id,
                ['tinggi' => $visit->tinggi, 'berat' => $visit->berat],
                Carbon::parse($visit->datetime_medis),
                (string) $visit->dr_id,
            );
        }
    }

    private function seedCatatan(
        string $pasienId,
        array $patient,
        string $medisId,
        Carbon $datetime,
        string $drId = self::DOKTER_ID,
    ): void {
        $this->upsert(
            'rs.RS_CATATAN_MEDIS_PASIEN',
            [
                'pasien_id' => $pasienId,
                'dokter_id' => $drId,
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
                'id_dokter' => $drId,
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
                'dr_id' => $drId,
                'diagnosa_id' => $medisId,
                'seq_no1' => $seqNo,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $patient
     */
    /**
     * Lengkapi baris INA_PASIEN/INA_DATA_KLAIM/INA_GROUPER untuk kunjungan uji
     * (ALIP%) yang belum punya data tarif, misalnya kunjungan yang dibuat
     * sebelum fitur tarif ditambahkan ke seeder.
     */
    public function backfillTarifKlaim(): void
    {
        $visits = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->join('rs.RS_PASIEN AS B', 'B.pasien_id', '=', 'A.pasien_id')
            ->where('A.pasien_id', 'LIKE', 'ALIP%')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('rs.INA_PASIEN AS C')
                    ->whereColumn('C.TRXID', 'A.MEDIS_ID');
            })
            ->get([
                'A.MEDIS_ID as medis_id',
                'A.DATETIME_MEDIS as datetime_medis',
                'B.no_rm as no_rm',
                'B.name as name',
                'B.tgl_lahir as tgl_lahir',
                'B.gender as gender',
            ]);

        foreach ($visits as $visit) {
            $this->seedTarifKlaim(
                (string) $visit->medis_id,
                [
                    'no_rm' => (string) $visit->no_rm,
                    'name' => (string) $visit->name,
                    'tgl_lahir' => substr((string) $visit->tgl_lahir, 0, 10),
                    'gender' => (string) $visit->gender,
                ],
                Carbon::parse($visit->datetime_medis),
            );
        }
    }

    private function seedTarifKlaim(
        string $medisId,
        array $patient,
        Carbon $datetime,
    ): void {
        $nomorSep = 'SEP-'.$medisId;
        $konsultasi = 50000;
        $keperawatan = 15000;
        $penunjang = 25000;
        $laboratorium = 45000;
        $obat = 35000;
        $bmhp = 10000;
        $totalCbg = 225000;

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
