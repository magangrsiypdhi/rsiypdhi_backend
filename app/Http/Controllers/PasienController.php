<?php

// namespace App\Http\Controllers;

// use App\Http\Responses\SuccessResponse;
// use App\Http\Services\PasienService;
// use Illuminate\Http\Request;

// class PasienController
// {
//     public function __construct(
//         private readonly PasienService $pasienService,
//     ) {}

//     public function getPasienList(Request $request)
//     {
//         $statusPeriksa = $request->status_periksa;
//         $data = $this->pasienService->getPasienList($statusPeriksa);

//         return SuccessResponse::make($data, "get pasien list successful");
//     }

// }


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
        $perPage       = (int) ($request->query('per_page') ?? $request->query('perPage') ?? $request->input('per_page') ?? $request->input('perPage') ?? 300);
        $tanggal       = $request->query('tanggal') ?? $request->input('tanggal');

        $startDate = null;
        $endDate   = null;

        // Filter tanggal hanya aktif jika parameter tanggal dikirim secara eksplisit
        if (!empty($tanggal)) {
            $tgl       = Carbon::parse($tanggal);
            $startDate = $tgl->copy()->startOfDay()->format('Y-m-d H:i:s');
            $endDate   = $tgl->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');
        }

        $baseQuery = DB::table(DB::raw('rs_pasien_medis as p WITH (NOLOCK)'))
            ->join(DB::raw('rs_pasien as q WITH (NOLOCK)'), 'p.PASIEN_ID', '=', 'q.PASIEN_ID')
            ->whereNotNull('q.NO_RM')
            ->where('q.NO_RM', '<>', '')
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->where('p.DATETIME_MEDIS', '>=', $startDate)
                  ->where('p.DATETIME_MEDIS', '<', $endDate);
            })
            ->when($poliId, fn($q) => $q->where('p.POLI_ID', $poliId))
            ->when($drId, fn($q) => $q->where('p.DR_ID', $drId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('q.NO_RM', 'like', "{$search}%")
                        ->orWhere('q.NAME', 'like', "%{$search}%");
                });
            });

        // Cache count lebih lama (60 detik) karena menghitung jutaan baris lintas semua tanggal
        $countQuery = clone $baseQuery;
        $calculateCounts = function () use ($countQuery) {
            $raw = $countQuery->selectRaw("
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
    ? Cache::store('database')->remember(
        "pasien_counts_all_range:{$startDate}:{$endDate}:{$poliId}:{$drId}",
        60,
        $calculateCounts
    )
    : $calculateCounts();

        if ($statusPeriksa === 'belum') {
            $baseQuery->where(function ($q) {
                $q->whereIn('p.STATUS_ANTRI', [0, 1])->orWhereNull('p.STATUS_ANTRI');
            });
        } elseif ($statusPeriksa === 'sudah') {
            $baseQuery->where('p.STATUS_ANTRI', 2);
        } elseif ($statusPeriksa === 'mutasi') {
            $baseQuery->where('p.STATUS_ANTRI', 3);
        } else {
            $baseQuery->where(function ($q) {
                $q->whereIn('p.STATUS_ANTRI', [0, 1, 2, 3])->orWhereNull('p.STATUS_ANTRI');
            });
        }

        $paginated = $baseQuery
            ->orderBy('p.DATETIME_MEDIS', 'desc')
            ->orderBy('p.MEDIS_ID', 'desc')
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
            ->simplePaginate($perPage);

        $items = collect($paginated->items())->map(function ($item) {
            $umur        = $item->tgl_lahir ? Carbon::parse($item->tgl_lahir)->age . ' th' : '0 th';
            $hasAlergi   = !empty(trim((string) $item->alergi));
            $isBpjs      = in_array(strtoupper(trim((string) $item->asuransi_id)), ['BPJS', '0001']);
            $noAntri     = trim((string) ($item->antrian ?? '') . (string) ($item->group_antrian ?? ''));
            $statusAntri = (int) trim((string) ($item->status_antri ?? 0));

            return [
                'id'            => (string) $item->kode_medis,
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
                'current_page' => $paginated->currentPage(),
                'last_page'    => max(1, (int) ceil($totalTab / $perPage)),
                'per_page'     => $paginated->perPage(),
                'total'        => $totalTab,
            ],
        ]);
    }
}