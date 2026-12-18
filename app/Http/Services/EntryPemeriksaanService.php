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
}
