<?php

declare(strict_types=1);

namespace App\Http\Services;

use App\Http\Helpers\EntryPemeriksaanHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EntryPemeriksaanService
{
    private const RIWAYAT_ANAMNESA_YEARS = 5;

    private const RESEP_DETAIL_UNAVAILABLE = 'Pengelolaan item resep sementara dinonaktifkan karena tabel RS_ANTRI_RESEP_DETAIL belum tersedia.';

    private const DEFAULT_ANAMNESA_FIELDS = [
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
            'supel (+) BU (+) N, NT (-), Hepar dan splin tidak teraba, Jejas (-), Ascites (-)',
        ],
        'ekstremitas' => [
            'Ekstremitas',
            'akral hangat (+) nadi kuat (+) CRT<2',
        ],
        'status_lokalis' => ['Status Lokalis', '-'],
        'pemeriksaan_lain' => ['Pemeriksaan Lain', '-'],
        'status_mental' => ['Status Mental', '-'],
    ];

    public function __construct(
        private readonly EntryPemeriksaanHelper $entryPemeriksaanHelper
    ) {}

    // ANAMNESA
    public function getListRiwayatAnamnesa(string $pasien_id, string $list_riwayat_subyear): array
    {
        $data = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->join('rs.RS_PERIKSA AS B', 'A.MEDIS_ID', '=', 'B.TRX_ID')
            ->select(['B.TRX_ID', 'B.SUBYEKTIF', 'B.KELUHAN_UTAMA', 'B.RPS', 'B.RPD',
                'B.RPK', 'B.INFORMASI_LAIN', 'B.OBYEKTIF', 'B.PF_KEPALA', 'B.PF_LEHER',
                'B.PF_THORAX', 'B.PF_COR', 'B.PF_PULMO', 'B.PF_ABDOMEN', 'B.PF_EKSTREMIS',
                'B.PF_STATUS_LOKALIS', 'B.PF_PEM_LAIN', 'B.PF_STATUS_MENTAL',
            ])

            // _HARDCODED PASIEN_ID ON WHERE
            ->where('A.PASIEN_ID', $pasien_id)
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

        $alergi = trim((string) DB::table('rs.RS_PASIEN')
            ->where('PASIEN_ID', $pasienId)
            ->value('ALERGI'));

        $periksa = DB::table('rs.RS_PERIKSA')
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
                'alergi' => $alergi,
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

        $triase = DB::table('rs.RS_TRIASE')
            ->select('KELUHAN_UTAMA')
            ->where('MEDIS_ID', $trxId)
            ->first();

        $riwayat = DB::table('rs.RS_PASIEN_MEDIS as A')
            ->leftJoin('rs.RS_PERIKSA as E', 'A.MEDIS_ID', '=', 'E.TRX_ID')
            ->select(['A.MEDIS_ID as trx_id', 'E.RPD', 'E.RPK', 'A.DATETIME_MEDIS as datetime_medis'])
            ->where('A.PASIEN_ID', $pasienId)
            ->where('A.STATUS_BAYAR', 1)
            ->whereRaw('YEAR(A.DATETIME_MEDIS) > (YEAR(GETDATE()) - ?)', [self::RIWAYAT_ANAMNESA_YEARS])
            ->orderByDesc('A.DATETIME_MEDIS')
            ->first();

        $keluhanTriase = (string) ($triase->keluhan_utama ?? $triase->KELUHAN_UTAMA ?? '');
        $rpdRaw = (string) ($riwayat->rpd ?? $riwayat->RPD ?? '');
        $rpkRaw = (string) ($riwayat->rpk ?? $riwayat->RPK ?? '');

        return [
            'source' => 'prefill',
            'trx_id' => $trxId,
            'alergi' => $alergi,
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

    public function saveAnamnesa(string $trxId, string $drId, string $pasienId, array $payload): array
    {
        if (trim($trxId) === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $fields = self::DEFAULT_ANAMNESA_FIELDS;

        $anamnesa = [];

        foreach ($fields as $key => [$label, $default]) {
            $anamnesa[$key] = $this->entryPemeriksaanHelper->formatAnamnesaField($payload, $key, $label, $default);
        }

        $subyektif = implode('', array_intersect_key(
            $anamnesa,
            array_flip(['keluhan_utama', 'rps', 'rpd', 'rpk', 'informasi_lain'])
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

        $exists = DB::table('rs.RS_PERIKSA')
            ->where('TRX_ID', $trxId)
            ->exists();

        if ($exists) {
            DB::table('rs.RS_PERIKSA')->where('TRX_ID', $trxId)->update($data);
            $action = 'updated';
        } else {
            DB::table('rs.RS_PERIKSA')->insert(['TRX_ID' => $trxId, 'SEQ' => 1, ...$data]);
            $action = 'inserted';
        }

        if (array_key_exists('alergi', $payload) && trim($pasienId) !== '') {
            DB::table('rs.RS_PASIEN')
                ->where('PASIEN_ID', trim($pasienId))
                ->update(['ALERGI' => trim((string) $payload['alergi'])]);

            $this->forgetBannerCache(trim($pasienId), $trxId);
        }

        $response = [];

        foreach ($anamnesa as $key => $value) {
            $response[$key] = trim(explode(': ', $value, 2)[1] ?? $value);
        }

        return ['action' => $action, 'trx_id' => $trxId, ...$response];
    }

    private function forgetBannerCache(string $pasienId, string $trxId): void
    {
        $cache = Cache::store('file');
        $cache->forget("banner_pasien:{$pasienId}:");
        $cache->forget("banner_pasien:{$pasienId}:{$trxId}");
    }

    public function deleteListRiwayatAnamnesa(string $trxId): array
    {
        $trxId = trim($trxId);

        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $affected = DB::table('rs.RS_PERIKSA')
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
        $data = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->join('rs.RS_PERIKSA AS B', 'A.MEDIS_ID', '=', 'B.TRX_ID')
            ->leftJoin('rs.RS_ASS_RAWAT_JALAN AS C', 'B.TRX_ID', '=', 'C.TRX_ID')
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

            ->where('A.PASIEN_ID', $pasien_id)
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

        // Poin 1: Ambil dari RS_PERIKSA LEFT JOIN rs.RS_ASS_RAWAT_JALAN
        $periksa = DB::table('rs.RS_PERIKSA as A')
            ->leftJoin('rs.RS_ASS_RAWAT_JALAN as B', 'A.TRX_ID', '=', 'B.TRX_ID')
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
        $triase = DB::table('rs.RS_TRIASE as A')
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
        DB::table('rs.RS_PASIEN_MEDIS')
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

        $exists = DB::table('rs.RS_PERIKSA')->where('TRX_ID', $trxId)->exists();

        if ($exists) {
            DB::table('rs.RS_PERIKSA')->where('TRX_ID', $trxId)->update($periksaData);
            $action = 'updated';
        } else {
            DB::table('rs.RS_PERIKSA')->insert(['TRX_ID' => $trxId, 'SEQ' => 1, ...$periksaData]);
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

        $affected = DB::table('rs.RS_PERIKSA')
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
        return $this->entryPemeriksaanHelper->mockSearchMasalahMedis($keyword);

        // $keyword = trim($keyword);
        // $query = DB::table('rs.RS_PERMASALAHAN_MEDIS')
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

        $rows = DB::table('rs.RS_PERMASALAHAN_MEDIS_PASIEN')
            ->select(['ID', 'MEDIS_ID', 'SEQ_NO', 'NAMA_MASALAH', 'SASARAN', 'MODIDATE', 'MODIBY'])
            ->where('MEDIS_ID', $trxId)
            ->orderBy('ID')
            ->get();

        $periksa = DB::table('rs.RS_PERIKSA')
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
                $affected = DB::table('rs.RS_PERMASALAHAN_MEDIS_PASIEN')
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
                $insertedId = DB::table('rs.RS_PERMASALAHAN_MEDIS_PASIEN')->insertGetId([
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
            $affected = DB::table('rs.RS_PERMASALAHAN_MEDIS_PASIEN')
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

        $statusKasusRow = DB::table('rs.RS_PASIEN_MEDIS')
            ->select('STATUS_KASUS')
            ->where('MEDIS_ID', $trxId)
            ->first();

        $statusKasus = $statusKasusRow->STATUS_KASUS ?? $statusKasusRow->status_kasus ?? null;

        $rows = DB::table('rs.RS_DIAGNOSA_DOKTER')
            ->select(['SEQ_NO', 'PS', 'PENYAKIT_ID', 'DIAGNOSA', 'DT_DIAGNOSA'])
            ->where('DIAGNOSA_ID', $trxId)
            ->where('ACTIVE', 1)
            ->orderByDesc('PS')
            ->orderBy('SEQ_NO')
            ->get();

        if ($rows->isEmpty()) {
            $rows = DB::table('rs.RS_DIAGNOSA as A')
                ->leftJoin('rs.RS_USER as B', 'B.USER_ID', '=', 'A.MODIBY')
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
                'seq_no' => (int) ($row->SEQ_NO ?? $row->seq_no ?? 0),
                'ps' => $ps,
                'jenis' => match ($ps) {
                    1 => 'primer',
                    2 => 'banding',
                    default => 'sekunder',
                },
                'jenis_label' => match ($ps) {
                    1 => 'Primer',
                    2 => 'Banding',
                    default => 'Sekunder',
                },
                'icd10' => trim((string) ($row->PENYAKIT_ID ?? $row->penyakit_id ?? '')),
                'diagnosa' => trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? '')),
                'dt_diagnosa' => $row->DT_DIAGNOSA ?? $row->dt_diagnosa ?? null,
            ];
        })->all();

        $hasPrimer = DB::table('rs.RS_DIAGNOSA')
            ->where('DIAGNOSA_ID', $trxId)
            ->where('PS', 1)
            ->where(function ($q) {
                $q->whereNull('ACTIVE')->orWhere('ACTIVE', '<>', 0);
            })
            ->exists();

        return [
            'trx_id' => $trxId,
            'status_kasus' => $statusKasus !== null ? (int) $statusKasus : null,
            'status_kasus_key' => $statusKasus === null ? null : ((int) $statusKasus === 0 ? 'baru' : 'lama'),
            'has_primer' => $hasPrimer,
            'items' => $items,
        ];
    }

    public function searchDiagnosaMaster(string $query): array
    {
        // _HARDCODED BECAUSE TABLE RS_PERIKSA IS NOT EXIST
        return $this->entryPemeriksaanHelper->mockSearchDiagnosaMaster($query);

        // $q = trim($query);
        // if ($q === '') {
        //     return [];
        // }

        // return DB::table('rs.RS_PENYAKIT')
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

        $isDuplicate = DB::table('rs.RS_DIAGNOSA_DOKTER')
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
            $maxSeq = (int) DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $trxId)
                ->max('SEQ_NO');
            $seqNo = $maxSeq + 1;

            if (array_key_exists('status_kasus', $payload) && $payload['status_kasus'] !== null) {
                DB::table('rs.RS_PASIEN_MEDIS')
                    ->where('MEDIS_ID', $trxId)
                    ->update(['STATUS_KASUS' => (int) $payload['status_kasus']]);
            }

            $note = (string) ($payload['note'] ?? '');

            DB::table('rs.RS_DIAGNOSA')->insert([
                'DIAGNOSA_ID' => $trxId,
                'SEQ_NO' => $seqNo,
                'PENYAKIT_ID' => $icd10,
                'DIAGNOSA' => $diagnosa,
                'DIAGNOSA_TYPE' => $diagnosaType,
                'DR_ID' => $drId,
                'DT_DIAGNOSA' => $nowSql,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'PS' => $ps,
                'APPROVED' => 0,
                'ACTIVE' => 1,
            ]);

            DB::table('rs.RS_DIAGNOSA_DOKTER')->insert([
                'DIAGNOSA_ID' => $trxId,
                'SEQ_NO' => $seqNo,
                'PENYAKIT_ID' => $icd10,
                'DIAGNOSA' => $diagnosa,
                'DIAGNOSA_TYPE' => $diagnosaType,
                'DR_ID' => $drId,
                'DT_DIAGNOSA' => $nowSql,
                'NOTE' => $note,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'PS' => $ps,
                'APPROVED' => 0,
                'ACTIVE' => 1,
            ]);

            if (trim($pasienId) !== '') {
                $maxMrSeq = (int) DB::table('rs.RS_MEDICAL_RECORD')
                    ->where('PASIEN_ID', $pasienId)
                    ->max('SEQ_NO');
                $seqMr = $maxMrSeq + 1;

                DB::table('rs.RS_MEDICAL_RECORD')->insert([
                    'PASIEN_ID' => $pasienId,
                    'SEQ_NO' => $seqMr,
                    'DATA_MEDIS' => $diagnosa,
                    'NOTE' => $note,
                    'DT_RECORD' => $dtDate,
                    'DR_ID' => $drId,
                    'MODIBY' => $userId,
                    'MODIDATE' => DB::raw('GETDATE()'),
                    'DIAGNOSA_ID' => $trxId,
                    'SEQ_NO1' => $seqMr,
                ]);
            }

            return [
                'trx_id' => $trxId,
                'seq_no' => $seqNo,
                'ps' => $ps,
                'icd10' => $icd10,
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

        $affected = DB::table('rs.RS_PASIEN_MEDIS')
            ->where('MEDIS_ID', $trxId)
            ->update(['STATUS_KASUS' => $statusKasus]);

        return [
            'trx_id' => $trxId,
            'status_kasus' => $statusKasus,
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
            $qDokter = DB::table('rs.RS_DIAGNOSA_DOKTER')
                ->where('DIAGNOSA_ID', $trxId)
                ->where('DIAGNOSA', $diagnosa);

            $qMedis = DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $trxId)
                ->where('DIAGNOSA', $diagnosa);

            if ($seqNo !== null) {
                $qDokter->where('SEQ_NO', $seqNo);
                $qMedis->where('SEQ_NO', $seqNo);
            }

            $affectedDokter = $qDokter->update(['ACTIVE' => 0]);
            $affectedMedis = $qMedis->update(['ACTIVE' => 0]);

            return [
                'trx_id' => $trxId,
                'diagnosa' => $diagnosa,
                'affected_dokter' => $affectedDokter,
                'affected_diagnosa' => $affectedMedis,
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

        $items = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER as A')
            ->select(['A.ID', 'A.NAMA', 'A.ICD9'])
            ->where('A.TRX_ID', $trxId)
            ->where('A.ACTIVE', 1)
            ->orderBy('A.ID')
            ->get()
            ->map(fn ($row) => [
                'id' => (int) ($row->ID ?? $row->id ?? 0),
                'kode_icd9' => trim((string) ($row->ICD9 ?? $row->icd9 ?? '')),
                'nama' => trim((string) ($row->NAMA ?? $row->nama ?? '')),
            ])
            ->all();

        return [
            'trx_id' => $trxId,
            'items' => $items,
        ];
    }

    public function searchProsedurMaster(string $query): array
    {
        // _HARDCODED TABLE RS_PROCEDURE IS NOT EXIST
        return $this->entryPemeriksaanHelper->mockSearchProcedureMaster($query);

        // $q = trim($query);
        // if ($q === '') {
        //     return [];
        // }

        // return DB::table('rs.RS_PROSEDUR')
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

        $duplicate = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
            ->where('TRX_ID', $trxId)
            ->where('NAMA', $nama)
            ->where('ACTIVE', 1)
            ->exists();

        if ($duplicate) {
            throw new InvalidArgumentException('Prosedur sudah diinput.');
        }

        return DB::transaction(function () use ($trxId, $drId, $nama, $icd9) {
            DB::table('rs.RS_PROCEDURE_PASIEN')->insert([
                'TRX_ID' => $trxId,
                'ICD9' => $icd9,
                'MODIBY' => $drId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'NAMA' => $nama,
                'ACTIVE' => 1,
            ]);

            $idDokter = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')->insertGetId([
                'TRX_ID' => $trxId,
                'ICD9' => $icd9,
                'MODIBY' => $drId,
                'MODIDATE' => DB::raw('GETDATE()'),
                'NAMA' => $nama,
                'ACTIVE' => 1,
            ]);

            return [
                'id' => (int) $idDokter,
                'trx_id' => $trxId,
                'kode_icd9' => $icd9,
                'nama' => $nama,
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
            $dokterRow = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
                ->select(['ID', 'NAMA'])
                ->where('ID', $id)
                ->where('TRX_ID', $trxId)
                ->first();

            $targetNama = $nama ?? ($dokterRow->NAMA ?? $dokterRow->nama ?? null);

            $affectedDokter = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
                ->where('ID', $id)
                ->where('TRX_ID', $trxId)
                ->update(['ACTIVE' => 0]);

            $affectedPasien = 0;
            if ($targetNama !== null && trim((string) $targetNama) !== '') {
                $affectedPasien = DB::table('rs.RS_PROCEDURE_PASIEN')
                    ->where('TRX_ID', $trxId)
                    ->where('NAMA', trim((string) $targetNama))
                    ->where('ACTIVE', 1)
                    ->update(['ACTIVE' => 0]);
            }

            return [
                'id' => $id,
                'trx_id' => $trxId,
                'affected_dokter' => $affectedDokter,
                'affected_pasien' => $affectedPasien,
            ];
        });
    }

    // RESEP OBAT
    public function isResepProcessed(string $trxId): bool
    {
        $row = DB::table('rs.RS_ANTRI_RESEP')
            ->select(['PROSES'])
            ->where('RESEP_ID', $trxId)
            ->first();

        if ($row === null) {
            return false;
        }

        return (int) ($row->PROSES ?? $row->proses ?? 0) === 1;
    }

    public function getResep(string $trxId): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $antri = DB::table('rs.RS_ANTRI_RESEP')
            ->select(['IDANTRI', 'RESEP', 'PROSES', 'ITER'])
            ->where('RESEP_ID', $trxId)
            ->first();

        /*
        $rows = DB::table('rs.RS_ANTRI_RESEP_DETAIL as A')
            ->leftJoin('rs.RS_MASTER_ITEM as B', 'B.ITEM_CODE', '=', 'A.KDOBAT')
            ->select([
                'A.ID',
                'A.RESEP_ID',
                'A.KDOBAT',
                'A.NAMA',
                'B.ITEM_NAME',
                'A.JUMLAH',
                'A.ATURAN_PAKAI',
                'A.CATATAN',
                'A.DESKRIPSI',
                'A.JENIS_OBAT',
                'A.NO_RACIK',
                'A.TIPE_RACIK',
            ])
            ->where('A.RESEP_ID', $trxId)
            ->where(function ($q): void {
                $q->whereNull('A.AKTIF')->orWhere('A.AKTIF', '1');
            })
            ->orderByDesc('A.ID')
            ->get();

        $items = $rows->map(function (object $row): array {
            $jenisObat = trim((string) ($row->JENIS_OBAT ?? $row->jenis_obat ?? '0'));
            $isRacikan = $jenisObat === '1';
            $namaObat = $isRacikan
                ? trim((string) ($row->NAMA ?? $row->nama ?? ''))
                : trim((string) ($row->ITEM_NAME ?? $row->item_name ?? $row->NAMA ?? $row->nama ?? ''));

            return [
                'id' => (int) ($row->ID ?? $row->id ?? 0),
                'kode_obat' => trim((string) ($row->KDOBAT ?? $row->kdobat ?? '')),
                'nama_obat' => $namaObat,
                'jumlah' => trim((string) ($row->JUMLAH ?? $row->jumlah ?? '')),
                'aturan_pakai' => trim((string) ($row->ATURAN_PAKAI ?? $row->aturan_pakai ?? '')),
                'catatan' => trim((string) ($row->CATATAN ?? $row->catatan ?? '')),
                'deskripsi' => (string) ($row->DESKRIPSI ?? $row->deskripsi ?? ''),
                'is_racikan' => $isRacikan,
                'tipe_racik' => trim((string) ($row->TIPE_RACIK ?? $row->tipe_racik ?? '')),
            ];
        })->all();
        */
        $items = [];

        $resepText = (string) ($antri->RESEP ?? $antri->resep ?? '');
        if ($resepText === '' && $items !== []) {
            $resepText = implode("\r\n", array_filter(array_column($items, 'deskripsi')));
        }

        return [
            'trx_id' => $trxId,
            'is_processed' => (int) ($antri->PROSES ?? $antri->proses ?? 0) === 1,
            'is_iter' => (string) ($antri->ITER ?? $antri->iter ?? '0') === '1',
            'resep_text' => $resepText,
            'items' => $items,
        ];
    }

    public function searchObatMaster(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }

        return DB::table('rs.RS_MASTER_ITEM as A')
            ->leftJoin('rs.RS_ETIKET as B', 'B.ITEM_CODE', '=', 'A.ITEM_CODE')
            ->select([
                'A.ITEM_CODE',
                'A.ITEM_NAME',
                'A.QTY_STOCK',
                'A.ITEM_PRICE',
                'B.KALI',
                'B.BERAPA',
            ])
            ->where('A.ITEM_NAME', 'like', "%{$q}%")
            ->orderBy('A.ITEM_NAME')
            ->limit(50)
            ->get()
            ->map(function (object $row): array {
                $kali = trim((string) ($row->KALI ?? $row->kali ?? ''));
                $berapa = trim((string) ($row->BERAPA ?? $row->berapa ?? ''));
                $defaultAturan = ($kali !== '' && $berapa !== '') ? "{$kali}x{$berapa}" : '';

                return [
                    'kode_obat' => trim((string) ($row->ITEM_CODE ?? $row->item_code ?? '')),
                    'nama_obat' => trim((string) ($row->ITEM_NAME ?? $row->item_name ?? '')),
                    'stok' => (float) ($row->QTY_STOCK ?? $row->qty_stock ?? 0),
                    'harga' => (float) ($row->ITEM_PRICE ?? $row->item_price ?? 0),
                    'default_aturan' => $defaultAturan,
                ];
            })
            ->all();
    }

    public function saveResepItem(
        string $trxId,
        string $pasienId,
        string $drId,
        string $userId,
        string $poliId,
        string $namaPoli,
        string $perawatan,
        array $payload
    ): array {
        $trxId = trim($trxId);
        $kodeObat = trim((string) ($payload['kode_obat'] ?? ''));
        $namaObat = trim((string) ($payload['nama_obat'] ?? ''));
        $jumlah = trim((string) ($payload['jumlah'] ?? ''));
        $aturanPakai = trim((string) ($payload['aturan_pakai'] ?? ''));
        $catatan = trim((string) ($payload['catatan'] ?? ''));

        if ($trxId === '' || $kodeObat === '' || $namaObat === '') {
            throw new InvalidArgumentException('TRX_ID, kode obat, dan nama obat wajib diisi.');
        }

        if ($this->isResepProcessed($trxId)) {
            throw new InvalidArgumentException('Gagal menambah atau mengubah obat, resep sudah diproses farmasi.');
        }

        /*
        $deskripsi = "R/{$namaObat}, Jumlah: {$jumlah}\r\n"
            ."               {$aturanPakai}, {$catatan}\r\n"
            .'___________________________________';

        return DB::transaction(function () use (
            $trxId, $pasienId, $drId, $userId, $poliId, $namaPoli, $perawatan,
            $kodeObat, $namaObat, $jumlah, $aturanPakai, $catatan, $deskripsi, $payload
        ): array {
            $idAntri = $this->ensureAntriResepHeader($trxId, $pasienId, $drId, $userId, $namaPoli, $perawatan);

            $editId = isset($payload['id']) && $payload['id'] !== null ? (int) $payload['id'] : null;

            $existing = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->where('RESEP_ID', $trxId)
                ->when(
                    $editId !== null && $editId > 0,
                    fn ($q) => $q->where('ID', $editId),
                    fn ($q) => $q->where('KDOBAT', $kodeObat)->where(function ($sub): void {
                        $sub->whereNull('AKTIF')->orWhere('AKTIF', '1');
                    })
                )
                ->first();

            if ($existing !== null) {
                $targetId = (int) ($existing->ID ?? $existing->id);
                DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                    ->where('ID', $targetId)
                    ->update([
                        'JUMLAH' => $jumlah,
                        'ATURAN_PAKAI' => $aturanPakai,
                        'CATATAN' => $catatan,
                        'MODIBY' => $userId,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'DESKRIPSI' => $deskripsi,
                        'IDANTRI' => $idAntri,
                    ]);
                $action = 'updated';
                $recordId = $targetId;
            } else {
                $recordId = (int) DB::table('rs.RS_ANTRI_RESEP_DETAIL')->insertGetId([
                    'RESEP_ID' => $trxId,
                    'KDOBAT' => $kodeObat,
                    'NAMA' => $namaObat,
                    'JUMLAH' => $jumlah,
                    'ATURAN_PAKAI' => $aturanPakai,
                    'CATATAN' => $catatan,
                    'AKTIF' => '1',
                    'MODIBY' => $userId,
                    'MODIDATE' => now()->format('Y-m-d H:i:s'),
                    'DESKRIPSI' => $deskripsi,
                    'RAWAT' => strtoupper($perawatan) === 'RI' ? 'RI' : 'RJ',
                    'DR_ID' => $drId,
                    'POLI_ID' => $poliId,
                    'JENIS_OBAT' => '0',
                    'IDANTRI' => $idAntri,
                ]);
                $action = 'inserted';
            }

            $resepText = $this->syncAntriResepSummary($trxId, $pasienId, $drId, $userId, $namaPoli, $perawatan);

            return [
                'action' => $action,
                'id' => $recordId,
                'trx_id' => $trxId,
                'resep_text' => $resepText,
            ];
        });
        */

        throw new InvalidArgumentException(self::RESEP_DETAIL_UNAVAILABLE);
    }

    public function deleteResepItem(
        string $trxId,
        int $id,
        string $pasienId = '',
        string $drId = '',
        string $userId = '',
        string $namaPoli = '',
        string $perawatan = 'RJ'
    ): array {
        $trxId = trim($trxId);
        if ($trxId === '' || $id <= 0) {
            throw new InvalidArgumentException('TRX_ID dan ID resep tidak valid.');
        }

        if ($this->isResepProcessed($trxId)) {
            throw new InvalidArgumentException('Gagal menghapus obat, resep sudah diproses farmasi.');
        }

        /*
        return DB::transaction(function () use ($trxId, $id, $pasienId, $drId, $userId, $namaPoli, $perawatan): array {
            $row = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->select(['ID', 'KDOBAT', 'JENIS_OBAT'])
                ->where('ID', $id)
                ->where('RESEP_ID', $trxId)
                ->first();

            $affected = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->where('ID', $id)
                ->where('RESEP_ID', $trxId)
                ->update(['AKTIF' => '0']);

            if ($row !== null && trim((string) ($row->JENIS_OBAT ?? $row->jenis_obat ?? '0')) === '1') {
                $racikId = trim((string) ($row->KDOBAT ?? $row->kdobat ?? ''));
                if ($racikId !== '') {
                    DB::table('rs.RS_ANTRI_RESEP_RACIK_DETAIL')
                        ->where('RACIK_ID', $racikId)
                        ->update(['AKTIF' => '0']);
                }
            }

            $resepText = $this->syncAntriResepSummary($trxId, $pasienId, $drId, $userId, $namaPoli, $perawatan);

            return [
                'trx_id' => $trxId,
                'id' => $id,
                'deleted' => $affected > 0,
                'resep_text' => $resepText,
            ];
        });
        */

        throw new InvalidArgumentException(self::RESEP_DETAIL_UNAVAILABLE);
    }

    public function deleteAllResep(
        string $trxId,
        string $pasienId = '',
        string $drId = '',
        string $userId = '',
        string $namaPoli = '',
        string $perawatan = 'RJ'
    ): array {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        if ($this->isResepProcessed($trxId)) {
            throw new InvalidArgumentException('Gagal menghapus obat, resep sudah diproses farmasi.');
        }

        /*
        return DB::transaction(function () use ($trxId, $pasienId, $drId, $userId, $namaPoli, $perawatan): array {
            $racikIds = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->select(['KDOBAT'])
                ->where('RESEP_ID', $trxId)
                ->where('JENIS_OBAT', '1')
                ->get()
                ->map(fn (object $row): string => trim((string) ($row->KDOBAT ?? $row->kdobat ?? '')))
                ->filter()
                ->all();

            if ($racikIds !== []) {
                DB::table('rs.RS_ANTRI_RESEP_RACIK_DETAIL')
                    ->whereIn('RACIK_ID', $racikIds)
                    ->update(['AKTIF' => '0']);
            }

            $affected = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->where('RESEP_ID', $trxId)
                ->update(['AKTIF' => '0']);

            $this->syncAntriResepSummary($trxId, $pasienId, $drId, $userId, $namaPoli, $perawatan);

            return [
                'trx_id' => $trxId,
                'affected_rows' => $affected,
            ];
        });
        */

        throw new InvalidArgumentException(self::RESEP_DETAIL_UNAVAILABLE);
    }

    public function copyResep(
        string $sourceTrxId,
        string $targetTrxId,
        string $pasienId,
        string $drId,
        string $userId,
        string $poliId,
        string $namaPoli,
        string $perawatan = 'RJ'
    ): array {
        $sourceTrxId = trim($sourceTrxId);
        $targetTrxId = trim($targetTrxId);

        if ($sourceTrxId === '' || $targetTrxId === '') {
            throw new InvalidArgumentException('Source dan target TRX_ID wajib diisi.');
        }

        if ($this->isResepProcessed($targetTrxId)) {
            throw new InvalidArgumentException('Gagal salin resep, resep pemeriksaan ini sudah diproses farmasi.');
        }

        /*
        return DB::transaction(function () use (
            $sourceTrxId, $targetTrxId, $pasienId, $drId, $userId, $poliId, $namaPoli, $perawatan
        ): array {
            DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->where('RESEP_ID', $targetTrxId)
                ->update(['AKTIF' => '0']);

            $sourceRows = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                ->where('RESEP_ID', $sourceTrxId)
                ->where(function ($q): void {
                    $q->whereNull('AKTIF')->orWhere('AKTIF', '1');
                })
                ->orderByDesc('ID')
                ->get();

            if ($sourceRows->isEmpty()) {
                throw new InvalidArgumentException('Gagal copy resep, tidak ada item resep pada kunjungan sumber.');
            }

            $idAntri = $this->ensureAntriResepHeader($targetTrxId, $pasienId, $drId, $userId, $namaPoli, $perawatan);
            $copiedCount = 0;

            foreach ($sourceRows as $row) {
                $deskripsi = (string) ($row->DESKRIPSI ?? $row->deskripsi ?? '');
                if ($deskripsi === '') {
                    continue;
                }

                $jenisObat = (string) ($row->JENIS_OBAT ?? $row->jenis_obat ?? '0');
                $kodeItem = (string) ($row->KDOBAT ?? $row->kdobat ?? '');

                if ($jenisObat === '1') {
                    $noRacik = ((int) DB::table('rs.RS_ANTRI_RESEP_DETAIL')
                        ->where('RESEP_ID', $targetTrxId)
                        ->where('JENIS_OBAT', '1')
                        ->max('NO_RACIK')) + 1;
                    $sno = str_pad((string) $noRacik, 2, '0', STR_PAD_LEFT);
                    $newRacikId = $targetTrxId.$sno;

                    $racikDetails = DB::table('rs.RS_ANTRI_RESEP_RACIK_DETAIL')
                        ->where('AKTIF', '1')
                        ->where('RACIK_ID', $kodeItem)
                        ->get();

                    foreach ($racikDetails as $rd) {
                        DB::table('rs.RS_ANTRI_RESEP_RACIK_DETAIL')->insert([
                            'RACIK_ID' => $newRacikId,
                            'KODE_OBAT' => $rd->KODE_OBAT ?? $rd->kode_obat ?? '',
                            'NAMA' => $rd->NAMA ?? $rd->nama ?? '',
                            'DOSIS' => $rd->DOSIS ?? $rd->dosis ?? '',
                            'AKTIF' => '1',
                            'MODIBY' => $userId,
                            'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        ]);
                    }

                    DB::table('rs.RS_ANTRI_RESEP_DETAIL')->insert([
                        'RESEP_ID' => $targetTrxId,
                        'KDOBAT' => $newRacikId,
                        'NAMA' => $row->NAMA ?? $row->nama ?? '',
                        'JUMLAH' => $row->JUMLAH ?? $row->jumlah ?? '',
                        'ATURAN_PAKAI' => $row->ATURAN_PAKAI ?? $row->aturan_pakai ?? '',
                        'CATATAN' => $row->CATATAN ?? $row->catatan ?? '',
                        'DESKRIPSI' => $deskripsi,
                        'RAWAT' => strtoupper($perawatan) === 'RI' ? 'RI' : 'RJ',
                        'DR_ID' => $drId,
                        'POLI_ID' => $poliId,
                        'JENIS_OBAT' => '1',
                        'NO_RACIK' => $noRacik,
                        'SNO' => $sno,
                        'TIPE_RACIK' => $row->TIPE_RACIK ?? $row->tipe_racik ?? '',
                        'AKTIF' => '1',
                        'MODIBY' => $userId,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'IDANTRI' => $idAntri,
                    ]);
                } else {
                    DB::table('rs.RS_ANTRI_RESEP_DETAIL')->insert([
                        'RESEP_ID' => $targetTrxId,
                        'KDOBAT' => $kodeItem,
                        'NAMA' => $row->NAMA ?? $row->nama ?? '',
                        'JUMLAH' => $row->JUMLAH ?? $row->jumlah ?? '',
                        'ATURAN_PAKAI' => $row->ATURAN_PAKAI ?? $row->aturan_pakai ?? '',
                        'CATATAN' => $row->CATATAN ?? $row->catatan ?? '',
                        'DESKRIPSI' => $deskripsi,
                        'RAWAT' => strtoupper($perawatan) === 'RI' ? 'RI' : 'RJ',
                        'DR_ID' => $drId,
                        'POLI_ID' => $poliId,
                        'JENIS_OBAT' => '0',
                        'AKTIF' => '1',
                        'MODIBY' => $userId,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'IDANTRI' => $idAntri,
                    ]);
                }

                $copiedCount++;
            }

            $resepText = $this->syncAntriResepSummary($targetTrxId, $pasienId, $drId, $userId, $namaPoli, $perawatan);

            return [
                'trx_id' => $targetTrxId,
                'copied_count' => $copiedCount,
                'resep_text' => $resepText,
            ];
        });
        */

        throw new InvalidArgumentException(self::RESEP_DETAIL_UNAVAILABLE);
    }

    private function ensureAntriResepHeader(
        string $trxId,
        string $pasienId,
        string $drId,
        string $userId,
        string $namaPoli,
        string $perawatan
    ): int {
        $existing = DB::table('rs.RS_ANTRI_RESEP')
            ->select(['IDANTRI'])
            ->where('RESEP_ID', $trxId)
            ->first();

        if ($existing !== null) {
            return (int) ($existing->IDANTRI ?? $existing->idantri);
        }

        $ket = (strtoupper($perawatan) === 'RI' ? 'RANAP - ' : 'RAJAL - ').$namaPoli;

        return (int) DB::table('rs.RS_ANTRI_RESEP')->insertGetId([
            'RESEP_ID' => $trxId,
            'RESEP' => '',
            'RESEP_FIX' => '',
            'DOKTER_ID' => $drId,
            'MODIBY' => $userId,
            'MODIDATE' => now()->format('Y-m-d H:i:s'),
            'KET' => $ket,
            'PASIEN_ID' => $pasienId,
            'APPROVED' => 0,
        ], 'IDANTRI');
    }

    private function syncAntriResepSummary(
        string $trxId,
        string $pasienId,
        string $drId,
        string $userId,
        string $namaPoli,
        string $perawatan,
        ?bool $isIter = null,
        ?string $fallbackResepText = null
    ): string {
        /*
        $descriptions = DB::table('rs.RS_ANTRI_RESEP_DETAIL')
            ->select(['DESKRIPSI'])
            ->where('RESEP_ID', $trxId)
            ->where(function ($q): void {
                $q->whereNull('AKTIF')->orWhere('AKTIF', '1');
            })
            ->orderByDesc('ID')
            ->get()
            ->map(fn (object $row): string => trim((string) ($row->DESKRIPSI ?? $row->deskripsi ?? '')))
            ->filter(fn (string $v): bool => $v !== '')
            ->all();

        $resepText = $descriptions !== []
            ? implode("\r\n", $descriptions)
            : trim((string) ($fallbackResepText ?? ''));
        */
        $resepText = trim((string) ($fallbackResepText ?? ''));
        $ket = (strtoupper($perawatan) === 'RI' ? 'RANAP - ' : 'RAJAL - ').$namaPoli;

        $exists = DB::table('rs.RS_ANTRI_RESEP')
            ->where('RESEP_ID', $trxId)
            ->exists();

        $updateData = [
            'PASIEN_ID' => $pasienId,
            'APPROVED' => 0,
            'RESEP_FIX' => $resepText,
            'RESEP' => $resepText,
            'DOKTER_ID' => $drId,
            'MODIBY' => $userId,
            'MODIDATE' => now()->format('Y-m-d H:i:s'),
        ];

        if ($isIter !== null) {
            $updateData['ITER'] = $isIter ? '1' : '0';
        }

        if ($exists) {
            DB::table('rs.RS_ANTRI_RESEP')->where('RESEP_ID', $trxId)->update($updateData);
        } elseif ($resepText !== '') {
            DB::table('rs.RS_ANTRI_RESEP')->insert([
                'RESEP_ID' => $trxId,
                'KET' => $ket,
                ...$updateData,
            ]);
        }

        return $resepText;
    }

    // TINDAKAN BILLING
    public function getTindakan(string $trxId, string $perawatan = 'RJ'): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $isRajal = strtoupper($perawatan) === 'RJ';
        $table = $isRajal ? 'rs.RS_MEDIS_TINDAKAN as P' : 'rs.RS_OPNAME_TINDAKAN as P';
        $fkCol = $isRajal ? 'P.MEDIS_ID' : 'P.OPNAME_ID';

        $rows = DB::table($table)
            ->leftJoin('rs.RS_TINDAKAN as Q', 'P.TINDAKAN_ID', '=', 'Q.TINDAKAN_ID')
            ->leftJoin('rs.RS_OPERASI as R', 'P.OPERASI_ID', '=', 'R.OPERASI_ID')
            ->leftJoin('rs.RS_PERSALINAN as S', 'P.PERSALINAN_ID', '=', 'S.PERSALINAN_ID')
            ->select([
                'P.TINDAKAN_ID',
                'P.OPERASI_ID',
                'P.PERSALINAN_ID',
                'Q.NAME as TINDAKAN_NAME',
                'R.NAME as OPERASI_NAME',
                'S.NAME as PERSALINAN_NAME',
                'P.SEQ_NO',
                'P.NOTE',
                'P.TINDAKAN_MODE',
                'P.HARGA',
                'P.DATE_TIME',
            ])
            ->where($fkCol, $trxId)
            ->orderByDesc('P.DATE_TIME')
            ->get();

        $items = $rows->map(function (object $row): array {
            $kode = trim((string) (
                $row->TINDAKAN_ID ?? $row->tindakan_id
                ?? $row->OPERASI_ID ?? $row->operasi_id
                ?? $row->PERSALINAN_ID ?? $row->persalinan_id
                ?? ''
            ));
            $nama = trim((string) (
                $row->TINDAKAN_NAME ?? $row->tindakan_name
                ?? $row->OPERASI_NAME ?? $row->operasi_name
                ?? $row->PERSALINAN_NAME ?? $row->persalinan_name
                ?? ''
            ));
            $modeVal = (string) ($row->TINDAKAN_MODE ?? $row->tindakan_mode ?? '0');

            return [
                'seq_no' => (int) ($row->SEQ_NO ?? $row->seq_no ?? 0),
                'kode_tindakan' => $kode,
                'nama_tindakan' => $nama,
                'mode' => $modeVal === '1' ? 'Cito' : 'Reguler',
                'keterangan' => trim((string) ($row->NOTE ?? $row->note ?? '')),
                'harga' => (float) ($row->HARGA ?? $row->harga ?? 0),
            ];
        })->all();

        return [
            'trx_id' => $trxId,
            'items' => $items,
        ];
    }

    public function searchTindakanMaster(string $query, int $mode = 0): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }

        return DB::table('rs.RS_TINDAKAN')
            ->select(['TINDAKAN_ID', 'NAME', 'TINDAKAN_MODE'])
            ->where(function ($builder) use ($q, $mode): void {
                $builder->where(function ($sub) use ($q, $mode): void {
                    $sub->where('TINDAKAN_MODE', $mode)
                        ->where('NAME', 'like', "%{$q}%");
                })->orWhere(function ($sub) use ($q): void {
                    $sub->where('TINDAKAN_MODE', 0)
                        ->where('TINDAKAN_ID', 'like', "%{$q}%");
                });
            })
            ->orderBy('NAME')
            ->limit(100)
            ->get()
            ->map(fn (object $row): array => [
                'kode_tindakan' => trim((string) ($row->TINDAKAN_ID ?? $row->tindakan_id ?? '')),
                'nama_tindakan' => trim((string) ($row->NAME ?? $row->name ?? '')),
                'mode' => (int) ($row->TINDAKAN_MODE ?? $row->tindakan_mode ?? 0) === 1 ? 'Cito' : 'Reguler',
            ])
            ->all();
    }

    public function saveTindakan(
        string $trxId,
        string $drId,
        string $userId,
        string $perawatan,
        array $payload
    ): array {
        $trxId = trim($trxId);
        $kodeTindakan = trim((string) ($payload['kode_tindakan'] ?? ''));

        if ($trxId === '' || $kodeTindakan === '') {
            throw new InvalidArgumentException('TRX_ID dan kode tindakan wajib diisi.');
        }

        $isRajal = strtoupper($perawatan) === 'RJ';
        $table = $isRajal ? 'rs.RS_MEDIS_TINDAKAN' : 'rs.RS_OPNAME_TINDAKAN';
        $fkCol = $isRajal ? 'MEDIS_ID' : 'OPNAME_ID';
        $modeStr = strtolower(trim((string) ($payload['mode'] ?? 'reguler')));
        $tindakanMode = ($modeStr === 'cito' || $modeStr === '1') ? '1' : '0';
        $note = trim((string) ($payload['keterangan'] ?? ''));
        $harga = (float) ($payload['harga'] ?? 0);
        $dtDate = now()->format('Y-m-d H:i:s');

        return DB::transaction(function () use (
            $table, $fkCol, $trxId, $kodeTindakan, $drId, $userId, $dtDate, $note, $tindakanMode, $harga
        ): array {
            $maxSeq = (int) DB::table($table)->where($fkCol, $trxId)->max('SEQ_NO');
            $seqNo = $maxSeq + 1;

            DB::table($table)->insert([
                $fkCol => $trxId,
                'SEQ_NO' => $seqNo,
                'TINDAKAN_ID' => $kodeTindakan,
                'DR_ID' => $drId,
                'DATE_TIME' => $dtDate,
                'NOTE' => $note,
                'PERAWAT_ID' => null,
                'TINDAKAN_MODE' => $tindakanMode,
                'HARGA' => $harga,
                'BILL_TYPE' => '1',
                'MODIBY' => $userId,
                'MODIDATE' => now()->format('Y-m-d H:i:s'),
            ]);

            return [
                'trx_id' => $trxId,
                'seq_no' => $seqNo,
                'kode_tindakan' => $kodeTindakan,
                'mode' => $tindakanMode === '1' ? 'Cito' : 'Reguler',
                'keterangan' => $note,
            ];
        });
    }

    public function updateTindakanNote(
        string $trxId,
        string $tindakanId,
        string $note,
        ?int $seqNo = null,
        string $perawatan = 'RJ'
    ): array {
        $trxId = trim($trxId);
        $tindakanId = trim($tindakanId);

        if ($trxId === '' || $tindakanId === '') {
            throw new InvalidArgumentException('TRX_ID dan kode tindakan wajib diisi.');
        }

        $isRajal = strtoupper($perawatan) === 'RJ';
        $table = $isRajal ? 'rs.RS_MEDIS_TINDAKAN' : 'rs.RS_OPNAME_TINDAKAN';
        $fkCol = $isRajal ? 'MEDIS_ID' : 'OPNAME_ID';

        $affected = DB::table($table)
            ->where($fkCol, $trxId)
            ->where('TINDAKAN_ID', $tindakanId)
            ->when($seqNo !== null, fn ($q) => $q->where('SEQ_NO', $seqNo))
            ->update(['NOTE' => $note]);

        return [
            'trx_id' => $trxId,
            'kode_tindakan' => $tindakanId,
            'affected_rows' => $affected,
        ];
    }

    public function deleteTindakan(
        string $trxId,
        string $tindakanId,
        ?int $seqNo = null,
        string $perawatan = 'RJ'
    ): array {
        $trxId = trim($trxId);
        $tindakanId = trim($tindakanId);

        if ($trxId === '' || $tindakanId === '') {
            throw new InvalidArgumentException('TRX_ID dan kode tindakan wajib diisi.');
        }

        $isRajal = strtoupper($perawatan) === 'RJ';
        $table = $isRajal ? 'rs.RS_MEDIS_TINDAKAN' : 'rs.RS_OPNAME_TINDAKAN';
        $fkCol = $isRajal ? 'MEDIS_ID' : 'OPNAME_ID';

        $affected = DB::table($table)
            ->where($fkCol, $trxId)
            ->where('TINDAKAN_ID', $tindakanId)
            ->when($seqNo !== null, fn ($q) => $q->where('SEQ_NO', $seqNo))
            ->delete();

        return [
            'trx_id' => $trxId,
            'kode_tindakan' => $tindakanId,
            'deleted' => $affected > 0,
        ];
    }

    // TATA LAKSANA, KFR, CATATAN PENTING & STATUS
    public function getTataLaksanaAndStatus(string $trxId, string $pasienId, string $drId): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $periksa = DB::table('rs.RS_PERIKSA')
            ->select([
                'PREVENTIF',
                'PROMOTIF',
                'REHABILITATIF',
                'KURATIF',
                'PENUNJANG',
                'PLANING',
                'DAFTAR_KEBUTUHAN',
                'INTERVENSI_SPIRITUAL',
                'KET_INT_SPIRITUAL',
                'KET_PULANG',
                'KET_PULANG_DETAIL',
                'EDUKASI_KEPADA',
                'NAMA_KELUARGA',
                'HUBUNGAN_KELUARGA',
                'ALASAN_EDUKASI',
                'REHAB_ANJURAN',
                'REHAB_EVALUASI',
                'REHAB_SUSPEK_PENYAKIT_KERJA',
                'REHAB_FREKUENSI_TINDAKAN_SIKLUS',
                'REHAB_TINDAKAN',
                'JENIS_KEWASPADAAN',
                'TINGKAT_PENULARAN',
                'RUANG_ISOLASI',
                'CATATAN_PENTING',
            ])
            ->where('TRX_ID', $trxId)
            ->first();

        $terapi = DB::table('rs.RS_TEMP_TERAPI')
            ->select(['FT', 'OT', 'TW'])
            ->where('TRX_ID', $trxId)
            ->first();

        $medis = DB::table('rs.RS_PASIEN_MEDIS')
            ->select(['STATUS_KASUS', 'STATUS_KRONIS_AKUT', 'PRMRJ', 'POLI_ID'])
            ->where('MEDIS_ID', $trxId)
            ->first();

        $catatanMedis = null;
        if (trim($pasienId) !== '' && trim($drId) !== '') {
            $catatanMedis = DB::table('rs.RS_CATATAN_MEDIS_PASIEN')
                ->select(['CATATAN'])
                ->where('PASIEN_ID', $pasienId)
                ->where('DOKTER_ID', $drId)
                ->where('STATUS', 1)
                ->orderByDesc('ID')
                ->first();
        }

        $kuratifRaw = (string) ($periksa->KURATIF ?? $periksa->kuratif ?? '');
        $kuratifTambahan = '';
        if ($kuratifRaw !== '' && str_contains($kuratifRaw, '|')) {
            $kuratifTambahan = trim(explode(' | ', $kuratifRaw, 2)[0]);
        }

        $kewaspadaanRaw = trim((string) ($periksa->JENIS_KEWASPADAAN ?? $periksa->jenis_kewaspadaan ?? ''));
        $kewaspadaan = $kewaspadaanRaw !== '' ? array_values(array_filter(explode('|', $kewaspadaanRaw))) : [];

        $tingkatPenularanRaw = strtolower(trim((string) ($periksa->TINGKAT_PENULARAN ?? $periksa->tingkat_penularan ?? '')));
        $tingkatPenularan = match ($tingkatPenularanRaw) {
            'menular' => 'menular',
            'mudah menular' => 'mudah-menular',
            default => 'tidak-menular',
        };

        $ruangIsolasiRaw = strtolower(trim((string) ($periksa->RUANG_ISOLASI ?? $periksa->ruang_isolasi ?? '')));
        $ruangIsolasi = $ruangIsolasiRaw === 'ya' ? 'ya' : 'tidak';

        $sifatPenyakitRaw = $medis->STATUS_KRONIS_AKUT ?? $medis->status_kronis_akut ?? null;
        $sifatPenyakit = ((int) $sifatPenyakitRaw === 0) ? 'kronis' : 'akut';

        $statusKasusRaw = $medis->STATUS_KASUS ?? $medis->status_kasus ?? null;
        $statusKasus = ((int) $statusKasusRaw === 1) ? 'lama' : 'baru';

        $edukasiRaw = strtolower(trim((string) ($periksa->EDUKASI_KEPADA ?? $periksa->edukasi_kepada ?? 'pasien')));
        $edukasiKepada = in_array($edukasiRaw, ['pasien', 'keluarga', 'tidak'], true) ? $edukasiRaw : 'pasien';

        $suspekRaw = trim((string) ($periksa->REHAB_SUSPEK_PENYAKIT_KERJA ?? $periksa->rehab_suspek_penyakit_kerja ?? 'Tidak'));
        $rehabSuspek = strtolower($suspekRaw) === 'ya' ? 'Ya' : 'Tidak';

        $catatanPenting = trim((string) (
            $catatanMedis->CATATAN ?? $catatanMedis->catatan
            ?? $periksa->CATATAN_PENTING ?? $periksa->catatan_penting
            ?? ''
        ));

        return [
            'trx_id' => $trxId,
            'preventif' => (string) ($periksa->PREVENTIF ?? $periksa->preventif ?? ''),
            'promotif' => (string) ($periksa->PROMOTIF ?? $periksa->promotif ?? ''),
            'rehabilitatif' => (string) ($periksa->REHABILITATIF ?? $periksa->rehabilitatif ?? ''),
            'kuratif_tambahan' => $kuratifTambahan,
            'rencana_penunjang' => (string) ($periksa->PENUNJANG ?? $periksa->penunjang ?? ''),
            'intervensi_spiritual' => (string) ($periksa->INTERVENSI_SPIRITUAL ?? $periksa->intervensi_spiritual ?? ''),
            'ket_int_spiritual' => (string) ($periksa->KET_INT_SPIRITUAL ?? $periksa->ket_int_spiritual ?? ''),
            'ket_pulang' => (string) ($periksa->KET_PULANG ?? $periksa->ket_pulang ?? ''),
            'ket_pulang_detail' => (string) ($periksa->KET_PULANG_DETAIL ?? $periksa->ket_pulang_detail ?? ''),
            'edukasi_kepada' => $edukasiKepada,
            'nama_keluarga' => (string) ($periksa->NAMA_KELUARGA ?? $periksa->nama_keluarga ?? ''),
            'hubungan_keluarga' => (string) ($periksa->HUBUNGAN_KELUARGA ?? $periksa->hubungan_keluarga ?? ''),
            'alasan_edukasi' => (string) ($periksa->ALASAN_EDUKASI ?? $periksa->alasan_edukasi ?? ''),
            'terapi_ft' => (int) ($terapi->FT ?? $terapi->ft ?? 0) === 1,
            'terapi_ot' => (int) ($terapi->OT ?? $terapi->ot ?? 0) === 1,
            'terapi_tw' => (int) ($terapi->TW ?? $terapi->tw ?? 0) === 1,
            'rehab_anjuran' => (string) ($periksa->REHAB_ANJURAN ?? $periksa->rehab_anjuran ?? ''),
            'rehab_evaluasi' => (string) ($periksa->REHAB_EVALUASI ?? $periksa->rehab_evaluasi ?? ''),
            'rehab_suspek_penyakit_kerja' => $rehabSuspek,
            'rehab_frekuensi' => (string) ($periksa->REHAB_FREKUENSI_TINDAKAN_SIKLUS ?? $periksa->rehab_frekuensi_tindakan_siklus ?? ''),
            'rehab_tindakan' => (string) ($periksa->REHAB_TINDAKAN ?? $periksa->rehab_tindakan ?? ''),
            'catatan_penting' => $catatanPenting,
            'status_kasus' => $statusKasus,
            'sifat_penyakit' => $sifatPenyakit,
            'is_prmrj' => (string) ($medis->PRMRJ ?? $medis->prmrj ?? '0') === '1',
            'kewaspadaan' => $kewaspadaan,
            'tingkat_penularan' => $tingkatPenularan,
            'ruang_isolasi' => $ruangIsolasi,
        ];
    }

    // HISTORI KUNJUNGAN & RESEP
    public function getHistoriKunjungan(string $pasienId, string $drId = ''): array
    {
        $pasienId = trim($pasienId);
        if ($pasienId === '') {
            throw new InvalidArgumentException('PASIEN_ID tidak boleh kosong.');
        }

        return DB::table('rs.RS_PASIEN_MEDIS as A')
            ->leftJoin('rs.RS_DOKTER as D', 'D.DR_ID', '=', 'A.DR_ID')
            ->leftJoin('rs.RS_POLIKLINIK as P', 'P.POLI_ID', '=', 'A.POLI_ID')
            ->select([
                'A.MEDIS_ID as trx_id',
                'A.DATETIME_MEDIS as datetime_medis',
                'D.NAME as nama_dokter',
                'P.NAME as nama_poli',
            ])
            ->where('A.PASIEN_ID', $pasienId)
            ->when(trim($drId) !== '', fn ($q) => $q->where('A.DR_ID', trim($drId)))
            ->orderByDesc('A.DATETIME_MEDIS')
            ->limit(25)
            ->get()
            ->map(fn (object $row): array => [
                'trx_id' => trim((string) ($row->trx_id ?? '')),
                'tanggal' => (string) ($row->datetime_medis ?? ''),
                'nama_dokter' => trim((string) ($row->nama_dokter ?? '')),
                'nama_poli' => trim((string) ($row->nama_poli ?? '')),
            ])
            ->all();
    }

    public function lihatResepHistori(string $trxId): array
    {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $antri = DB::table('rs.RS_ANTRI_RESEP')
            ->select(['RESEP'])
            ->where('RESEP_ID', $trxId)
            ->first();

        $resepText = trim((string) ($antri->RESEP ?? $antri->resep ?? ''));

        if ($resepText === '') {
            $notes = DB::table('rs.RS_RESEP')
                ->select(['NOTE'])
                ->where('MEDIS_ID', $trxId)
                ->get()
                ->map(fn (object $row): string => trim((string) ($row->NOTE ?? $row->note ?? '')))
                ->filter()
                ->all();

            $resepText = $notes !== [] ? implode("\r\n", $notes) : 'Tidak Ada Resep';
        }

        return [
            'trx_id' => $trxId,
            'resep' => $resepText,
        ];
    }

    // MASTER SUBMIT (cmdGantipasien_Click + isiPeriksa + simpanCPPT + SimpanResep)
    public function submitPemeriksaan(
        string $trxId,
        string $pasienId,
        string $drId,
        string $userId,
        string $perawatan,
        array $payload
    ): array {
        $trxId = trim($trxId);
        if ($trxId === '') {
            throw new InvalidArgumentException('TRX_ID tidak boleh kosong.');
        }

        $rps = trim((string) ($payload['rps'] ?? ''));
        if (mb_strlen($rps) < 10) {
            throw new InvalidArgumentException('Deskripsi Riwayat Penyakit Sekarang (RPS) mohon lebih detail (minimal 10 karakter).');
        }

        $fields = self::DEFAULT_ANAMNESA_FIELDS;
        $anamnesa = [];
        foreach ($fields as $key => [$label, $default]) {
            $anamnesa[$key] = $this->entryPemeriksaanHelper->formatAnamnesaField($payload, $key, $label, $default);
        }

        $subjAkhir = implode('', array_intersect_key(
            $anamnesa,
            array_flip(['keluhan_utama', 'rps', 'rpd', 'rpk', 'informasi_lain'])
        ));
        $objAkhir = implode('', array_intersect_key(
            $anamnesa,
            array_flip([
                'kepala', 'leher', 'thorax', 'cor', 'pulmo', 'abdomen', 'ekstremitas',
                'status_lokalis', 'pemeriksaan_lain', 'status_mental',
            ])
        ));

        $tensi = trim((string) ($payload['tensi'] ?? ''));
        $nadi = trim((string) ($payload['nadi'] ?? ''));
        $resp = trim((string) ($payload['resp'] ?? ''));
        $suhu = trim((string) ($payload['suhu'] ?? ''));
        $spo2 = trim((string) ($payload['spo2'] ?? ''));
        $nyeri = trim((string) ($payload['nyeri'] ?? ''));
        $bb = trim((string) ($payload['bb'] ?? ''));
        $tb = trim((string) ($payload['tb'] ?? ''));
        $lk = trim((string) ($payload['lk'] ?? ''));
        $keadaanUmum = trim((string) ($payload['keadaan_umum'] ?? ''));
        $kesadaran = trim((string) ($payload['kesadaran'] ?? ''));

        $preventif = trim((string) ($payload['preventif'] ?? ''));
        $promotif = trim((string) ($payload['promotif'] ?? ''));
        $rehabilitatif = trim((string) ($payload['rehabilitatif'] ?? ''));
        $kuratifTambahan = trim((string) ($payload['kuratif_tambahan'] ?? ''));
        $resepText = trim((string) ($payload['resep_text'] ?? ''));
        $rencanaPenunjang = trim((string) ($payload['rencana_penunjang'] ?? ''));

        $sKuratif = $kuratifTambahan !== '' ? "{$kuratifTambahan} | {$resepText}" : $resepText;
        $planText = "Daftar Kebutuhan Pasien: \r\n"
            ."Preventif :\r\n{$preventif}\r\n"
            ."Promotif :\r\n{$promotif}\r\n"
            ."Rehabilitatif : \r\n{$rehabilitatif}\r\n"
            ."Kuratif : \r\n{$sKuratif}\r\n"
            .$rencanaPenunjang;

        $daftarKebutuhan = "Daftar Kebutuhan Pasien: \r\n"
            ."Preventif:\r\n{$preventif}\r\n"
            ."Promotif:\r\n{$promotif}\r\n"
            ."Rehabilitatif:\r\n{$rehabilitatif}\r\n";

        $tolakUkur = trim((string) ($payload['tolak_ukur'] ?? ''));
        $catatanPenting = trim((string) ($payload['catatan_penting'] ?? ''));

        $kewaspadaanArr = is_array($payload['kewaspadaan'] ?? null) ? $payload['kewaspadaan'] : [];
        $rip = implode('|', array_filter(array_map('trim', $kewaspadaanArr)));

        $tingkatPenularan = match ((string) ($payload['tingkat_penularan'] ?? 'tidak-menular')) {
            'menular' => 'menular',
            'mudah-menular' => 'mudah menular',
            default => 'tidak menular',
        };
        $ruangIsolasi = ((string) ($payload['ruang_isolasi'] ?? 'tidak')) === 'ya' ? 'ya' : 'tidak';
        $edukasiKepadaRaw = (string) ($payload['edukasi_kepada'] ?? 'pasien');
        $edukasiKepada = in_array($edukasiKepadaRaw, ['pasien', 'keluarga', 'tidak'], true)
            ? $edukasiKepadaRaw
            : 'pasien';

        $rehabSuspek = ((string) ($payload['rehab_suspek_penyakit_kerja'] ?? 'Tidak')) === 'Ya' ? 'Ya' : 'Tidak';
        $terapiFt = ! empty($payload['terapi_ft']) ? 1 : 0;
        $terapiOt = ! empty($payload['terapi_ot']) ? 1 : 0;
        $terapiTw = ! empty($payload['terapi_tw']) ? 1 : 0;
        $isPrmrj = ! empty($payload['is_prmrj']);
        $sendToCppt = ! empty($payload['send_to_cppt']);
        $statusKasus = ((string) ($payload['status_kasus'] ?? 'baru')) === 'lama' ? 1 : 0;
        $sifatPenyakit = ((string) ($payload['sifat_penyakit'] ?? 'akut')) === 'kronis' ? 0 : 1;
        $namaPoli = trim((string) ($payload['nama_poli'] ?? ''));
        $noRm = trim((string) ($payload['no_rm'] ?? $pasienId));
        $namaDokter = trim((string) ($payload['nama_dokter'] ?? ''));

        return DB::transaction(function () use (
            $trxId, $pasienId, $drId, $userId, $perawatan,
            $anamnesa, $subjAkhir, $objAkhir,
            $tensi, $nadi, $resp, $suhu, $spo2, $nyeri, $bb, $tb, $lk, $keadaanUmum, $kesadaran,
            $preventif, $promotif, $rehabilitatif, $sKuratif, $rencanaPenunjang, $planText, $daftarKebutuhan,
            $tolakUkur, $catatanPenting, $rip, $tingkatPenularan, $ruangIsolasi, $edukasiKepada,
            $rehabSuspek, $terapiFt, $terapiOt, $terapiTw, $isPrmrj, $sendToCppt,
            $statusKasus, $sifatPenyakit, $resepText, $namaPoli, $noRm, $namaDokter, $payload
        ): array {
            $diagnosaRows = DB::table('rs.RS_DIAGNOSA_DOKTER')
                ->select(['DIAGNOSA'])
                ->where('DIAGNOSA_ID', $trxId)
                ->where('ACTIVE', 1)
                ->orderByDesc('PS')
                ->orderBy('SEQ_NO')
                ->get()
                ->map(fn (object $row): string => trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? '')))
                ->all();

            $assText = 'Diagnosa dokter: ';
            foreach ($diagnosaRows as $dx) {
                $assText .= "\r\n\t° ".trim((string) $dx);
            }

            $masalahRows = DB::table('rs.RS_PERMASALAHAN_MEDIS_PASIEN')
                ->select(['NAMA_MASALAH'])
                ->where('MEDIS_ID', $trxId)
                ->orderBy('ID')
                ->get()
                ->map(fn (object $row): string => trim((string) ($row->NAMA_MASALAH ?? $row->nama_masalah ?? '')))
                ->all();
            $masalahText = implode("\r\n", array_map(fn ($m): string => "\t° ".trim((string) $m), $masalahRows));

            $sNote = "- Subyektif\t: {$subjAkhir}\r\n"
                ."- Obyektif\t: {$objAkhir}\r\n"
                ."  * Vital Signs\t: \r\n"
                ."\tTD\t: {$tensi} mmHg \r\n"
                ."\tN\t: {$nadi} x/menit \r\n"
                ."\tRR\t: {$resp} x/menit \r\n"
                ."\tS\t: {$suhu} °C \r\n"
                ."\tNyeri\t: {$nyeri}\r\n"
                ."\tBB\t: {$bb} KG\r\n"
                ."\tTB\t: {$tb} CM\r\n"
                ."\tLK\t: {$lk} CM\r\n"
                ."- Assesment\t: \r\n\t{$assText}\r\n"
                ."- Planing/ Terapi\t: {$planText}\r\n"
                ."- Permasalahan Medis\t: {$masalahText}\r\n"
                ."- {$daftarKebutuhan}\r\n"
                ."- Sasaran\t: {$tolakUkur}\r\n"
                ."- Catatan Penting\t: {$catatanPenting}";

            $ketAss = DB::table('rs.RS_ASS_RAWAT_JALAN')->where('TRX_ID', $trxId)->exists() ? 1 : 0;

            $periksaData = [
                'PEMERIKSAAN' => $sNote,
                'DT_PERIKSA' => now()->format('Y-m-d H:i:s'),
                'DR_ID' => $drId,
                'SUBYEKTIF' => $subjAkhir,
                'OBYEKTIF' => $objAkhir,
                'ASSESMENT' => $assText,
                'PLANING' => $planText,
                'TENSI' => $tensi,
                'SUHU' => $suhu,
                'NADI' => $nadi,
                'RESP' => $resp,
                'BB' => $bb,
                'TB' => $tb,
                'NYERI' => $nyeri,
                'LK' => $lk,
                'SPO2' => $spo2,
                'TOLAK_UKUR' => $tolakUkur,
                'MASALAH_MEDIS' => $masalahText,
                'INTERVENSI_SPIRITUAL' => trim((string) ($payload['intervensi_spiritual'] ?? '')),
                'KET_INT_SPIRITUAL' => trim((string) ($payload['ket_int_spiritual'] ?? '')),
                'KET_PULANG' => trim((string) ($payload['ket_pulang'] ?? '')),
                'KET_PULANG_DETAIL' => trim((string) ($payload['ket_pulang_detail'] ?? '')),
                'JENIS_KEWASPADAAN' => $rip,
                'TINGKAT_PENULARAN' => $tingkatPenularan,
                'RUANG_ISOLASI' => $ruangIsolasi,
                'STATUS_ASSESMEN' => $ketAss,
                'DAFTAR_KEBUTUHAN' => $daftarKebutuhan,
                'EDUKASI_KEPADA' => $edukasiKepada,
                'NAMA_KELUARGA' => trim((string) ($payload['nama_keluarga'] ?? '')),
                'HUBUNGAN_KELUARGA' => trim((string) ($payload['hubungan_keluarga'] ?? '')),
                'ALASAN_EDUKASI' => trim((string) ($payload['alasan_edukasi'] ?? '')),
                'KELUHAN_UTAMA' => $anamnesa['keluhan_utama'],
                'RPS' => $anamnesa['rps'],
                'RPD' => $anamnesa['rpd'],
                'RPK' => $anamnesa['rpk'],
                'INFORMASI_LAIN' => $anamnesa['informasi_lain'],
                'PF_KEPALA' => $anamnesa['kepala'],
                'PF_LEHER' => $anamnesa['leher'],
                'PF_COR' => $anamnesa['cor'],
                'PF_PULMO' => $anamnesa['pulmo'],
                'PF_ABDOMEN' => $anamnesa['abdomen'],
                'PF_EKSTREMIS' => $anamnesa['ekstremitas'],
                'PF_STATUS_LOKALIS' => $anamnesa['status_lokalis'],
                'PF_STATUS_MENTAL' => $anamnesa['status_mental'],
                'PF_PEM_LAIN' => $anamnesa['pemeriksaan_lain'],
                'PF_THORAX' => $anamnesa['thorax'],
                'KEADAAN_UMUM' => $keadaanUmum,
                'KESADARAN' => $kesadaran,
                'REHAB_ANJURAN' => trim((string) ($payload['rehab_anjuran'] ?? '')),
                'REHAB_EVALUASI' => trim((string) ($payload['rehab_evaluasi'] ?? '')),
                'REHAB_SUSPEK_PENYAKIT_KERJA' => $rehabSuspek,
                'REHAB_FREKUENSI_TINDAKAN_SIKLUS' => trim((string) ($payload['rehab_frekuensi'] ?? '')),
                'REHAB_TINDAKAN' => trim((string) ($payload['rehab_tindakan'] ?? '')),
                'CATATAN_PENTING' => $catatanPenting,
                'PREVENTIF' => $preventif,
                'PROMOTIF' => $promotif,
                'REHABILITATIF' => $rehabilitatif,
                'KURATIF' => $sKuratif,
                'PENUNJANG' => $rencanaPenunjang,
            ];

            $existsPeriksa = DB::table('rs.RS_PERIKSA')->where('TRX_ID', $trxId)->exists();
            if ($existsPeriksa) {
                DB::table('rs.RS_PERIKSA')->where('TRX_ID', $trxId)->update($periksaData);
            } else {
                DB::table('rs.RS_PERIKSA')->insert(['TRX_ID' => $trxId, 'SEQ' => 1, ...$periksaData]);
            }

            // Update RS_PASIEN_MEDIS (Vital Sign + Status Kasus + Sifat Penyakit + PRMRJ)
            DB::table('rs.RS_PASIEN_MEDIS')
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
                    'STATUS_KASUS' => $statusKasus,
                    'STATUS_KRONIS_AKUT' => $sifatPenyakit,
                    'PRMRJ' => $isPrmrj ? '1' : '0',
                ]);

            // Update RS_PASIEN (Alergi & PRMRJ)
            if (trim($pasienId) !== '') {
                $pasienUpdates = [];
                if (array_key_exists('alergi', $payload)) {
                    $pasienUpdates['ALERGI'] = trim((string) $payload['alergi']);
                }
                if ($isPrmrj) {
                    $pasienUpdates['PRMRJ'] = '1';
                }
                if ($pasienUpdates !== []) {
                    DB::table('rs.RS_PASIEN')->where('PASIEN_ID', trim($pasienId))->update($pasienUpdates);
                    $this->forgetBannerCache(trim($pasienId), $trxId);
                }
            }

            // Update RS_TEMP_TERAPI
            if ($terapiFt === 1 || $terapiOt === 1 || $terapiTw === 1) {
                $existsTerapi = DB::table('rs.RS_TEMP_TERAPI')->where('TRX_ID', $trxId)->exists();
                if ($existsTerapi) {
                    DB::table('rs.RS_TEMP_TERAPI')->where('TRX_ID', $trxId)->update([
                        'FT' => $terapiFt,
                        'OT' => $terapiOt,
                        'TW' => $terapiTw,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'KET' => 'BLM',
                    ]);
                } else {
                    DB::table('rs.RS_TEMP_TERAPI')->insert([
                        'TRX_ID' => $trxId,
                        'FT' => $terapiFt,
                        'OT' => $terapiOt,
                        'TW' => $terapiTw,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'KET' => 'BLM',
                        'KETS' => 'RMD',
                    ]);
                }
            } else {
                DB::table('rs.RS_TEMP_TERAPI')->where('TRX_ID', $trxId)->delete();
            }

            // Update RS_CATATAN_MEDIS_PASIEN jika catatan berubah
            if (trim($pasienId) !== '' && $drId !== '') {
                $activeNote = DB::table('rs.RS_CATATAN_MEDIS_PASIEN')
                    ->where('PASIEN_ID', $pasienId)
                    ->where('DOKTER_ID', $drId)
                    ->where('STATUS', 1)
                    ->value('CATATAN');

                if (trim((string) $activeNote) !== $catatanPenting && $catatanPenting !== '') {
                    DB::table('rs.RS_CATATAN_MEDIS_PASIEN')
                        ->where('PASIEN_ID', $pasienId)
                        ->where('DOKTER_ID', $drId)
                        ->update(['STATUS' => 0]);

                    DB::table('rs.RS_CATATAN_MEDIS_PASIEN')->insert([
                        'PASIEN_ID' => $pasienId,
                        'DOKTER_ID' => $drId,
                        'CATATAN' => $catatanPenting,
                        'STATUS' => 1,
                        'MODIDATE' => now()->format('Y-m-d H:i:s'),
                        'MODIBY' => $userId,
                    ]);
                }
            }

            // Kirim ke CPPT jika dicentang
            if ($sendToCppt) {
                $instruksi = $resepText !== '' ? "{$planText}\r\nResep: \r\n{$resepText}" : $planText;
                DB::table('rs.RS_CPPT')->insert([
                    'OPNAME_ID' => $trxId,
                    'MODIDATE' => now()->format('Y-m-d H:i:s'),
                    'PPA' => $drId,
                    'NAMA' => $namaDokter,
                    'CATATAN' => $sNote,
                    'INSTRUKSI' => $instruksi,
                    'VERIF' => 'BELUM',
                    'STATUS' => 'ACTIVE',
                    'TENSI' => $tensi,
                    'SUHU' => $suhu,
                    'NADI' => $nadi,
                    'RESP' => $resp,
                    'BB' => $bb,
                    'TB' => $tb,
                    'NYERI' => $nyeri,
                    'LK' => $lk,
                    'RESEP' => $resepText,
                    'KESADARAN' => $kesadaran,
                    'TGL_CPPT' => now()->format('Y-m-d H:i:s'),
                    'MODIBY' => $userId,
                    'SUBJEKTIF' => $subjAkhir,
                    'OBJEKTIF' => $objAkhir,
                    'ASESMEN' => $assText,
                    'PLANING' => $planText,
                ]);
            }

            // Simpan Resep jika belum diproses farmasi dan tidak kosong
            if (! $this->isResepProcessed($trxId) && $resepText !== '') {
                $isIter = ! empty($payload['is_iter']);
                $this->syncAntriResepSummary($trxId, $pasienId, $drId, $userId, $namaPoli, $perawatan, $isIter, $resepText);
            }

            // Tracking petugas
            DB::table('rs.RS_TRACKING_PETUGAS')->insert([
                'MEDIS_ID' => $trxId,
                'PETUGAS' => $userId,
                'TGL_KONTAK' => now()->format('Y-m-d H:i:s'),
                'NO_RM' => $noRm,
                'BAGIAN' => strtoupper($perawatan) === 'RI' ? 'RAWAT INAP' : 'RAWAT JALAN',
                'KETERANGAN' => 'PENGISIAN ERM',
            ]);

            return [
                'trx_id' => $trxId,
                'saved' => true,
            ];
        });
    }
}
