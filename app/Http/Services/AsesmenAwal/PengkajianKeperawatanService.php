<?php

namespace App\Http\Services\AsesmenAwal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PengkajianKeperawatanService
{
    public function getDetail(string $pasienId, string $medisId): array
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $periksa = DB::table(DB::raw('RS_PERIKSA WITH (NOLOCK)'))
            ->where('TRX_ID', $cleanMedisId)
            ->select([
                'KELUHAN_UTAMA as keluhan_utama',
                'RPS as rps',
                'RPD as rpd',
                'RPK as rpk',
                'INFORMASI_LAIN as informasi_lain',
                'TENSI as tensi',
                'SUHU as suhu',
                'NADI as nadi',
                'RESP as resp',
                'LK as lk',
                'SPO2 as spo2',
                'BB as bb',
                'TB as tb',
                'KEADAAN_UMUM as keadaan_umum',
                'KESADARAN as kesadaran',
            ])
            ->first();

        $triase = DB::table(DB::raw('RS_TRIASE WITH (NOLOCK)'))
            ->where('MEDIS_ID', $cleanMedisId)
            ->select([
                'KELUHAN_UTAMA as ku_triase',
                'TEKANAN_DARAH as triase_tensi',
                'TEMPERATUR as triase_suhu',
                'NADI as triase_nadi',
                'PERNAPASAN as triase_resp',
                'SATURASI as triase_spo2',
                'BB as triase_bb',
                'TB as triase_tb',
                'KESADARAN as triase_kesadaran',
                'NYERI as triase_nyeri',
                'RESIKO as triase_resiko',
            ])
            ->first();

        $ass = Cache::store('file')->remember(
            "rs_ass_rawat_jalan:{$cleanMedisId}",
            60,
            function () use ($cleanMedisId): ?array {
                $result = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->first();

                return $result ? (array) $result : null;
            }
        );

        $pick = static function ($primary, $fallback): string {
            $val = trim((string) ($primary ?? ''));
            return $val !== '' ? $val : trim((string) ($fallback ?? ''));
        };

        $keluhanPeriksa = $this->stripPrefix((string) ($periksa->keluhan_utama ?? ''), 'Keluhan Utama:');
        $keluhanTriase = $this->stripPrefix((string) ($triase->ku_triase ?? ''), 'Keluhan Utama:');
        $keluhanUtama = $pick($keluhanPeriksa, $keluhanTriase);

        $rps = $this->stripPrefix((string) ($periksa->rps ?? ''), 'Riwayat Penyakit Sekarang:');
        $rpdRaw = $this->stripPrefix((string) ($periksa->rpd ?? ''), 'Riwayat Penyakit Dahulu:');
        $rpkRaw = $this->stripPrefix((string) ($periksa->rpk ?? ''), 'Riwayat Penyakit Keluarga:');
        $informasiLain = $this->stripPrefix((string) ($periksa->informasi_lain ?? ''), 'Informasi Lain:');

        $metodeRaw = strtolower(trim((string) ($ass['METODE_ANAMNESA'] ?? $ass['metode_anamnesa'] ?? '')));
        $metodeAnamnesa = $metodeRaw === 'allo anamnesa' ? 'Allo Anamnesa' : 'Auto Anamnesa';

        $alatRaw = strtolower(trim((string) ($ass['ALAT_BANTU'] ?? $ass['alat_bantu'] ?? '')));
        $alatBantu = match ($alatRaw) {
            'tongkat' => 'Tongkat',
            'kursi roda' => 'Kursi Roda',
            default => 'Tidak',
        };

        $cacatRaw = strtolower(trim((string) ($ass['CACAT_TUBUH'] ?? $ass['cacat_tubuh'] ?? '')));
        $cacatAdl = $cacatRaw === 'ya' ? 'Ada' : 'Tidak';

