<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PasienController
{
    public function getPasienList(Request $request)
    {
        $poliId    = $request->query('poli_id') ?? $request->query('poliId') ?? $request->input('poli_id') ?? $request->input('poliId');
        $drId      = $request->query('dr_id') ?? $request->query('drId') ?? $request->input('dr_id') ?? $request->input('drId');
        $search    = trim((string) ($request->query('search') ?? $request->input('search', '')));
        $rawStatus = $request->query('status_periksa')
            ?? $request->query('periksa')
            ?? $request->input('status_periksa')
            ?? $request->input('periksa')
            ?? 'belum';
        $statusPeriksa = strtolower(trim((string) $rawStatus));
        $perPage       = max(1, min(300, (int) ($request->query('per_page') ?? $request->query('perPage') ?? $request->input('per_page') ?? $request->input('perPage') ?? 20)));
        $page          = max(1, (int) ($request->query('page') ?? $request->input('page', 1)));
        $offset        = ($page - 1) * $perPage;
        $tanggal       = $request->query('tanggal') ?? $request->input('tanggal');

        $startDate = null;
        $endDate   = null;

        if (!empty($tanggal)) {
            $tgl       = Carbon::parse($tanggal);
            $startDate = $tgl->copy()->startOfDay()->format('Y-m-d H:i:s');
            $endDate   = $tgl->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');
        }

        // Hitung counts langsung dari rs_pasien_medis tanpa JOIN ke rs_pasien agar ringan
        $calculateCounts = function () use ($startDate, $endDate, $poliId, $drId, $search) {
            $query = DB::table(DB::raw('rs_pasien_medis as p WITH (NOLOCK)'))
                ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                    $q->where('p.DATETIME_MEDIS', '>=', $startDate)
                      ->where('p.DATETIME_MEDIS', '<', $endDate);
                })
                ->when($poliId, fn($q) => $q->where('p.POLI_ID', $poliId))
                ->when($drId, fn($q) => $q->where('p.DR_ID', $drId));

            if ($search !== '') {
                $query->join(DB::raw('rs_pasien as q WITH (NOLOCK)'), 'p.PASIEN_ID', '=', 'q.PASIEN_ID')
                      ->where(function ($sub) use ($search) {
                          $sub->where('q.NO_RM', 'like', "{$search}%")
                              ->orWhere('q.NAME', 'like', "%{$search}%");
                      });
            }

            $raw = $query->selectRaw("
                SUM(CASE WHEN p.STATUS_ANTRI IN (0, 1) OR p.STATUS_ANTRI IS NULL THEN 1 ELSE 0 END) as belum,
                SUM(CASE WHEN p.STATUS_ANTRI = 2 THEN 1 ELSE 0 END) as sudah,
                SUM(CASE WHEN p.STATUS_ANTRI = 3 THEN 1 ELSE 0 END) as mutasi,
                SUM(CASE WHEN p.STATUS_ANTRI IN (0, 1, 2, 3) OR p.STATUS_ANTRI IS NULL THEN 1 ELSE 0 END) as semua
            ")->first();

            return [
                'belum'  => (int) ($raw->belum ?? 0),
                'sudah'  => (int) ($raw->sudah ?? 0),
                'mutasi' => (int) ($raw->mutasi ?? 0),
                'semua'  => (int) ($raw->semua ?? 0),
            ];
        };

        $counts = ($search === '')
            ? Cache::remember("pasien_counts_all_range:{$startDate}:{$endDate}:{$poliId}:{$drId}", 60, $calculateCounts)
            : $calculateCounts();

        // Filter status periksa helper
        $applyStatusFilter = function ($q) use ($statusPeriksa) {
            if ($statusPeriksa === 'belum') {
                $q->where(function ($sub) {
                    $sub->whereIn('p.STATUS_ANTRI', [0, 1])->orWhereNull('p.STATUS_ANTRI');
                });
            } elseif ($statusPeriksa === 'sudah') {
                $q->where('p.STATUS_ANTRI', 2);
            } elseif ($statusPeriksa === 'mutasi') {
                $q->where('p.STATUS_ANTRI', 3);
            } else {
                $q->where(function ($sub) {
                    $sub->whereIn('p.STATUS_ANTRI', [0, 1, 2, 3])->orWhereNull('p.STATUS_ANTRI');
                });
            }
        };

        if ($search === '') {
            // Ambil perPage baris dari rs_pasien_medis terlebih dahulu sebelum JOIN ke rs_pasien
            $medisQuery = DB::table(DB::raw('rs_pasien_medis as p WITH (NOLOCK)'))
                ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                    $q->where('p.DATETIME_MEDIS', '>=', $startDate)
                      ->where('p.DATETIME_MEDIS', '<', $endDate);
                })
                ->when($poliId, fn($q) => $q->where('p.POLI_ID', $poliId))
                ->when($drId, fn($q) => $q->where('p.DR_ID', $drId));

            $applyStatusFilter($medisQuery);

           $rows = $medisQuery
                ->orderBy('p.MEDIS_ID', 'desc')
                ->take($offset + $perPage)
                ->select([
                    'p.MEDIS_ID as medis_id',
                    'p.PASIEN_ID as pasien_id',
                    'p.ANTRIAN as antrian',
                    'p.GROUP_ANTRIAN as group_antrian',
                    'p.DATETIME_MEDIS as datetime_medis',
                    'p.ASURANSI_ID as asuransi_id',
                    'p.STATUS_ANTRI as status_antri',
                    'p.PRIORITAS as prioritas',
                ])
                ->get()
                ->slice($offset, $perPage)
                ->values();

            $pasienIds = $rows->pluck('pasien_id')->unique()->filter()->values()->all();
            $pasienMap = empty($pasienIds)
                ? collect()
                : DB::table(DB::raw('rs_pasien WITH (NOLOCK)'))
                    ->whereIn('PASIEN_ID', $pasienIds)
                    ->select([
                        'PASIEN_ID as pasien_id',
                        'NO_RM as no_rm',
                        'NAME as name',
                        'TGL_LAHIR as tgl_lahir',
                        'ADDRESS as address',
                        'ALERGI as alergi',
                    ])
                    ->get()
                    ->keyBy('pasien_id');

            $rawItems = $rows->map(function ($p) use ($pasienMap) {
                $q = $pasienMap->get($p->pasien_id);
                return (object) [
                    'kode_medis'     => $p->medis_id,
                    'id_pasien'      => $p->pasien_id,
                    'antrian'        => $p->antrian,
                    'group_antrian'  => $p->group_antrian,
                    'datetime_medis' => $p->datetime_medis,
                    'no_rm'          => $q->no_rm ?? '',
                    'nama_pasien'    => $q->name ?? 'Tanpa Nama',
                    'tgl_lahir'      => $q->tgl_lahir ?? null,
                    'alamat'         => $q->address ?? '',
                    'alergi'         => $q->alergi ?? null,
                    'asuransi_id'    => $p->asuransi_id,
                    'status_antri'   => $p->status_antri,
                    'prioritas'      => $p->prioritas,
                ];
            });
        } else {
            $searchQuery = DB::table(DB::raw('rs_pasien_medis as p WITH (NOLOCK)'))
                ->join(DB::raw('rs_pasien as q WITH (NOLOCK)'), 'p.PASIEN_ID', '=', 'q.PASIEN_ID')
                ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                    $q->where('p.DATETIME_MEDIS', '>=', $startDate)
                      ->where('p.DATETIME_MEDIS', '<', $endDate);
                })
                ->when($poliId, fn($q) => $q->where('p.POLI_ID', $poliId))
                ->when($drId, fn($q) => $q->where('p.DR_ID', $drId))
                ->where(function ($sub) use ($search) {
                    $sub->where('q.NO_RM', 'like', "{$search}%")
                        ->orWhere('q.NAME', 'like', "%{$search}%");
                });

            $applyStatusFilter($searchQuery);

            $rawItems = $searchQuery
                ->orderBy('p.MEDIS_ID', 'desc')
                ->take($offset + $perPage)
                ->select([
                    'p.MEDIS_ID as kode_medis',
                    'p.PASIEN_ID as id_pasien',
                    'p.ANTRIAN as antrian',
                    'p.GROUP_ANTRIAN as group_antrian',
                    'p.DATETIME_MEDIS as datetime_medis',
                    'q.NO_RM as no_rm',
                    'q.NAME as nama_pasien',
                    'q.TGL_LAHIR as tgl_lahir',
                    'q.ADDRESS as alamat',
                    'q.ALERGI as alergi',
                    'p.ASURANSI_ID as asuransi_id',
                    'p.STATUS_ANTRI as status_antri',
                    'p.PRIORITAS as prioritas',
                ])
                ->get()
                ->slice($offset, $perPage)
                ->values();
        }

        $items = $rawItems->map(function ($item) {
            $umur        = $item->tgl_lahir ? Carbon::parse($item->tgl_lahir)->age . ' th' : '0 th';
            $hasAlergi   = !empty(trim((string) $item->alergi));
            $isBpjs      = in_array(strtoupper(trim((string) $item->asuransi_id)), ['BPJS', '0001']);
            $noAntri     = trim((string) ($item->antrian ?? '') . (string) ($item->group_antrian ?? ''));
            $statusAntri = (int) trim((string) ($item->status_antri ?? 0));

            return [
                'id'            => (string) $item->kode_medis,
                'pasienId'      => (string) $item->id_pasien,
                'antri'         => $noAntri !== '' ? $noAntri : '0',
                'noRm'          => (string) ($item->no_rm ?? ''),
                'nama'          => (string) ($item->nama_pasien ?? 'Tanpa Nama'),
                'umur'          => $umur,
                'isPrioritas'   => (bool) $item->prioritas,
                'belumTriase'   => false,
                'alamat'        => (string) ($item->alamat ?? ''),
                'penjamin'      => $isBpjs ? 'BPJS' : 'UMUM',
                'status'        => match ($statusAntri) {
                    2 => 'Selesai',
                    3 => 'Mutasi Ranap',
                    4 => 'Batal',
                    default => 'Menunggu',
                },
                'kategoriTab'   => match ($statusAntri) {
                    2 => 'sudah',
                    3 => 'mutasi',
                    default => 'belum',
                },
                'catatanKlinis' => $hasAlergi ? [
                    'teks'     => "Alergi: {$item->alergi}",
                    'isAlergi' => true,
                ] : null,
            ];
        })->all();

        $totalTab = $counts[$statusPeriksa] ?? $counts['semua'];

        return response()->json([
            
            'status' => 'success',
            'data'   => $items,
            'counts' => $counts,
            'meta'   => [
                'current_page' => $page,
                'last_page'    => max(1, (int) ceil($totalTab / $perPage)),
                'per_page'     => $perPage,
                'total'        => $totalTab,
            ],
        ]);
    }
}