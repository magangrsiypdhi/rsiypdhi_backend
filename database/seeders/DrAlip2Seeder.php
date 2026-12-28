<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DrAlip2Seeder extends Seeder
{
    private const USER_ID = 'dr_alip2';

    private const DOKTER_ID = 'dr_alip2';

    private const POLI_ID = 'POAL';

    /**
     * Poliklinik yang dapat dilayani dokter testing.
     *
     * @var array<string, array{name: string, time_start: string, time_end: string}>
     */
    private const POLIS = [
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
     * Deterministic patients used for UI testing.
     *
     * @var array<string, array{
     *     no_rm: string,
     *     name: string,
     *     gender: string,
     *     tgl_lahir: string,
     *     tempat_lahir: string,
     *     address: string,
     *     telephone: string,
     *     gol_darah: string,
     *     berat: float,
     *     tinggi: float,
     *     status_kawin: string,
     *     alergi: string|null,
     *     diagnosa: array{kode: string, nama: string},
     *     prosedur: array{kode: string, nama: string},
     *     keluhan: string,
     *     riwayat_dahulu: string,
     *     riwayat_keluarga: string,
     *     informasi_lain: string,
     *     diagnosa_keperawatan: list<array{kode: string, nama: string}>,
     *     obat_dipakai: string|null,
     * }>
     */
    private const PATIENTS = [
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
                ['kode' => 'D.0001', 'nama' => 'Bersihan Jalan Napas Tidak Efektif'],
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
                ['kode' => 'D.0038', 'nama' => 'Risiko Ketidakstabilan Kadar Glukosa Darah'],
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
                ['kode' => 'D.0001', 'nama' => 'Bersihan Jalan Napas Tidak Efektif'],
            ],
            'obat_dipakai' => null,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedPoliklinik();
            $this->seedDokter();
            $this->seedUser();
            $this->seedJadwal();
            $this->seedPasien();
            $this->seedKunjungan();
        });
    }

    private function seedPoliklinik(): void
    {
        foreach (self::POLIS as $poliId => $poli) {
            $this->upsert('rs.RS_POLIKLINIK', ['poli_id' => $poliId], [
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
            ]);
        }
    }

    private function seedDokter(): void
    {
        $this->upsert('rs.RS_DOKTER', ['dr_id' => self::DOKTER_ID], [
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
        ]);
    }

    private function seedUser(): void
    {
        $this->upsert('rs.RS_USER', ['user_id' => self::USER_ID], [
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
        ]);
    }

    private function seedJadwal(): void
    {
        foreach (range(0, 6) as $hari) {
            foreach (self::POLIS as $poli) {
                $this->upsert('rs.RS_DOKTER_JADWAL', [
                    'dr_id' => self::DOKTER_ID,
                    'hari' => (string) $hari,
                    'tempat' => $poli['name'],
                ], [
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
                ]);
            }
        }
    }

    private function seedPasien(): void
    {
        foreach (self::PATIENTS as $pasienId => $patient) {
            $tglLahir = Carbon::parse($patient['tgl_lahir']);

            $this->upsert('rs.RS_PASIEN', ['pasien_id' => $pasienId], [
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
                'email' => str_replace(' ', '', strtolower($patient['name'])).'@example.test',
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
            ]);
        }
    }

    private function seedKunjungan(): void
    {
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();
        $lastWeek = $today->copy()->subWeek();

        $visits = [
            // Hari ini: belum diperiksa.
            [
                'pasien_id' => 'ALIP00000001',
                'poli_id' => 'POAL',
                'datetime' => $today->copy()->setTime(8, 0),
                'status_antri' => 1,
                'antrian' => 1,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '0',
                'full' => false,
            ],
            [
                'pasien_id' => 'ALIP00000002',
                'poli_id' => 'POAL2',
                'datetime' => $today->copy()->setTime(8, 15),
                'status_antri' => 1,
                'antrian' => 2,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '0',
                'full' => false,
            ],
            // Hari ini: sudah diperiksa.
            [
                'pasien_id' => 'ALIP00000003',
                'poli_id' => 'POAL4',
                'datetime' => $today->copy()->setTime(8, 45),
                'status_antri' => 1,
                'antrian' => 3,
                'group_antrian' => 'A',
                'konfirmasi' => 1,
                'status_bayar' => '0',
                'full' => false,
            ],
            [
                'pasien_id' => 'ALIP00000004',
                'poli_id' => 'POAL3',
                'datetime' => $today->copy()->setTime(9, 0),
                'status_antri' => 2,
                'antrian' => 1,
                'group_antrian' => 'B',
                'konfirmasi' => 1,
                'status_bayar' => '0',
                'full' => true,
            ],
            [
                'pasien_id' => 'ALIP00000005',
                'poli_id' => 'POAL4',
                'datetime' => $today->copy()->setTime(9, 15),
                'status_antri' => 2,
                'antrian' => 2,
                'group_antrian' => 'B',
                'konfirmasi' => 1,
                'status_bayar' => '1',
                'full' => true,
            ],
            // Hari ini: belum check-in, muncul di tab semua.
            [
                'pasien_id' => 'ALIP00000006',
                'poli_id' => 'POAL',
                'datetime' => $today->copy()->setTime(9, 30),
                'status_antri' => 1,
                'antrian' => 3,
                'group_antrian' => 'B',
                'konfirmasi' => 0,
                'status_bayar' => '0',
                'full' => false,
            ],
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
        ];

        foreach ($visits as $visit) {
            $this->seedVisit($visit);
        }
    }

    /**
     * @param  array{
     *     pasien_id: string,
     *     poli_id: string,
     *     datetime: Carbon,
     *     status_antri: int,
     *     antrian: int,
     *     group_antrian: string,
     *     konfirmasi: int,
     *     status_bayar: string,
     *     full: bool,
     * }  $visit
     */
    private function seedVisit(array $visit): void
    {
        $patient = self::PATIENTS[$visit['pasien_id']];
        $poliName = self::POLIS[$visit['poli_id']]['name'];
        $datetime = $visit['datetime'];
        $medisId = $this->makeMedisId($visit['pasien_id'], $datetime);
        $isFull = $visit['full'];

        $this->upsert('rs.RS_PASIEN_MEDIS', ['medis_id' => $medisId], [
            'pasien_id' => $visit['pasien_id'],
            'dr_id' => self::DOKTER_ID,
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
            'subjektif' => $isFull ? 'Keluhan Utama: '.$patient['keluhan'] : null,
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
        ]);

        $this->seedTriase($medisId, $patient, $datetime, $isFull);

        if (! $isFull) {
            return;
        }

        $this->seedPeriksa($medisId, $patient, $datetime);
        $this->seedAsesmen($medisId, $patient, $datetime);
        $this->seedDiagnosaKeperawatan($medisId, $patient, $datetime);
        $this->seedDiagnosa($medisId, $patient, $datetime);
        $this->seedProsedur($medisId, $patient);
        $this->seedTindakan($medisId, $datetime);
        $this->seedResep($medisId, $visit['pasien_id'], $patient, $datetime, $poliName);
        $this->seedPenunjang($medisId, $datetime);
        $this->seedCatatan($visit['pasien_id'], $patient, $medisId, $datetime);
    }

    private function seedTriase(string $medisId, array $patient, Carbon $datetime, bool $isFull): void
    {
        $this->upsert('rs.RS_TRIASE', ['medis_id' => $medisId], [
            'cara_masuk' => 'Jalan',
            'sudah_terpasang' => '-',
            'alasan_datang' => 'Datang Sendiri',
            'kendaraan' => '-',
            'nama_pengantar' => '-',
            'no_telp_pengantar' => '-',
            'kasus' => 'Non Trauma',
            'mekanisme_trauma' => null,
            'icd_10' => $patient['diagnosa']['kode'].' - '.$patient['diagnosa']['nama'],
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
            'usia_tahun' => (string) Carbon::parse($patient['tgl_lahir'])->age,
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
            'tgllahir' => Carbon::parse($patient['tgl_lahir'])->format('d-M-Y'),
            'kontak_awal' => $datetime->format('d-M-Y, H:i'),
            'status_hamil' => null,
        ]);
    }

    private function seedPeriksa(string $medisId, array $patient, Carbon $datetime): void
    {
        $keluhan = $patient['keluhan'];
        $diagnosa = $patient['diagnosa']['nama'];
        $riwayatDahulu = $patient['riwayat_dahulu'];
        $riwayatKeluarga = $patient['riwayat_keluarga'];
        $informasiLain = $patient['informasi_lain'];

        $this->upsert('rs.RS_PERIKSA', ['trx_id' => $medisId], [
            'pemeriksaan' => 'Pemeriksaan umum',
            'dt_periksa' => $datetime->copy()->addMinutes(15)->format('Y-m-d H:i:s'),
            'dr_id' => self::DOKTER_ID,
            'seq' => 1,
            'subyektif' => "Keluhan Utama: {$keluhan}\r\n"
                ."Riwayat Penyakit Sekarang: {$keluhan}\r\n"
                ."Riwayat Penyakit Dahulu: {$riwayatDahulu}\r\n"
                ."Riwayat Penyakit Keluarga: {$riwayatKeluarga}\r\n"
                ."Informasi Lain: {$informasiLain}",
            'obyektif' => "Kepala: Normocephal\r\n"
                ."Leher: Tidak ada pembesaran KGB\r\n"
                ."Thorax: Simetris\r\n"
                ."Cor: S1 S2 reguler\r\n"
                ."Pulmo: Vesikuler, tidak ada ronki/wheezing\r\n"
                ."Abdomen: Supel, BU normal\r\n"
                ."Ekstremitas: Akral hangat, CRT < 2 detik\r\n"
                ."Status Lokalis: -\r\n"
                ."Pemeriksaan Lain: -\r\n"
                .'Status Mental: Compos mentis, kooperatif',
            'assesment' => $diagnosa,
            'planing' => 'Terapi medikamentosa dan edukasi',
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
            'rpd' => 'Riwayat Penyakit Dahulu: '.$riwayatDahulu,
            'rpk' => 'Riwayat Penyakit Keluarga: '.$riwayatKeluarga,
            'informasi_lain' => 'Informasi Lain: '.$informasiLain,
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
            'status_assesmen' => '1',
        ]);
    }

    private function seedAsesmen(string $medisId, array $patient, Carbon $datetime): void
    {
        $obatDipakai = trim((string) ($patient['obat_dipakai'] ?? ''));
        $hasObatDipakai = $obatDipakai !== '';
        $tindakanResikoJatuh = 'Edukasi pencegahan risiko jatuh, pastikan lingkungan aman, orientasikan pasien terhadap lingkungan';

        $this->upsert('rs.RS_ASS_RAWAT_JALAN', ['trx_id' => $medisId], [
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
            'diagnosa_keperawatan' => 'Tidak ada masalah keperawatan',
            'status_pernikahan' => $patient['status_kawin'] === '1' ? 'menikah' : 'belum menikah',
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
            'tindakan_resiko_jatuh' => $tindakanResikoJatuh,
            'tambahan_spiritual' => '',
        ]);

        $this->upsert('rs.RS_ASS_GIZI', ['trx_id' => $medisId], [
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
        ]);

        $this->upsert('rs.RS_ASS_JATUH', ['trx_id' => $medisId], [
            'rjd1' => '0',
            'rjd2' => '0',
            'rja1' => '0',
            'rja2' => '0',
            'hasil' => 'Tidak Berisiko',
        ]);

        $this->upsert('rs.RS_REKONSILIASI_OBAT_RAJAL', [
            'trx_id' => $medisId,
            'nama_obat' => 'Paracetamol 500 mg',
        ], [
            'dosis' => '3x1 tablet',
            'penggunaan_terakhir' => 'Sesuai keluhan',
            'modidate' => now(),
            'modiby' => self::USER_ID,
        ]);

        if ($hasObatDipakai) {
            $this->upsert('rs.RS_REKONSILIASI_OBAT_RAJAL', [
                'trx_id' => $medisId,
                'nama_obat' => $obatDipakai,
            ], [
                'dosis' => 'Sesuai resep dokter',
                'penggunaan_terakhir' => 'Rutin',
                'modidate' => now(),
                'modiby' => self::USER_ID,
            ]);
        }
    }

    private function seedDiagnosaKeperawatan(string $medisId, array $patient, Carbon $datetime): void
    {
        foreach ($patient['diagnosa_keperawatan'] as $index => $diagnosa) {
            $this->upsert('rs.RS_DATA_DIAGNOSA_KEPERAWATAN', [
                'diagnosa_id' => $medisId,
                'seq_no' => $index + 1,
            ], [
                'perawat_id' => self::USER_ID,
                'diagnosa' => $diagnosa['nama'],
                'note' => 'Diagnosa keperawatan testing UI',
                'dt_diagnosa' => $datetime->copy()->addMinutes(15)->format('Y-m-d H:i:s'),
                'modiby' => self::USER_ID,
                'modidate' => now(),
                'penyakit_id' => $diagnosa['kode'],
                'nama_perawat' => 'dr. Alip Test, Sp.PD',
                'created_id' => self::USER_ID,
                'active' => 1,
            ]);
        }
    }

    private function seedDiagnosa(string $medisId, array $patient, Carbon $datetime): void
    {
        $payload = [
            'diagnosa_type' => '2',
            'dr_id' => self::DOKTER_ID,
            'diagnosa' => $patient['diagnosa']['nama'],
            'note' => 'Diagnosa testing UI',
            'dt_diagnosa' => $datetime->copy()->addMinutes(15)->format('Y-m-d H:i:s'),
            'modiby' => self::USER_ID,
            'modidate' => now(),
            'penyakit_id' => $patient['diagnosa']['kode'],
            'ps' => 1,
            'approved' => 0,
            'active' => 1,
        ];

        $this->upsert('rs.RS_DIAGNOSA_DOKTER', [
            'diagnosa_id' => $medisId,
            'seq_no' => 1,
        ], $payload);

        $this->upsert('rs.RS_DIAGNOSA', [
            'diagnosa_id' => $medisId,
            'seq_no' => 1,
        ], $payload);
    }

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

        $this->upsert('rs.RS_PROCEDURE_PASIEN_DOKTER', [
            'trx_id' => $medisId,
            'nama' => $patient['prosedur']['nama'],
        ], $payload);

        $this->upsert('rs.RS_PROCEDURE_PASIEN', [
            'trx_id' => $medisId,
            'nama' => $patient['prosedur']['nama'],
        ], $payload);
    }

    private function seedTindakan(string $medisId, Carbon $datetime): void
    {
        $this->upsert('rs.RS_MEDIS_TINDAKAN', [
            'medis_id' => $medisId,
            'seq_no' => 1,
        ], [
            'tindakan_id' => 'E16003',
            'operasi_id' => null,
            'persalinan_id' => null,
            'dr_id' => self::DOKTER_ID,
            'date_time' => $datetime->copy()->addMinutes(20)->format('Y-m-d H:i:s'),
            'note' => 'Tindakan testing UI',
            'harga' => 187500,
            'trx_pasien_mode' => '1',
            'bill_type' => '1',
            'modiby' => self::USER_ID,
            'modidate' => now(),
            'perawat_id' => null,
            'tindakan_mode' => '0',
        ]);
    }

    private function seedResep(string $medisId, string $pasienId, array $patient, Carbon $datetime, string $poliName): void
    {
        $resep = "PARACETAMOL 500 MG TABLET\n"
            ."Jumlah: 10, 3x1 / 1 Tablet\n"
            ."Catatan: diminum setelah makan\n"
            ."___________________________________\n";

        $this->upsert('rs.RS_ANTRI_RESEP', [
            'resep_id' => $medisId,
            'pasien_id' => $pasienId,
        ], [
            'resep' => $resep,
            'dokter_id' => self::DOKTER_ID,
            'modiby' => self::USER_ID,
            'modidate' => $datetime->copy()->addMinutes(20)->format('Y-m-d H:i:s'),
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
        ]);
    }

    private function seedPenunjang(string $medisId, Carbon $datetime): void
    {
        $this->upsert('rs.RS_MEDIS_DETAIL', [
            'medis_id' => $medisId,
            'detail_code' => 'LB01G11003',
        ], [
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
        ]);

        $this->upsert('rs.RS_MEDIS_DETAIL', [
            'medis_id' => $medisId,
            'detail_code' => 'F10001',
        ], [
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
        ]);
    }

    private function seedCatatan(string $pasienId, array $patient, string $medisId, Carbon $datetime): void
    {
        $this->upsert('rs.RS_CATATAN_MEDIS_PASIEN', [
            'pasien_id' => $pasienId,
            'dokter_id' => self::DOKTER_ID,
            'status' => 1,
        ], [
            'catatan' => 'Catatan testing UI untuk '.$patient['name'],
            'modidate' => now(),
            'modiby' => self::USER_ID,
        ]);

        $this->upsert('rs.RS_PASIEN_CATATAN_DOKTER', [
            'id_pasien' => $pasienId,
            'id_dokter' => self::DOKTER_ID,
        ], [
            'catatan' => 'Kontrol ulang 7 hari, diagnosa '.$patient['diagnosa']['nama'],
            'modiby' => self::USER_ID,
            'modidate' => now(),
        ]);

        $this->upsert('rs.RS_MEDICAL_RECORD', [
            'pasien_id' => $pasienId,
            'seq_no' => 1,
        ], [
            'data_medis' => $patient['diagnosa']['nama'],
            'note' => 'Data testing UI '.self::USER_ID,
            'dt_record' => $datetime->format('Y-m-d H:i:s'),
            'modiby' => self::USER_ID,
            'modidate' => now(),
            'dr_id' => self::DOKTER_ID,
            'diagnosa_id' => $medisId,
            'seq_no1' => 1,
        ]);
    }

    private function makeMedisId(string $pasienId, Carbon $datetime): string
    {
        return $pasienId.$datetime->format('YmdHi');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    private function upsert(string $table, array $attributes, array $values): void
    {
        DB::table($table)->updateOrInsert($attributes, $values);
    }
}