        return [
            'pasienId' => $cleanId,
            'medisId' => $cleanMedisId,
            'keluhanUtama' => $keluhanUtama,
            'rps' => $rps,
            'rpdList' => $this->parseRiwayatToList($rpdRaw),
            'rpkList' => $this->parseRiwayatToList($rpkRaw),
            'informasiLain' => $informasiLain,
            'metodeAnamnesa' => $metodeAnamnesa,
            'sumberAnamnesa' => trim((string) ($ass['KET_ANAMNESA'] ?? $ass['ket_anamnesa'] ?? '')),
            'alatBantu' => $alatBantu,
            'cacatAdl' => $cacatAdl,
            'cacatAdlKeterangan' => trim((string) ($ass['KET_CACAT_TUBUH'] ?? $ass['ket_cacat_tubuh'] ?? '')),
            'vitalSign' => [
                'tensi' => $pick($periksa->tensi ?? null, $triase->triase_tensi ?? null),
                'suhu' => $pick($periksa->suhu ?? null, $triase->triase_suhu ?? null),
                'nadi' => $pick($periksa->nadi ?? null, $triase->triase_nadi ?? null),
                'resp' => $pick($periksa->resp ?? null, $triase->triase_resp ?? null),
                'lk' => trim((string) ($periksa->lk ?? '')),
                'spo2' => $pick($periksa->spo2 ?? null, $triase->triase_spo2 ?? null),
                'bb' => $pick($periksa->bb ?? null, $triase->triase_bb ?? null),
                'tb' => $pick($periksa->tb ?? null, $triase->triase_tb ?? null),
                'keadaanUmum' => trim((string) ($periksa->keadaan_umum ?? '')),
                'kesadaran' => $pick($periksa->kesadaran ?? null, $triase->triase_kesadaran ?? null),
                'nyeri' => trim((string) ($triase->triase_nyeri ?? '')),
                'resiko' => trim((string) ($triase->triase_resiko ?? '')),
            ],
            'sumberData' => [
                'hasPeriksa' => $periksa !== null,
                'hasTriase' => $triase !== null,
                'hasAss' => $ass !== null,
            ],
        ];
    }

    public function getLatestRiwayat(string $pasienId, string $drId, string $excludeMedisId = ''): array
    {
        $cleanId = trim($pasienId);
        $cleanDrId = trim($drId);
        $cleanExclude = trim($excludeMedisId);

        $query = DB::table(DB::raw('RS_PASIEN_MEDIS as pm WITH (NOLOCK)'))
            ->join(DB::raw('RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->where('pm.PASIEN_ID', $cleanId)
            ->where('pm.STATUS_BAYAR', 1)
            ->where('pm.DR_ID', $cleanDrId)
            ->orderByDesc('pm.DATETIME_MEDIS')
            ->orderByDesc('pm.MEDIS_ID')
            ->select([
                'pm.MEDIS_ID as medis_id',
                'pr.KELUHAN_UTAMA as keluhan_utama',
                'pr.RPS as rps',
                'pr.RPD as rpd',
                'pr.RPK as rpk',
                'pr.INFORMASI_LAIN as informasi_lain',
            ]);

        if ($cleanExclude !== '') {
            $query->where('pm.MEDIS_ID', '!=', $cleanExclude);
        }

        $prev = $query->first();

        if (! $prev) {
            return [
                'medisId' => null,
                'keluhanUtama' => '',
                'rps' => '',
                'rpdList' => [],
                'rpkList' => [],
                'informasiLain' => '',
            ];
        }

        $rpdRaw = $this->stripPrefix((string) ($prev->rpd ?? ''), 'Riwayat Penyakit Dahulu:');
        $rpkRaw = $this->stripPrefix((string) ($prev->rpk ?? ''), 'Riwayat Penyakit Keluarga:');

        return [
            'medisId' => (string) $prev->medis_id,
            'keluhanUtama' => $this->stripPrefix((string) ($prev->keluhan_utama ?? ''), 'Keluhan Utama:'),
            'rps' => $this->stripPrefix((string) ($prev->rps ?? ''), 'Riwayat Penyakit Sekarang:'),
            'rpdList' => $this->parseRiwayatToList($rpdRaw),
            'rpkList' => $this->parseRiwayatToList($rpkRaw),
            'informasiLain' => $this->stripPrefix((string) ($prev->informasi_lain ?? ''), 'Informasi Lain:'),
        ];
    }

    public function getHistory(string $pasienId, string $cursor = '', int $limit = 15): array
    {
        $cleanId = trim($pasienId);
        $cleanCursor = trim($cursor);
        $safeLimit = min(max($limit, 1), 50);

        $query = DB::table(DB::raw('RS_PASIEN_MEDIS as pm WITH (NOLOCK)'))
            ->leftJoin(DB::raw('RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->where('pm.PASIEN_ID', $cleanId)
            ->select([
                'pm.MEDIS_ID as medis_id',
                'pr.DT_PERIKSA as dt_periksa',
                'pr.KELUHAN_UTAMA as keluhan_utama',
                'pr.RPS as rps',
            ])
            ->orderByDesc('pm.MEDIS_ID')
            ->limit($safeLimit + 1);

        if ($cleanCursor !== '') {
            $query->where('pm.MEDIS_ID', '<', $cleanCursor);
        }

        $rows = $query->get();
        $hasMore = $rows->count() > $safeLimit;
        $items = $rows->take($safeLimit)->values();
        $nextCursor = $hasMore ? (string) $items->last()->medis_id : null;

        return [
            'data' => $items,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    public function save(string $pasienId, string $medisId, array $input): void
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);

        $keluhanText = trim((string) ($input['keluhanUtama'] ?? ''));
        $rpsText = trim((string) ($input['riwayatSekarang'] ?? ''));
        $infoText = trim((string) ($input['informasiLain'] ?? ''));
        $alergiText = trim((string) ($input['alergi'] ?? ''));
        $userId = trim((string) ($input['userId'] ?? ''));

        $metodeAnamnesaDb = strtolower(trim((string) ($input['metodeAnamnesa'] ?? 'auto anamnesa')));
        $ketAnamnesaDb = $metodeAnamnesaDb === 'allo anamnesa'
            ? trim((string) ($input['sumberAnamnesa'] ?? ''))
            : '';

        $alatBantuInput = strtolower(trim((string) ($input['alatBantu'] ?? 'tidak')));
        $alatBantuDb = match ($alatBantuInput) {
            'tongkat' => 'tongkat',
            'kursi roda' => 'kursi roda',
            default => 'tidak',
        };

        $cacatInput = strtolower(trim((string) ($input['cacatAdl'] ?? 'tidak')));
        $cacatTubuhDb = $cacatInput === 'ada' || $cacatInput === 'ya' ? 'ya' : 'tidak';
        $ketCacatDb = $cacatTubuhDb === 'ya'
            ? trim((string) ($input['cacatAdlKeterangan'] ?? ''))
            : '';

        $rpdText = $this->formatListToString($input['rpdList'] ?? []);
        $rpkText = $this->formatListToString($input['rpkList'] ?? []);

        $dbKeluhan = $keluhanText !== '' ? "Keluhan Utama: {$keluhanText}" : 'Keluhan Utama: disangkal';
        $dbRps = $rpsText !== '' ? "Riwayat Penyakit Sekarang: {$rpsText}" : 'Riwayat Penyakit Sekarang: disangkal';
        $dbRpd = $rpdText !== '' ? "Riwayat Penyakit Dahulu: {$rpdText}" : 'Riwayat Penyakit Dahulu: disangkal';
        $dbRpk = $rpkText !== '' ? "Riwayat Penyakit Keluarga: {$rpkText}" : 'Riwayat Penyakit Keluarga: disangkal';
        $dbInfo = $infoText !== '' ? "Informasi Lain: {$infoText}" : 'Informasi Lain: disangkal';

        $dbSubyektif = implode("\r\n", [$dbKeluhan, $dbRps, $dbRpd, $dbRpk, $dbInfo]);

        $vs = is_array($input['vitalSign'] ?? null) ? $input['vitalSign'] : [];
        $vitalData = [
            'TENSI' => trim((string) ($vs['tensi'] ?? $input['tensi'] ?? '')),
            'SUHU' => trim((string) ($vs['suhu'] ?? $input['suhu'] ?? '')),
            'NADI' => trim((string) ($vs['nadi'] ?? $input['nadi'] ?? '')),
            'RESP' => trim((string) ($vs['resp'] ?? $input['resp'] ?? '')),
            'BB' => trim((string) ($vs['bb'] ?? $input['bb'] ?? '')),
            'TB' => trim((string) ($vs['tb'] ?? $input['tb'] ?? '')),
            'LK' => trim((string) ($vs['lk'] ?? $input['lk'] ?? '')),
            'SPO2' => trim((string) ($vs['spo2'] ?? $input['spo2'] ?? '')),
            'KEADAAN_UMUM' => trim((string) ($vs['keadaanUmum'] ?? $input['keadaanUmum'] ?? '')),
            'KESADARAN' => trim((string) ($vs['kesadaran'] ?? $input['kesadaran'] ?? '')),
        ];

        DB::transaction(function () use (
            $cleanMedisId,
            $cleanId,
            $keluhanText,
            $dbSubyektif,
            $dbKeluhan,
            $dbRps,
            $dbRpd,
            $dbRpk,
            $dbInfo,
            $vitalData,
            $metodeAnamnesaDb,
            $ketAnamnesaDb,
            $alatBantuDb,
            $cacatTubuhDb,
            $ketCacatDb,
            $alergiText,
            $userId
        ) {
            $periksaPayload = array_merge([
                'SEQ' => 1,
                'SUBYEKTIF' => $dbSubyektif,
                'KELUHAN_UTAMA' => $dbKeluhan,
                'RPS' => $dbRps,
                'RPD' => $dbRpd,
                'RPK' => $dbRpk,
                'INFORMASI_LAIN' => $dbInfo,
            ], $vitalData);

            $periksaRow = DB::table(DB::raw('RS_PERIKSA WITH (NOLOCK)'))
                ->where('TRX_ID', $cleanMedisId)
                ->select(['TRX_ID'])
                ->first();

            if ($periksaRow) {
                DB::table('RS_PERIKSA')
                    ->where('TRX_ID', $cleanMedisId)
                    ->update($periksaPayload);
            } else {
                DB::table('RS_PERIKSA')->insert(array_merge([
                    'TRX_ID' => $cleanMedisId,
                    'DT_PERIKSA' => DB::raw('GETDATE()'),
                ], $periksaPayload));
            }

            $assPayload = [
                'KELUHAN_UTAMA' => $keluhanText,
                'METODE_ANAMNESA' => $metodeAnamnesaDb,
                'KET_ANAMNESA' => $ketAnamnesaDb,
                'ALAT_BANTU' => $alatBantuDb,
                'CACAT_TUBUH' => $cacatTubuhDb,
                'KET_CACAT_TUBUH' => $ketCacatDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            $assRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                ->select(['TRX_ID'])
                ->first();

            if ($assRow) {
                DB::table('RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$cleanMedisId])
                    ->update($assPayload);
            } else {
                DB::table('RS_ASS_RAWAT_JALAN')->insert(array_merge([
                    'TRX_ID' => $cleanMedisId,
                    'TGL_ASSESMEN' => DB::raw('GETDATE()'),
                ], $assPayload));
            }

            if ($alergiText !== '') {
                DB::table('RS_PASIEN')
                    ->where('PASIEN_ID', $cleanId)
                    ->update(['ALERGI' => $alergiText]);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$cleanMedisId}");
        Cache::store('file')->forget("banner_pasien:{$cleanId}:");
        Cache::store('file')->forget("banner_pasien:{$cleanId}:{$cleanMedisId}");
    }

    private function stripPrefix(string $text, string $prefix): string
    {
        $trimmed = trim($text);
        if (stripos($trimmed, $prefix) === 0) {
            $trimmed = trim(substr($trimmed, strlen($prefix)));
        }

        if ($trimmed === '' || strcasecmp($trimmed, 'disangkal') === 0) {
            return '';
        }

        return $trimmed;
    }

    private function parseRiwayatToList(string $raw): array
    {
        if ($raw === '' || $raw === '-') {
            return [];
        }

        $parts = preg_split('/\r\n|\r|\n|;/', $raw) ?: [];
        $list = [];

        foreach ($parts as $idx => $part) {
            $line = trim($part);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^(.+?)\s*\((.+)\)$/', $line, $m)) {
                $penyakit = trim($m[1]);
                $keterangan = trim($m[2]);
            } else {
                $penyakit = $line;
                $keterangan = '-';
            }

            $list[] = [
                'id' => 'db-' . ($idx + 1) . '-' . md5($line),
                'penyakit' => $penyakit,
                'keterangan' => $keterangan,
            ];
        }

        return $list;
    }

    private function formatListToString(mixed $list): string
    {
        if (! is_array($list) || empty($list)) {
            return '';
        }

        $lines = [];
        foreach ($list as $item) {
            $penyakit = trim((string) ($item['penyakit'] ?? ''));
            $keterangan = trim((string) ($item['keterangan'] ?? ''));
            if ($penyakit === '') {
                continue;
            }
            $lines[] = ($keterangan !== '' && $keterangan !== '-')
                ? "{$penyakit} ({$keterangan})"
                : $penyakit;
        }

        return implode('; ', $lines);
    }
}