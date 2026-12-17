<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PengkajianKeperawatanController
{
    public function show(Request $request, string $pasienId)
    {
        $cleanId = trim($pasienId);
        $medisId = trim((string) ($request->query('medis_id') ?? $request->query('medisId') ?? ''));

        if ($cleanId === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'ID pasien tidak valid.',
            ], 400);
        }

        $query = DB::table(DB::raw('RS_PASIEN as p WITH (NOLOCK)'))
            ->leftJoin(DB::raw('RS_PASIEN_MEDIS as pm WITH (NOLOCK)'), function ($join) use ($medisId) {
                $join->on('pm.PASIEN_ID', '=', 'p.PASIEN_ID');
                if ($medisId !== '') {
                    $join->where('pm.MEDIS_ID', '=', $medisId);
                }
            })
            ->leftJoin(DB::raw('RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->leftJoin(DB::raw('RS_TRIASE as tr WITH (NOLOCK)'), 'tr.MEDIS_ID', '=', 'pm.MEDIS_ID')
            ->select([
                'p.PASIEN_ID as pasien_id',
                'p.NO_RM as no_rm',
                'p.ALERGI as alergi',
                'pm.MEDIS_ID as medis_id',
                'pr.KELUHAN_UTAMA as keluhan_utama',
                'pr.RPS as rps',
                'pr.RPD as rpd',
                'pr.RPK as rpk',
                'pr.INFORMASI_LAIN as informasi_lain',
                'pr.TENSI as tensi',
                'pr.SUHU as suhu',
                'pr.NADI as nadi',
                'pr.RESP as resp',
                'pr.SPO2 as spo2',
                'pr.BB as bb',
                'pr.TB as tb',
                'pr.KESADARAN as kesadaran',
                'tr.KELUHAN_UTAMA as ku_triase',
                'tr.TEKANAN_DARAH as triase_tensi',
                'tr.TEMPERATUR as triase_suhu',
                'tr.NADI as triase_nadi',
                'tr.PERNAPASAN as triase_resp',
                'tr.SATURASI as triase_spo2',
                'tr.BB as triase_bb',
                'tr.TB as triase_tb',
                'tr.KESADARAN as triase_kesadaran',
                'tr.NYERI as triase_nyeri',
                'tr.RESIKO as triase_resiko',
            ])
            ->where(function ($q) use ($cleanId) {
                $q->where('p.NO_RM', $cleanId)
                    ->orWhere('p.PASIEN_ID', $cleanId);
            });

        if ($medisId === '') {
            $query->orderByDesc('pm.DATETIME_MEDIS')
                ->orderByDesc('pm.MEDIS_ID');
        }

        $row = $query->first();

        if (! $row) {
            return response()->json([
                'ok'      => false,
                'message' => 'Data pasien tidak ditemukan.',
            ], 404);
        }

        $pick = static function ($primary, $fallback): string {
            $val = trim((string) ($primary ?? ''));
            return $val !== '' ? $val : trim((string) ($fallback ?? ''));
        };

        $keluhanPeriksa = $this->stripPrefix((string) ($row->keluhan_utama ?? ''), 'Keluhan Utama:');
        $keluhanTriase  = $this->stripPrefix((string) ($row->ku_triase ?? ''), 'Keluhan Utama:');
        $keluhanUtama   = $pick($keluhanPeriksa, $keluhanTriase);

        $rps           = $this->stripPrefix((string) ($row->rps ?? ''), 'Riwayat Penyakit Sekarang:');
        $rpdRaw        = $this->stripPrefix((string) ($row->rpd ?? ''), 'Riwayat Penyakit Dahulu:');
        $rpkRaw        = $this->stripPrefix((string) ($row->rpk ?? ''), 'Riwayat Penyakit Keluarga:');
        $informasiLain = $this->stripPrefix((string) ($row->informasi_lain ?? ''), 'Informasi Lain:');

        $currentMedisId = (string) ($row->medis_id ?? '');

        // Fallback RPD dari kunjungan terakhir yang sudah terisi
        if ($rpdRaw === '') {
            $rpdRaw = $this->getLatestRiwayatField(
                (string) $row->pasien_id,
                $currentMedisId,
                'RPD',
                'Riwayat Penyakit Dahulu:'
            );
        }

        // Fallback RPK dari kunjungan terakhir yang sudah terisi
        if ($rpkRaw === '') {
            $rpkRaw = $this->getLatestRiwayatField(
                (string) $row->pasien_id,
                $currentMedisId,
                'RPK',
                'Riwayat Penyakit Keluarga:'
            );
        }

        $alergi = $this->cleanAlergi((string) ($row->alergi ?? ''));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'pasienId'      => (string) $row->pasien_id,
                'medisId'       => $currentMedisId,
                'keluhanUtama'  => $keluhanUtama,
                'rps'           => $rps,
                'rpdList'       => $this->parseRiwayatToList($rpdRaw),
                'rpkList'       => $this->parseRiwayatToList($rpkRaw),
                'alergi'        => $alergi,
                'informasiLain' => $informasiLain,
                'vitalSign'     => [
                    'tensi'     => $pick($row->tensi, $row->triase_tensi),
                    'suhu'      => $pick($row->suhu, $row->triase_suhu),
                    'nadi'      => $pick($row->nadi, $row->triase_nadi),
                    'resp'      => $pick($row->resp, $row->triase_resp),
                    'spo2'      => $pick($row->spo2, $row->triase_spo2),
                    'bb'        => $pick($row->bb, $row->triase_bb),
                    'tb'        => $pick($row->tb, $row->triase_tb),
                    'kesadaran' => $pick($row->kesadaran, $row->triase_kesadaran),
                    'nyeri'     => trim((string) ($row->triase_nyeri ?? '')),
                    'resiko'    => trim((string) ($row->triase_resiko ?? '')),
                ],
                'sumberData'    => [
                    'hasPeriksa' => trim((string) ($row->keluhan_utama ?? '')) !== ''
                        || trim((string) ($row->rps ?? '')) !== ''
                        || trim((string) ($row->rpd ?? '')) !== ''
                        || trim((string) ($row->rpk ?? '')) !== ''
                        || trim((string) ($row->tensi ?? '')) !== '',
                    'hasTriase'  => trim((string) ($row->ku_triase ?? '')) !== ''
                        || trim((string) ($row->triase_tensi ?? '')) !== '',
                ],
            ],
        ]);
    }

    public function history(Request $request, string $pasienId)
    {
        $cleanId = trim($pasienId);
        $cursor  = trim((string) $request->query('cursor', ''));
        $limit   = min(max((int) $request->query('limit', 15), 1), 50);

        $query = DB::table(DB::raw('RS_PASIEN_MEDIS as pm WITH (NOLOCK)'))
            ->join(DB::raw('RS_PASIEN as p WITH (NOLOCK)'), 'p.PASIEN_ID', '=', 'pm.PASIEN_ID')
            ->leftJoin(DB::raw('RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->where(function ($q) use ($cleanId) {
                $q->where('p.NO_RM', $cleanId)
                    ->orWhere('p.PASIEN_ID', $cleanId);
            })
            ->select([
                'pm.MEDIS_ID as medis_id',
                'pr.DT_PERIKSA as dt_periksa',
                'pr.KELUHAN_UTAMA as keluhan_utama',
                'pr.RPS as rps',
            ])
            ->orderByDesc('pm.MEDIS_ID')
            ->limit($limit + 1);

        if ($cursor !== '') {
            $query->where('pm.MEDIS_ID', '<', $cursor);
        }

        $rows       = $query->get();
        $hasMore    = $rows->count() > $limit;
        $items      = $rows->take($limit)->values();
        $nextCursor = $hasMore ? (string) $items->last()->medis_id : null;

        return response()->json([
            'status'      => 'success',
            'data'        => $items,
            'next_cursor' => $nextCursor,
            'has_more'    => $hasMore,
        ]);
    }

    public function store(Request $request, string $pasienId)
    {
        $cleanId = trim($pasienId);
        $pasien  = $this->findPasien($cleanId);

        if (! $pasien) {
            return response()->json([
                'ok'      => false,
                'message' => 'Data pasien tidak ditemukan.',
            ], 404);
        }

        $medisId = trim((string) ($request->input('medisId') ?? $request->input('medis_id') ?? ''));
        if ($medisId === '') {
            $latestMedis = DB::table(DB::raw('RS_PASIEN_MEDIS WITH (NOLOCK)'))
                ->where('PASIEN_ID', $pasien->pasien_id)
                ->orderByDesc('DATETIME_MEDIS')
                ->orderByDesc('MEDIS_ID')
                ->select(['MEDIS_ID as medis_id'])
                ->first();
            $medisId = (string) ($latestMedis->medis_id ?? '');
        }

        if ($medisId === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'ID transaksi medis (MEDIS_ID) tidak ditemukan.',
            ], 422);
        }

        $keluhanText = trim((string) $request->input('keluhanUtama', ''));
        $rpsText     = trim((string) $request->input('riwayatSekarang', ''));
        $infoText    = trim((string) $request->input('informasiLain', ''));
        $alergiText  = trim((string) $request->input('alergi', ''));

        $rpdText = $this->formatListToString($request->input('rpdList', []));
        $rpkText = $this->formatListToString($request->input('rpkList', []));

        $dbKeluhan = $keluhanText !== '' ? "Keluhan Utama: {$keluhanText}" : 'Keluhan Utama: disangkal';
        $dbRps     = $rpsText !== '' ? "Riwayat Penyakit Sekarang: {$rpsText}" : 'Riwayat Penyakit Sekarang: disangkal';
        $dbRpd     = $rpdText !== '' ? "Riwayat Penyakit Dahulu: {$rpdText}" : 'Riwayat Penyakit Dahulu: disangkal';
        $dbRpk     = $rpkText !== '' ? "Riwayat Penyakit Keluarga: {$rpkText}" : 'Riwayat Penyakit Keluarga: disangkal';
        $dbInfo    = $infoText !== '' ? "Informasi Lain: {$infoText}" : 'Informasi Lain: disangkal';

        $dbSubyektif = implode("\r\n", [$dbKeluhan, $dbRps, $dbRpd, $dbRpk, $dbInfo]);

        DB::transaction(function () use ($medisId, $pasien, $dbSubyektif, $dbKeluhan, $dbRps, $dbRpd, $dbRpk, $dbInfo, $alergiText) {
            $exists = DB::table(DB::raw('RS_PERIKSA WITH (NOLOCK)'))
                ->where('TRX_ID', $medisId)
                ->exists();

            if ($exists) {
                DB::table('RS_PERIKSA')
                    ->where('TRX_ID', $medisId)
                    ->update([
                        'SEQ'            => 1,
                        'SUBYEKTIF'      => $dbSubyektif,
                        'KELUHAN_UTAMA'  => $dbKeluhan,
                        'RPS'            => $dbRps,
                        'RPD'            => $dbRpd,
                        'RPK'            => $dbRpk,
                        'INFORMASI_LAIN' => $dbInfo,
                    ]);
            } else {
                DB::table('RS_PERIKSA')->insert([
                    'TRX_ID'         => $medisId,
                    'DT_PERIKSA'     => DB::raw('GETDATE()'),
                    'SEQ'            => 1,
                    'SUBYEKTIF'      => $dbSubyektif,
                    'KELUHAN_UTAMA'  => $dbKeluhan,
                    'RPS'            => $dbRps,
                    'RPD'            => $dbRpd,
                    'RPK'            => $dbRpk,
                    'INFORMASI_LAIN' => $dbInfo,
                ]);
            }

            DB::table('RS_PASIEN')
                ->where('PASIEN_ID', $pasien->pasien_id)
                ->update([
                    'ALERGI' => $alergiText,
                ]);
        });

        Cache::store('file')->forget("banner_pasien:{$cleanId}:");
        Cache::store('file')->forget("banner_pasien:{$cleanId}:{$medisId}");
        Cache::store('file')->forget("banner_pasien:{$pasien->no_rm}:");
        Cache::store('file')->forget("banner_pasien:{$pasien->no_rm}:{$medisId}");

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengkajian keperawatan berhasil disimpan.',
        ]);
    }

    private function getLatestRiwayatField(string $pasienId, string $excludeMedisId, string $column, string $prefix): string
    {
        $query = DB::table(DB::raw('RS_PASIEN_MEDIS as pm WITH (NOLOCK)'))
            ->join(DB::raw('RS_PERIKSA as pr WITH (NOLOCK)'), 'pr.TRX_ID', '=', 'pm.MEDIS_ID')
            ->where('pm.PASIEN_ID', $pasienId)
            ->whereNotNull("pr.{$column}")
            ->where("pr.{$column}", '!=', '')
            ->where("pr.{$column}", '!=', "{$prefix} disangkal")
            ->where("pr.{$column}", '!=', 'disangkal')
            ->orderByDesc('pm.DATETIME_MEDIS')
            ->orderByDesc('pm.MEDIS_ID')
            ->select(["pr.{$column} as val"]);

        if ($excludeMedisId !== '') {
            $query->where('pm.MEDIS_ID', '!=', $excludeMedisId);
        }

        $prev = $query->first();

        if (! $prev || ! isset($prev->val)) {
            return '';
        }

        return $this->stripPrefix((string) $prev->val, $prefix);
    }

    private function findPasien(string $cleanId): ?object
    {
        $cols      = ['PASIEN_ID as pasien_id', 'NO_RM as no_rm', 'ALERGI as alergi'];
        $isNumeric = ctype_digit($cleanId);

        if ($isNumeric && strlen($cleanId) >= 10) {
            $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
                ->where('PASIEN_ID', $cleanId)
                ->select($cols)
                ->first();
            if ($pasien) {
                return $pasien;
            }
        }

        $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
            ->where('NO_RM', $cleanId)
            ->select($cols)
            ->first();

        if (! $pasien && ! ($isNumeric && strlen($cleanId) >= 10)) {
            $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
                ->where('PASIEN_ID', $cleanId)
                ->select($cols)
                ->first();
        }

        return $pasien;
    }

    private function cleanAlergi(string $text): string
    {
        $trimmed = trim($text);
        if (stripos($trimmed, 'Alergi:') === 0) {
            $trimmed = trim(substr($trimmed, strlen('Alergi:')));
        }

        if ($trimmed === '' || $trimmed === '-') {
            return '';
        }

        return $trimmed;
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
        $list  = [];

        foreach ($parts as $idx => $part) {
            $line = trim($part);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^(.+?)\s*\((.+)\)$/', $line, $m)) {
                $penyakit   = trim($m[1]);
                $keterangan = trim($m[2]);
            } else {
                $penyakit   = $line;
                $keterangan = '-';
            }

            $list[] = [
                'id'         => 'db-' . ($idx + 1) . '-' . md5($line),
                'penyakit'   => $penyakit,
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
            $penyakit   = trim((string) ($item['penyakit'] ?? ''));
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