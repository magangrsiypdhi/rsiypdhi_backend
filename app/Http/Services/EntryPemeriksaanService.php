<?php

declare(strict_types=1);

namespace App\Http\Services;

use App\Http\Helpers\EntryPemeriksaanHelper;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EntryPemeriksaanService
{
    public function __construct(
        private readonly EntryPemeriksaanHelper $entryPemeriksaanHelper
    ) {}

    // ANAMNESA
    public function getListRiwayatAnamnesa(string $pasien_id, string $list_riwayat_subyear): array
    {
        $data = DB::table('dbo.RS_PASIEN_MEDIS AS A')
            ->join('dbo.RS_PERIKSA AS B', 'A.MEDIS_ID', '=', 'B.TRX_ID')
            ->select(['B.TRX_ID', 'B.SUBYEKTIF', 'B.KELUHAN_UTAMA', 'B.RPS', 'B.RPD',
                      'B.RPK', 'B.INFORMASI_LAIN', 'B.OBYEKTIF', 'B.PF_KEPALA', 'B.PF_LEHER',
                      'B.PF_THORAX', 'B.PF_COR', 'B.PF_PULMO', 'B.PF_ABDOMEN', 'B.PF_EKSTREMIS',
                      'B.PF_STATUS_LOKALIS', 'B.PF_PEM_LAIN', 'B.PF_STATUS_MENTAL',
            ])

            // _HARDCODED PASIEN_ID ON WHERE
            ->where('A.PASIEN_ID', '011100000649')
            ->where('A.DATETIME_MEDIS', '>=', now()->subYears((int) $list_riwayat_subyear))
            ->orderByDesc('A.DATETIME_MEDIS')
            ->get();

        return [
            'data' => $data->map(
                fn ($periksa) => $this->entryPemeriksaanHelper->formatRiwayatAnamnesa($periksa)
            )->all(),
        ];
    }

    public function getAnamnesa(string $trxId, string $pasienId): array
    {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        if (trim($pasienId) === '') {
            throw new InvalidArgumentException('PASIEN_ID tidak boleh kosong.');
        }

        $periksa = DB::table('dbo.RS_PERIKSA')
            ->select(['TRX_ID', 'SUBYEKTIF', 'KELUHAN_UTAMA', 'RPS', 'RPD', 'RPK',
                      'INFORMASI_LAIN', 'OBYEKTIF', 'PF_KEPALA', 'PF_LEHER', 'PF_THORAX',
                      'PF_COR', 'PF_PULMO', 'PF_ABDOMEN', 'PF_EKSTREMIS', 'PF_STATUS_LOKALIS',
                      'PF_PEM_LAIN', 'PF_STATUS_MENTAL',
            ])
            ->where('TRX_ID', $trxId)
            ->first();

        if ($periksa !== null) {
            $keluhanRaw = (string) ($periksa->keluhan_utama ?? '');
            $rpsRaw = (string) ($periksa->rps ?? '');
            $rpdRaw = (string) ($periksa->rpd ?? '');
            $rpkRaw = (string) ($periksa->rpk ?? '');
            $infoRaw = (string) ($periksa->informasi_lain ?? '');
            $kepalaRaw = (string) ($periksa->pf_kepala ?? '');
            $leherRaw = (string) ($periksa->pf_leher ?? '');
            $thoraxRaw = (string) ($periksa->pf_thorax ?? '');
            $corRaw = (string) ($periksa->pf_cor ?? '');
            $pulmoRaw = (string) ($periksa->pf_pulmo ?? '');
            $abdomenRaw = (string) ($periksa->pf_abdomen ?? '');
            $ekstremitasRaw = (string) ($periksa->pf_ekstremis ?? '');
            $statusLokalisRaw = (string) ($periksa->pf_status_lokalis ?? '');
            $pemeriksaanLainRaw = (string) ($periksa->pf_pem_lain ?? '');
            $statusMentalRaw = (string) ($periksa->pf_status_mental ?? '');

            return [
                'source' => 'periksa',
                'trx_id' => $periksa->trx_id ?? $periksa->TRX_ID ?? $trxId,
                'keluhan_utama' => trim(explode(': ', $keluhanRaw, 2)[1] ?? $keluhanRaw),
                'rps' => trim(explode(': ', $rpsRaw, 2)[1] ?? $rpsRaw),
                'rpd' => trim(explode(': ', $rpdRaw, 2)[1] ?? $rpdRaw),
                'rpk' => trim(explode(': ', $rpkRaw, 2)[1] ?? $rpkRaw),
                'informasi_lain' => trim(explode(': ', $infoRaw, 2)[1] ?? $infoRaw),
                'kepala' => trim(explode(': ', $kepalaRaw, 2)[1] ?? $kepalaRaw),
                'leher' => trim(explode(': ', $leherRaw, 2)[1] ?? $leherRaw),
                'thorax' => trim(explode(': ', $thoraxRaw, 2)[1] ?? $thoraxRaw),
                'cor' => trim(explode(': ', $corRaw, 2)[1] ?? $corRaw),
                'pulmo' => trim(explode(': ', $pulmoRaw, 2)[1] ?? $pulmoRaw),
                'abdomen' => trim(explode(': ', $abdomenRaw, 2)[1] ?? $abdomenRaw),
                'ekstremitas' => trim(explode(': ', $ekstremitasRaw, 2)[1] ?? $ekstremitasRaw),
                'status_lokalis' => trim(explode(': ', $statusLokalisRaw, 2)[1] ?? $statusLokalisRaw),
                'pemeriksaan_lain' => trim(explode(': ', $pemeriksaanLainRaw, 2)[1] ?? $pemeriksaanLainRaw),
                'status_mental' => trim(explode(': ', $statusMentalRaw, 2)[1] ?? $statusMentalRaw),
            ];
        }

        $triase = DB::table('dbo.RS_TRIASE')
            ->select('KELUHAN_UTAMA')
            ->where('MEDIS_ID', $trxId)
            ->first();

        $riwayat = DB::table('dbo.RS_PASIEN_MEDIS as A')
            ->leftJoin('dbo.RS_PERIKSA as E', 'A.MEDIS_ID', '=', 'E.TRX_ID')
            ->select(['A.MEDIS_ID as trx_id', 'E.RPD', 'E.RPK','A.DATETIME_MEDIS as datetime_medis'])
            ->where('A.PASIEN_ID', $pasienId)
            ->where('A.STATUS_BAYAR', 1)
            ->whereRaw('YEAR(A.DATETIME_MEDIS) > (YEAR(GETDATE()) - 5)')
            ->orderByDesc('A.DATETIME_MEDIS')
            ->first();

        $keluhanTriase = (string) ($triase->keluhan_utama ?? $triase->KELUHAN_UTAMA ?? '');
        $rpdRaw = (string) ($riwayat->rpd ?? $riwayat->RPD ?? '');
        $rpkRaw = (string) ($riwayat->rpk ?? $riwayat->RPK ?? '');

        return [
            'source' => 'prefill',
            'trx_id' => $trxId,
            'keluhan_utama' => trim($keluhanTriase),
            'rps' => '',
            'rpd' => trim(explode(': ', $rpdRaw, 2)[1] ?? $rpdRaw),
            'rpk' => trim(explode(': ', $rpkRaw, 2)[1] ?? $rpkRaw),
            'informasi_lain' => '',
            'kepala' => '',
            'leher' => '',
            'thorax' => '',
            'cor' => '',
            'pulmo' => '',
            'abdomen' => '',
            'ekstremitas' => '',
            'status_lokalis' => '',
            'pemeriksaan_lain' => '',
            'status_mental' => '',
        ];
    }

    public function saveAnamnesa(string $trxId, string $drId, array $payload): array
    {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $fields = [
            'keluhan_utama' => ['Keluhan Utama', '-'],
            'rps' => ['Riwayat Penyakit Sekarang', ''],
            'rpd' => ['Riwayat Penyakit Dahulu', 'Disangkal'],
            'rpk' => ['Riwayat Penyakit Keluarga', 'Disangkal'],
            'informasi_lain' => ['Informasi Lain', 'Disangkal'],
            'kepala' => ['Kepala', 'CA(-/-) SI(-/-)'],
            'leher' => ['Leher', 'Lnn ttb. JVP tidak meningkat'],
            'thorax' => ['Thorax', 'Simetris (+), Jejas (-)'],
            'cor' => ['Cor', 's1s2 Reg, Bising (-)'],
            'pulmo' => ['Pulmo', 'SDV (+/+) Rh(-/-) Whz(-/-)'],
            'abdomen' => [
                'Abdomen',
                'supel (+) BU (+) N, NT (-), Hepar dan splin tidak teraba, Jejas (-), Ascites (-)'
            ],
            'ekstremitas' => [
                'Ekstremitas',
                'akral hangat (+) nadi kuat (+) CRT<2'
            ],
            'status_lokalis' => ['Status Lokalis', '-'],
            'pemeriksaan_lain' => ['Pemeriksaan Lain', '-'],
            'status_mental' => ['Status Mental', '-'],
        ];

        $anamnesa = [];

        foreach ($fields as $key => [$label, $default]) {
            $anamnesa[$key] = $this->entryPemeriksaanHelper->formatAnamnesaField($payload, $key, $label, $default);
        }

        $subyektif = implode('', array_intersect_key(
            $anamnesa,
            array_flip(['keluhan_utama', 'rps', 'rpd', 'rpk', 'informasi_lain',])
        ));

        $obyektif = implode('', array_intersect_key(
            $anamnesa,
            array_flip(['kepala', 'leher', 'thorax', 'cor', 'pulmo', 'abdomen', 'ekstremitas',
                        'status_lokalis', 'pemeriksaan_lain', 'status_mental',
            ])
        ));

        $data = [
            'KELUHAN_UTAMA' => $anamnesa['keluhan_utama'],
            'RPS' => $anamnesa['rps'],
            'RPD' => $anamnesa['rpd'],
            'RPK' => $anamnesa['rpk'],
            'INFORMASI_LAIN' => $anamnesa['informasi_lain'],
            'SUBYEKTIF' => $subyektif,
            'PF_KEPALA' => $anamnesa['kepala'],
            'PF_LEHER' => $anamnesa['leher'],
            'PF_THORAX' => $anamnesa['thorax'],
            'PF_COR' => $anamnesa['cor'],
            'PF_PULMO' => $anamnesa['pulmo'],
            'PF_ABDOMEN' => $anamnesa['abdomen'],
            'PF_EKSTREMIS' => $anamnesa['ekstremitas'],
            'PF_STATUS_LOKALIS' => $anamnesa['status_lokalis'],
            'PF_PEM_LAIN' => $anamnesa['pemeriksaan_lain'],
            'PF_STATUS_MENTAL' => $anamnesa['status_mental'],
            'OBYEKTIF' => $obyektif,
            'DT_PERIKSA' => now()->format('Y-m-d H:i:s'),
            'DR_ID' => $drId,
        ];

        $exists = DB::table('dbo.RS_PERIKSA')
            ->where('TRX_ID', $trxId)
            ->exists();

        if ($exists) {
            DB::table('dbo.RS_PERIKSA')->where('TRX_ID', $trxId)->update($data);
            $action = 'updated';
        } else {
            DB::table('dbo.RS_PERIKSA')->insert(['TRX_ID' => $trxId, 'SEQ' => 1, ...$data]);
            $action = 'inserted';
        }

        $response = [];

        foreach ($anamnesa as $key => $value) {
            $response[$key] = trim(explode(': ', $value, 2)[1] ?? $value);
        }

        return ['action' => $action, 'trx_id' => $trxId, ...$response];
    }

    public function deleteListRiwayatAnamnesa(string $trxId): array
    {
        $trxId = trim($trxId);

        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $affected = DB::table('dbo.RS_PERIKSA')
            ->where('TRX_ID', $trxId)
            ->update([
                'SUBYEKTIF' => null,
                'KELUHAN_UTAMA' => null,
                'RPS' => null,
                'RPD' => null,
                'RPK' => null,
                'INFORMASI_LAIN' => null,
                'OBYEKTIF' => null,
                'PF_KEPALA' => null,
                'PF_LEHER' => null,
                'PF_THORAX' => null,
                'PF_COR' => null,
                'PF_PULMO' => null,
                'PF_ABDOMEN' => null,
                'PF_EKSTREMIS' => null,
                'PF_STATUS_LOKALIS' => null,
                'PF_PEM_LAIN' => null,
                'PF_STATUS_MENTAL' => null,
            ]);

        return [
            'trx_id' => $trxId,
            'affected_rows' => $affected,
            'deleted' => $affected > 0,
        ];
    }

    // VITAL SIGN
    public function getListRiwayatVitalSign(string $pasien_id, string $list_riwayat_subyear): array
    {
        $data = DB::table('dbo.RS_PASIEN_MEDIS AS A')
            ->join('dbo.RS_PERIKSA AS B', 'A.MEDIS_ID', '=', 'B.TRX_ID')
            ->leftJoin('dbo.RS_ASS_RAWAT_JALAN AS C', 'B.TRX_ID', '=', 'C.TRX_ID')
            ->select([
                'A.MEDIS_ID AS trx_id',
                'B.TENSI AS tensi',
                'B.SUHU AS suhu',
                'B.NADI AS nadi',
                'B.RESP AS resp',
                'B.KEADAAN_UMUM AS ku',
                'B.BB AS bb',
                'B.TB AS tb',
                'B.NYERI AS nyeri_periksa',
                'B.LK AS lk',
                'B.KESADARAN AS kesadaran',
                'B.SPO2 AS saturasi',
                'C.NILAI_NYERI AS nilai_nyeri',
            ])

            // _HARDCODED PASIEN_ID ON WHERE
            ->where('A.PASIEN_ID', '011100000649')
            ->where('A.DATETIME_MEDIS', '>=', now()->subYears((int) $list_riwayat_subyear))
            ->orderByDesc('A.DATETIME_MEDIS')
            ->get();

        return [
            'data' => $data->map(
                fn ($vitalSign) => $this->entryPemeriksaanHelper->formatRiwayatVitalSign($vitalSign)
            )->all(),
        ];
    }

    public function getVitalSign(string $trxId): array
    {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        // Poin 1: Ambil dari RS_PERIKSA LEFT JOIN RS_ASS_RAWAT_JALAN
        $periksa = DB::table('dbo.RS_PERIKSA as A')
            ->leftJoin('dbo.RS_ASS_RAWAT_JALAN as B', 'A.TRX_ID', '=', 'B.TRX_ID')
            ->select(['A.TRX_ID', 'A.TENSI', 'A.SUHU', 'A.NADI', 'A.RESP', 'A.BB', 'A.TB',
                      'A.LK', 'A.SPO2', 'A.NYERI', 'A.KEADAAN_UMUM', 'A.KESADARAN', 'B.NILAI_NYERI',
            ])
            ->where('A.TRX_ID', $trxId)
            ->first();

        if ($periksa !== null) {
            $tensi = trim((string) ($periksa->tensi ?? ''));
            $suhu = trim((string) ($periksa->suhu ?? ''));
            $nadi = trim((string) ($periksa->nadi ?? ''));
            $resp = trim((string) ($periksa->resp ?? ''));
            $ku = trim((string) ($periksa->keadaan_umum ?? ''));
            $bb = trim((string) ($periksa->bb ?? ''));
            $tb = trim((string) ($periksa->tb ?? ''));
            $lk = trim((string) ($periksa->lk ?? ''));
            $kesadaran = trim((string) ($periksa->kesadaran ?? ''));
            $saturasi = trim((string) ($periksa->spo2 ?? ''));

            // Prioritas: RS_PERIKSA.NYERI dulu, baru fallback ke RS_ASS_RAWAT_JALAN.NILAI_NYERI
            $nyeriPeriksa = trim((string) ($periksa->nyeri ?? $periksa->NYERI ?? ''));
            $nilaiNyeri = trim((string) ($periksa->nilai_nyeri ?? $periksa->NILAI_NYERI ?? ''));
            $nyeriVal = $nyeriPeriksa !== '' ? $nyeriPeriksa : $nilaiNyeri;

            $hasAnyVital = $tensi !== ''
                || $suhu !== ''
                || $nadi !== ''
                || $resp !== ''
                || $ku !== ''
                || $bb !== ''
                || $tb !== ''
                || $nyeriVal !== ''
                || $lk !== ''
                || $kesadaran !== ''
                || $saturasi !== '';

            if ($hasAnyVital) {
                return [
                    'source' => 'periksa',
                    'trx_id' => (string) ($periksa->trx_id ?? $periksa->TRX_ID ?? $trxId),
                    'tensi' => $tensi,
                    'suhu' => $suhu,
                    'nadi' => $nadi,
                    'resp' => $resp,
                    'ku' => $ku,
                    'bb' => $bb,
                    'tb' => $tb,
                    'nyeri' => $nyeriVal,
                    'lk' => $lk,
                    'kesadaran' => $kesadaran,
                    'saturasi' => $saturasi,
                ];
            }
        }

        // Poin 2: Prefill dari RS_TRIASE jika RS_PERIKSA belum ada atau vital sign masih kosong
        $triase = DB::table('dbo.RS_TRIASE as A')
            ->select([
                'A.MEDIS_ID',
                'A.TEKANAN_DARAH',
                'A.Temperatur',
                'A.nadi',
                'A.PERNAPASAN',
                'A.bb',
                'A.tB',
                'A.nyeri',
                'A.SATURASI',
            ])
            ->where('A.MEDIS_ID', $trxId)
            ->first();

        if ($triase !== null) {
            return [
                'source' => 'triase',
                'trx_id' => $trxId,
                'tensi' => trim((string) ($triase->tekanan_darah ?? $triase->TEKANAN_DARAH ?? '')),
                'suhu' => trim((string) ($triase->temperatur ?? $triase->Temperatur ?? $triase->TEMPERATUR ?? '')),
                'nadi' => trim((string) ($triase->nadi ?? $triase->NADI ?? '')),
                'resp' => trim((string) ($triase->pernapasan ?? $triase->PERNAPASAN ?? '')),
                'ku' => '',
                'bb' => trim((string) ($triase->bb ?? $triase->BB ?? '')),
                'tb' => trim((string) ($triase->tb ?? $triase->tB ?? $triase->TB ?? '')),
                'nyeri' => trim((string) ($triase->nyeri ?? $triase->NYERI ?? '')),
                'lk' => '',
                'kesadaran' => '',
                'saturasi' => trim((string) ($triase->saturasi ?? $triase->SATURASI ?? '')),
            ];
        }

        return [
            'source' => 'empty',
            'trx_id' => $trxId,
            'tensi' => '',
            'suhu' => '',
            'nadi' => '',
            'resp' => '',
            'ku' => '',
            'bb' => '',
            'tb' => '',
            'nyeri' => '',
            'lk' => '',
            'kesadaran' => '',
            'saturasi' => '',
        ];
    }

    public function saveVitalSign(string $trxId, string $drId, array $payload): array
    {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $tensi = trim((string) ($payload['tensi'] ?? ''));
        $suhu = trim((string) ($payload['suhu'] ?? ''));
        $nadi = trim((string) ($payload['nadi'] ?? ''));
        $resp = trim((string) ($payload['resp'] ?? ''));
        $ku = trim((string) ($payload['ku'] ?? ''));
        $bb = trim((string) ($payload['bb'] ?? ''));
        $tb = trim((string) ($payload['tb'] ?? ''));
        $nyeri = trim((string) ($payload['nyeri'] ?? ''));
        $lk = trim((string) ($payload['lk'] ?? ''));
        $kesadaran = trim((string) ($payload['kesadaran'] ?? ''));
        $saturasi = trim((string) ($payload['saturasi'] ?? ''));

        // 1. Update ke RS_PASIEN_MEDIS (seperti updateVS di VB)
        DB::table('dbo.RS_PASIEN_MEDIS')
            ->where('MEDIS_ID', $trxId)
            ->update([
                'TENSI' => $tensi,
                'NADI' => $nadi,
                'SUHU' => $suhu,
                'RESPIRASI' => $resp,
                'BB' => $bb,
                'TB' => $tb,
                'NYERI' => $nyeri,
                'LK' => $lk,
            ]);

        // 2. Insert/Update ke RS_PERIKSA (seperti isiPeriksa di VB)
        $periksaData = [
            'TENSI' => $tensi,
            'SUHU' => $suhu,
            'NADI' => $nadi,
            'RESP' => $resp,
            'KEADAAN_UMUM' => $ku,
            'BB' => $bb,
            'TB' => $tb,
            'NYERI' => $nyeri,
            'LK' => $lk,
            'KESADARAN' => $kesadaran,
            'SPO2' => $saturasi,
            'DT_PERIKSA' => now()->format('Y-m-d H:i:s'),
            'DR_ID' => $drId,
        ];

        $exists = DB::table('dbo.RS_PERIKSA')->where('TRX_ID', $trxId)->exists();

        if ($exists) {
            DB::table('dbo.RS_PERIKSA')->where('TRX_ID', $trxId)->update($periksaData);
            $action = 'updated';
        } else {
            DB::table('dbo.RS_PERIKSA')->insert(['TRX_ID' => $trxId,'SEQ' => 1, ...$periksaData]);
            $action = 'inserted';
        }

        return [
            'action' => $action,
            'trx_id' => $trxId,
            'tensi' => $tensi,
            'suhu' => $suhu,
            'nadi' => $nadi,
            'resp' => $resp,
            'ku' => $ku,
            'bb' => $bb,
            'tb' => $tb,
            'nyeri' => $nyeri,
            'lk' => $lk,
            'kesadaran' => $kesadaran,
            'saturasi' => $saturasi,
        ];
    }

    public function deleteListRiwayatVitalSign(string $trxId): array
    {
        $trxId = trim($trxId);

        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $affected = DB::table('dbo.RS_PERIKSA')
            ->where('TRX_ID', $trxId)
            ->update([
                'TENSI' => null,
                'SUHU' => null,
                'NADI' => null,
                'RESP' => null,
                'KEADAAN_UMUM' => null,
                'BB' => null,
                'TB' => null,
                'NYERI' => null,
                'LK' => null,
                'KESADARAN' => null,
                'SPO2' => null,
            ]);

        return [
            'trx_id' => $trxId,
            'affected_rows' => $affected,
            'deleted' => $affected > 0,
        ];
    }

    // PERMASALAHAN MEDIS
    public function searchMasalahMedis(string $keyword): array
    {
        // _HARDCODED BECAUSE THE TABLE: RS_PERMASALAHAN_MEDIS IS NOT EXIST YET
        $keyword = mb_strtolower(trim($keyword));
        $master = [
            [
                'id' => 1,
                'nama_masalah' => 'Nyeri akut',
                'sasaran_terapi' => 'Skala nyeri menurun dan keluhan membaik.',
            ],
            [
                'id' => 2,
                'nama_masalah' => 'Hipertensi tidak terkontrol',
                'sasaran_terapi' => 'Tekanan darah turun dan gejala pusing berkurang.',
            ],
            [
                'id' => 3,
                'nama_masalah' => 'Diabetes melitus tipe 2',
                'sasaran_terapi' => 'Kadar gula darah terkontrol sesuai target.',
            ],
            [
                'id' => 4,
                'nama_masalah' => 'Gangguan tidur',
                'sasaran_terapi' => 'Pola tidur membaik dan kelelahan berkurang.',
            ],
            [
                'id' => 5,
                'nama_masalah' => 'Infeksi saluran napas atas',
                'sasaran_terapi' => 'Demam turun, batuk/pilek berkurang.',
            ],
            [
                'id' => 6,
                'nama_masalah' => 'Gangguan mobilitas fisik',
                'sasaran_terapi' => 'Kemampuan gerak dan fungsi aktivitas meningkat.',
            ],
        ];

        if ($keyword !== '') {
            $master = array_values(array_filter(
                $master,
                static fn (array $item): bool => str_contains(mb_strtolower($item['nama_masalah']), $keyword)
                    || str_contains(mb_strtolower($item['sasaran_terapi']), $keyword)
            ));
        }

        return [
            'data' => array_slice($master, 0, 25),
        ];

        // $keyword = trim($keyword);
        // $query = DB::table('dbo.RS_PERMASALAHAN_MEDIS')
        //     ->select(['ID', 'NAMA_MASALAH', 'SASARAN_TERAPI']);

        // if ($keyword !== '') {
        //     $query->where(function ($q) use ($keyword) {
        //         $q->where('NAMA_MASALAH', 'like', '%' . $keyword . '%')
        //             ->orWhere('SASARAN_TERAPI', 'like', '%' . $keyword . '%');
        //     });
        // }

        // $items = $query->orderBy('ID')->limit(25)->get();
        // return [
        //     'data' => $items->map(fn ($row) => [
        //         'id' => (int) ($row->id ?? $row->ID ?? 0),
        //         'nama_masalah' => trim((string) ($row->nama_masalah ?? $row->NAMA_MASALAH ?? '')),
        //         'sasaran_terapi' => trim((string) ($row->sasaran_terapi ?? $row->SASARAN_TERAPI ?? '')),
        //     ])->all(),
        // ];
    }

    public function getMasalahMedis(string $trxId): array
    {
        $trxId = trim($trxId);

        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $rows = DB::table('dbo.RS_PERMASALAHAN_MEDIS_PASIEN')
            ->select(['ID', 'MEDIS_ID', 'SEQ_NO', 'NAMA_MASALAH', 'SASARAN', 'MODIDATE', 'MODIBY'])
            ->where('MEDIS_ID', $trxId)
            ->orderBy('ID')
            ->get();

        $periksa = DB::table('dbo.RS_PERIKSA')
            ->select(['MASALAH_MEDIS', 'TOLAK_UKUR'])
            ->where('TRX_ID', $trxId)
            ->first();

        return [
            'trx_id' => $trxId,
            'items' => $rows->map(fn ($row) => [
                'id' => (int) ($row->id ?? $row->ID ?? 0),
                'seq_no' => trim((string) ($row->seq_no ?? $row->SEQ_NO ?? '')),
                'nama_masalah' => trim((string) ($row->nama_masalah ?? $row->NAMA_MASALAH ?? '')),
                'sasaran' => trim((string) ($row->sasaran ?? $row->SASARAN ?? '')),
            ])->all(),
            'summary' => [
                'masalah_medis' => (string) ($periksa->masalah_medis ?? $periksa->MASALAH_MEDIS ?? ''),
                'tolak_ukur' => (string) ($periksa->tolak_ukur ?? $periksa->TOLAK_UKUR ?? ''),
            ],
        ];
    }

    public function saveMasalahMedis(string $trxId, string $drId, string $userId, array $payload): array
    {
        $trxId = trim($trxId);

        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $namaMasalah = trim((string) ($payload['nama_masalah'] ?? ''));

        if ($namaMasalah === '') {
            throw new InvalidArgumentException('NAMA_MASALAH tidak boleh kosong.');
        }

        $sasaranInput = trim((string) ($payload['sasaran'] ?? ''));
        $sasaran = $sasaranInput !== ''
            ? $sasaranInput
            : $this->entryPemeriksaanHelper->resolveTemplateSasaranMedis($drId, $namaMasalah);

        $id = isset($payload['id']) && $payload['id'] !== null ? (int) $payload['id'] : null;

        DB::transaction(function () use ($trxId, $id, $namaMasalah, $sasaran, $userId, &$action, &$recordId) {
            if ($id !== null && $id > 0) {
                $affected = DB::table('dbo.RS_PERMASALAHAN_MEDIS_PASIEN')
                    ->where('MEDIS_ID', $trxId)
                    ->where('ID', $id)
                    ->update([
                        'NAMA_MASALAH' => $namaMasalah,
                        'SASARAN' => $sasaran,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'MODIBY' => $userId,
                    ]);

                if ($affected === 0) {
                    throw new InvalidArgumentException('Data permasalahan medis tidak ditemukan.');
                }

                $action = 'updated';
                $recordId = $id;
            } else {
                $insertedId = DB::table('dbo.RS_PERMASALAHAN_MEDIS_PASIEN')->insertGetId([
                    'MEDIS_ID' => $trxId,
                    'SEQ_NO' => '',
                    'NAMA_MASALAH' => $namaMasalah,
                    'SASARAN' => $sasaran,
                    'MODIDATE' => now()->format('Y-m-d H:i:s'),
                    'MODIBY' => $userId,
                ], 'ID');

                $action = 'inserted';
                $recordId = (int) $insertedId;
            }

            $this->entryPemeriksaanHelper->syncRingkasanMasalahMedis($trxId);
        });

        return [
            'action' => $action,
            'trx_id' => $trxId,
            'id' => $recordId,
            'nama_masalah' => $namaMasalah,
            'sasaran' => $sasaran,
        ];
    }

    public function deleteMasalahMedis(string $trxId, int $id): array
    {
        $trxId = trim($trxId);

        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $affected = 0;

        DB::transaction(function () use ($trxId, $id, &$affected) {
            $affected = DB::table('dbo.RS_PERMASALAHAN_MEDIS_PASIEN')
                ->where('MEDIS_ID', $trxId)
                ->where('ID', $id)
                ->delete();

            if ($affected > 0) {
                $this->entryPemeriksaanHelper->syncRingkasanMasalahMedis($trxId);
            }
        });

        return [
            'trx_id' => $trxId,
            'id' => $id,
            'affected_rows' => $affected,
            'deleted' => $affected > 0,
        ];
    }

    // DIAGNOSA & KASUS
    public function getDiagnosa(string $trxId): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $statusKasusRow = DB::table('dbo.RS_PASIEN_MEDIS')
            ->select('STATUS_KASUS')
            ->where('MEDIS_ID', $trxId)
            ->first();

        $statusKasus = $statusKasusRow->STATUS_KASUS ?? $statusKasusRow->status_kasus ?? null;

        $rows = DB::table('dbo.RS_DIAGNOSA_DOKTER')
            ->select(['SEQ_NO', 'PS', 'PENYAKIT_ID', 'DIAGNOSA', 'DT_DIAGNOSA'])
            ->where('DIAGNOSA_ID', $trxId)
            ->where('ACTIVE', 1)
            ->orderByDesc('PS')
            ->orderBy('SEQ_NO')
            ->get();

        if ($rows->isEmpty()) {
            $rows = DB::table('dbo.RS_DIAGNOSA as A')
                ->leftJoin('dbo.RS_USER as B', 'B.USER_ID', '=', 'A.MODIBY')
                ->select(['A.SEQ_NO', 'A.PS', 'A.PENYAKIT_ID', 'A.DIAGNOSA', 'A.DT_DIAGNOSA'])
                ->where('A.DIAGNOSA_ID', $trxId)
                ->where('B.GROUP_ID', '<>', 'VERIF')
                ->where(function ($q) {
                    $q->whereNull('A.ACTIVE')->orWhere('A.ACTIVE', '<>', 0);
                })
                ->orderByDesc('A.PS')
                ->orderBy('A.SEQ_NO')
                ->get();
        }

        $items = $rows->map(function ($row) {
            $ps = (int) ($row->PS ?? $row->ps ?? 0);

            return [
                'seq_no'      => (int) ($row->SEQ_NO ?? $row->seq_no ?? 0),
                'ps'          => $ps,
                'jenis'       => match ($ps) {
                    1 => 'primer',
                    2 => 'banding',
                    default => 'sekunder',
                },
                'jenis_label' => match ($ps) {
                    1 => 'Primer',
                    2 => 'Banding',
                    default => 'Sekunder',
                },
                'icd10'       => trim((string) ($row->PENYAKIT_ID ?? $row->penyakit_id ?? '')),
                'diagnosa'    => trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? '')),
                'dt_diagnosa' => $row->DT_DIAGNOSA ?? $row->dt_diagnosa ?? null,
            ];
        })->all();

        $hasPrimer = DB::table('dbo.RS_DIAGNOSA')
            ->where('DIAGNOSA_ID', $trxId)
            ->where('PS', 1)
            ->where(function ($q) {
                $q->whereNull('ACTIVE')->orWhere('ACTIVE', '<>', 0);
            })
            ->exists();

        return [
            'trx_id'           => $trxId,
            'status_kasus'     => $statusKasus !== null ? (int) $statusKasus : null,
            'status_kasus_key' => $statusKasus === null ? null : ((int) $statusKasus === 0 ? 'baru' : 'lama'),
            'has_primer'       => $hasPrimer,
            'items'            => $items,
        ];
    }

    public function searchDiagnosaMaster(string $query): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return [];
        }

        // _HARDCODED BECAUSE TABLE RS_PERIKSA IS NOT EXIST
        $mockData = [
            [
                'kode_icd10' => 'J06.9',
                'nama'       => 'Acute upper respiratory infection, unspecified',
                'note'       => 'ISPA',
            ],
            [
                'kode_icd10' => 'K29.5',
                'nama'       => 'Chronic gastritis, unspecified',
                'note'       => 'Gastritis kronis',
            ],
            [
                'kode_icd10' => 'I10',
                'nama'       => 'Essential (primary) hypertension',
                'note'       => 'Hipertensi esensial',
            ],
            [
                'kode_icd10' => 'E11.9',
                'nama'       => 'Type 2 diabetes mellitus without complications',
                'note'       => 'DM tipe 2',
            ],
            [
                'kode_icd10' => 'A09',
                'nama'       => 'Infectious gastroenteritis and colitis, unspecified',
                'note'       => 'Diare / GEA',
            ],
            [
                'kode_icd10' => 'R51',
                'nama'       => 'Headache',
                'note'       => 'Nyeri kepala',
            ],
            [
                'kode_icd10' => 'M54.5',
                'nama'       => 'Low back pain',
                'note'       => 'Nyeri punggung bawah',
            ],
            [
                'kode_icd10' => 'J45.9',
                'nama'       => 'Asthma, unspecified',
                'note'       => 'Asma',
            ],
        ];

        return array_values(array_slice(array_filter($mockData, function (array $item) use ($q): bool {
            return str_contains(mb_strtolower($item['kode_icd10']), $q)
                || str_contains(mb_strtolower($item['nama']), $q)
                || str_contains(mb_strtolower($item['note']), $q);
        }), 0, 25));

        // $q = trim($query);
        // if ($q === '') {
        //     return [];
        // }

        // return DB::table('dbo.RS_PENYAKIT')
        //     ->select(['PENYAKIT_ID', 'NAME', 'NOTE'])
        //     ->where(function ($builder) use ($q) {
        //         $builder->where('NAME', 'like', "%{$q}%")
        //             ->orWhere('PENYAKIT_ID', $q)
        //             ->orWhere('NOTE', 'like', "%{$q}%");
        //     })
        //     ->orderBy('PENYAKIT_ID')
        //     ->limit(25)
        //     ->get()
        //     ->map(fn ($row) => [
        //         'kode_icd10' => trim((string) ($row->PENYAKIT_ID ?? $row->penyakit_id ?? '')),
        //         'nama'       => trim((string) ($row->NAME ?? $row->name ?? '')),
        //         'note'       => trim((string) ($row->NOTE ?? $row->note ?? '')),
        //     ])
        //     ->all();
    }

    public function saveDiagnosa(string $trxId, string $pasienId, string $drId, string $userId, string $perawatan, array $payload): array
    {
        $trxId = trim($trxId);
        $diagnosa = trim((string) ($payload['diagnosa'] ?? ''));

        if ($trxId === '' || $diagnosa === '') {
            throw new InvalidArgumentException('TRX_ID dan diagnosa wajib diisi.');
        }

        $icd10 = isset($payload['kode_icd10']) && trim((string) $payload['kode_icd10']) !== ''
            ? trim((string) $payload['kode_icd10'])
            : null;

        $ps = $this->entryPemeriksaanHelper->mapJenisDiagnosaToPs($payload['jenis'] ?? null, $payload['ps'] ?? null);
        $diagnosaType = strtoupper($perawatan) === 'RJ' ? 2 : 1;
        $nowSql = now()->format('Y-m-d H:i:s');
        $dtDate = $payload['dt_diagnosa'] ?? now()->toDateString();

        $isDuplicate = DB::table('dbo.RS_DIAGNOSA_DOKTER')
            ->where('DIAGNOSA_ID', $trxId)
            ->where('DIAGNOSA', $diagnosa)
            ->where('ACTIVE', 1)
            ->exists();

        if ($isDuplicate) {
            throw new InvalidArgumentException('Diagnosa sudah diinput.');
        }

        return DB::transaction(function () use (
            $trxId, $pasienId, $drId, $userId, $diagnosa, $icd10, $ps, $diagnosaType, $nowSql, $dtDate, $payload
        ) {
            $maxSeq = (int) DB::table('dbo.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $trxId)
                ->max('SEQ_NO');
            $seqNo = $maxSeq + 1;

            if (array_key_exists('status_kasus', $payload) && $payload['status_kasus'] !== null) {
                DB::table('dbo.RS_PASIEN_MEDIS')
                    ->where('MEDIS_ID', $trxId)
                    ->update(['STATUS_KASUS' => (int) $payload['status_kasus']]);
            }

            $note = (string) ($payload['note'] ?? '');

            DB::table('dbo.RS_DIAGNOSA')->insert([
                'DIAGNOSA_ID'   => $trxId,
                'SEQ_NO'        => $seqNo,
                'PENYAKIT_ID'   => $icd10,
                'DIAGNOSA'      => $diagnosa,
                'DIAGNOSA_TYPE' => $diagnosaType,
                'DR_ID'         => $drId,
                'DT_DIAGNOSA'   => $nowSql,
                'MODIBY'        => $userId,
                'MODIDATE'      => DB::raw('GETDATE()'),
                'PS'            => $ps,
                'APPROVED'      => 0,
                'ACTIVE'        => 1,
            ]);

            DB::table('dbo.RS_DIAGNOSA_DOKTER')->insert([
                'DIAGNOSA_ID'   => $trxId,
                'SEQ_NO'        => $seqNo,
                'PENYAKIT_ID'   => $icd10,
                'DIAGNOSA'      => $diagnosa,
                'DIAGNOSA_TYPE' => $diagnosaType,
                'DR_ID'         => $drId,
                'DT_DIAGNOSA'   => $nowSql,
                'NOTE'          => $note,
                'MODIBY'        => $userId,
                'MODIDATE'      => DB::raw('GETDATE()'),
                'PS'            => $ps,
                'APPROVED'      => 0,
                'ACTIVE'        => 1,
            ]);

            if (trim($pasienId) !== '') {
                $maxMrSeq = (int) DB::table('dbo.RS_MEDICAL_RECORD')
                    ->where('PASIEN_ID', $pasienId)
                    ->max('SEQ_NO');
                $seqMr = $maxMrSeq + 1;

                DB::table('dbo.RS_MEDICAL_RECORD')->insert([
                    'PASIEN_ID'    => $pasienId,
                    'SEQ_NO'       => $seqMr,
                    'DATA_MEDIS'   => $diagnosa,
                    'NOTE'         => $note,
                    'DT_RECORD'    => $dtDate,
                    'DR_ID'        => $drId,
                    'MODIBY'       => $userId,
                    'MODIDATE'     => DB::raw('GETDATE()'),
                    'DIAGNOSA_ID'  => $trxId,
                    'SEQ_NO1'      => $seqMr,
                ]);
            }

            return [
                'trx_id'   => $trxId,
                'seq_no'   => $seqNo,
                'ps'       => $ps,
                'icd10'    => $icd10,
                'diagnosa' => $diagnosa,
            ];
        });
    }

    public function updateStatusKasus(string $trxId, int $statusKasus): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        if (! in_array($statusKasus, [0, 1], true)) {
            throw new InvalidArgumentException('STATUS_KASUS harus 0 (Kasus Baru) atau 1 (Kasus Lama).');
        }

        $affected = DB::table('dbo.RS_PASIEN_MEDIS')
            ->where('MEDIS_ID', $trxId)
            ->update(['STATUS_KASUS' => $statusKasus]);

        return [
            'trx_id'        => $trxId,
            'status_kasus'  => $statusKasus,
            'affected_rows' => $affected,
        ];
    }

    public function deleteDiagnosa(string $trxId, string $diagnosa, ?int $seqNo = null): array
    {
        $trxId = trim($trxId);
        $diagnosa = trim($diagnosa);

        if ($trxId === '' || $diagnosa === '') {
            throw new InvalidArgumentException('TRX_ID dan diagnosa wajib diisi.');
        }

        return DB::transaction(function () use ($trxId, $diagnosa, $seqNo) {
            $qDokter = DB::table('dbo.RS_DIAGNOSA_DOKTER')
                ->where('DIAGNOSA_ID', $trxId)
                ->where('DIAGNOSA', $diagnosa);

            $qMedis = DB::table('dbo.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $trxId)
                ->where('DIAGNOSA', $diagnosa);

            if ($seqNo !== null) {
                $qDokter->where('SEQ_NO', $seqNo);
                $qMedis->where('SEQ_NO', $seqNo);
            }

            $affectedDokter = $qDokter->update(['ACTIVE' => 0]);
            $affectedMedis = $qMedis->update(['ACTIVE' => 0]);

            return [
                'trx_id'           => $trxId,
                'diagnosa'         => $diagnosa,
                'affected_dokter'  => $affectedDokter,
                'affected_diagnosa'=> $affectedMedis,
            ];
        });
    }

    // PROSEDUR (ICD-9 CM)
    public function getProsedur(string $trxId): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $items = DB::table('dbo.RS_PROCEDURE_PASIEN_DOKTER as A')
            ->select(['A.ID', 'A.NAMA', 'A.ICD9'])
            ->where('A.TRX_ID', $trxId)
            ->where('A.ACTIVE', 1)
            ->orderBy('A.ID')
            ->get()
            ->map(fn ($row) => [
                'id'       => (int) ($row->ID ?? $row->id ?? 0),
                'kode_icd9'=> trim((string) ($row->ICD9 ?? $row->icd9 ?? '')),
                'nama'     => trim((string) ($row->NAMA ?? $row->nama ?? '')),
            ])
            ->all();

        return [
            'trx_id' => $trxId,
            'items'  => $items,
        ];
    }

    public function searchProsedurMaster(string $query): array
    {
        // _HARDCODED TABLE RS_PROCEDURE IS NOT EXIST
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return [];
        }

        $mockData = [
            [
                'kode_icd9' => '89.03',
                'nama'      => 'Interview and evaluation, described as brief',
                'note'      => 'Konsultasi / evaluasi singkat',
            ],
            [
                'kode_icd9' => '89.7',
                'nama'      => 'General physical examination',
                'note'      => 'Pemeriksaan fisik umum',
            ],
            [
                'kode_icd9' => '93.11',
                'nama'      => 'Prophylactic inoculations against certain viral diseases',
                'note'      => 'Vaksinasi / imunisasi',
            ],
            [
                'kode_icd9' => '93.54',
                'nama'      => 'Application of splint',
                'note'      => 'Pasang bidai / spalk',
            ],
            [
                'kode_icd9' => '96.59',
                'nama'      => 'Other irrigation of wound',
                'note'      => 'Perawatan / irigasi luka',
            ],
            [
                'kode_icd9' => '99.21',
                'nama'      => 'Injection of antibiotic',
                'note'      => 'Injeksi antibiotik',
            ],
            [
                'kode_icd9' => '99.29',
                'nama'      => 'Injection or infusion of other therapeutic or prophylactic substance',
                'note'      => 'Injeksi / infus terapi lain',
            ],
            [
                'kode_icd9' => '89.52',
                'nama'      => 'Electrocardiogram',
                'note'      => 'EKG',
            ],
        ];

        return array_values(array_slice(array_filter($mockData, function (array $item) use ($q): bool {
            return str_contains(mb_strtolower($item['kode_icd9']), $q)
                || str_contains(mb_strtolower($item['nama']), $q)
                || str_contains(mb_strtolower($item['note']), $q);
        }), 0, 100));

        // $q = trim($query);
        // if ($q === '') {
        //     return [];
        // }

        // return DB::table('dbo.RS_PROSEDUR')
        //     ->select(['ICD9', 'NAME', 'NOTE'])
        //     ->where(function ($builder) use ($q) {
        //         $builder->where('NAME', 'like', "%{$q}%")
        //             ->orWhere('ICD9', 'like', "%{$q}%")
        //             ->orWhere('NOTE', 'like', "%{$q}%");
        //     })
        //     ->orderBy('ICD9')
        //     ->limit(100)
        //     ->get()
        //     ->map(fn ($row) => [
        //         'kode_icd9' => trim((string) ($row->ICD9 ?? $row->icd9 ?? '')),
        //         'nama'      => trim((string) ($row->NAME ?? $row->name ?? '')),
        //         'note'      => trim((string) ($row->NOTE ?? $row->note ?? '')),
        //     ])
        //     ->all();
    }

    public function saveProsedur(string $trxId, string $drId, array $payload): array
    {
        $trxId = trim($trxId);
        $nama = trim((string) ($payload['nama'] ?? ''));

        if ($trxId === '' || $nama === '') {
            throw new InvalidArgumentException('TRX_ID dan nama prosedur wajib diisi.');
        }

        $icd9 = isset($payload['kode_icd9']) && trim((string) $payload['kode_icd9']) !== ''
            ? trim((string) $payload['kode_icd9'])
            : null;

        $duplicate = DB::table('dbo.RS_PROCEDURE_PASIEN_DOKTER')
            ->where('TRX_ID', $trxId)
            ->where('NAMA', $nama)
            ->where('ACTIVE', 1)
            ->exists();

        if ($duplicate) {
            throw new InvalidArgumentException('Prosedur sudah diinput.');
        }

        return DB::transaction(function () use ($trxId, $drId, $nama, $icd9) {
            DB::table('dbo.RS_PROCEDURE_PASIEN')->insert([
                'TRX_ID'   => $trxId,
                'ICD9'     => $icd9,
                'MODIBY'   => $drId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'NAMA'     => $nama,
                'ACTIVE'   => 1,
            ]);

            $idDokter = DB::table('dbo.RS_PROCEDURE_PASIEN_DOKTER')->insertGetId([
                'TRX_ID'   => $trxId,
                'ICD9'     => $icd9,
                'MODIBY'   => $drId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'NAMA'     => $nama,
                'ACTIVE'   => 1,
            ]);

            return [
                'id'        => (int) $idDokter,
                'trx_id'    => $trxId,
                'kode_icd9' => $icd9,
                'nama'      => $nama,
            ];
        });
    }

    public function deleteProsedur(string $trxId, int $id, ?string $nama = null): array
    {
        $trxId = trim($trxId);
        if ($trxId === '' || $id <= 0) {
            throw new InvalidArgumentException('TRX_ID dan ID prosedur tidak valid.');
        }

        return DB::transaction(function () use ($trxId, $id, $nama) {
            $dokterRow = DB::table('dbo.RS_PROCEDURE_PASIEN_DOKTER')
                ->select(['ID', 'NAMA'])
                ->where('ID', $id)
                ->where('TRX_ID', $trxId)
                ->first();

            $targetNama = $nama ?? ($dokterRow->NAMA ?? $dokterRow->nama ?? null);

            $affectedDokter = DB::table('dbo.RS_PROCEDURE_PASIEN_DOKTER')
                ->where('ID', $id)
                ->where('TRX_ID', $trxId)
                ->update(['ACTIVE' => 0]);

            $affectedPasien = 0;
            if ($targetNama !== null && trim((string) $targetNama) !== '') {
                $affectedPasien = DB::table('dbo.RS_PROCEDURE_PASIEN')
                    ->where('TRX_ID', $trxId)
                    ->where('NAMA', trim((string) $targetNama))
                    ->where('ACTIVE', 1)
                    ->update(['ACTIVE' => 0]);
            }

            return [
                'id'               => $id,
                'trx_id'           => $trxId,
                'affected_dokter'  => $affectedDokter,
                'affected_pasien'  => $affectedPasien,
            ];
        });
    }
}
