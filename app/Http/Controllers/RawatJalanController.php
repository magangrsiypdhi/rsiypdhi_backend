<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RawatJalanController
{
    public function getListPasien(Request $request)
    {
        $poliId        = $request->input('poli_id');
        $drId          = $request->input('dr_id');
        $search        = $request->input('search');
        $statusPeriksa = $request->input('status_periksa', 'belum');
        $perPage       = (int) $request->input('per_page', 10);

        $baseQuery = DB::table('rs.rs_pasien_medis as p')
            ->leftJoin('rs.rs_pasien as q', 'p.PASIEN_ID', '=', 'q.PASIEN_ID');

        if ($request->filled('tanggal')) {
            $baseQuery->whereDate('p.DATETIME_MEDIS', $request->input('tanggal'));
        }
        if ($request->filled('poli_id')) {
            $baseQuery->where('p.POLI_ID', $poliId);
        }
        if ($request->filled('dr_id')) {
            $baseQuery->where('p.DR_ID', $drId);
        }

        $counts = [
            'belum'  => (clone $baseQuery)->where(fn($q) => $q->where('p.STATUS_ANTRI', '<>', 2)->orWhereNull('p.STATUS_ANTRI'))->count(),
            'sudah'  => (clone $baseQuery)->where('p.STATUS_ANTRI', 2)->count(),
            'mutasi' => (clone $baseQuery)->where('p.STATUS_ANTRI', 3)->count(),
            'semua'  => (clone $baseQuery)->count(),
        ];

        $query = clone $baseQuery;

        if ($statusPeriksa === 'belum') {
            $query->where(fn($q) => $q->where('p.STATUS_ANTRI', '<>', 2)->orWhereNull('p.STATUS_ANTRI'));
        } elseif ($statusPeriksa === 'sudah') {
            $query->where('p.STATUS_ANTRI', 2);
        } elseif ($statusPeriksa === 'mutasi') {
            $query->where('p.STATUS_ANTRI', 3);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('q.NAME', 'like', "%{$search}%")
                  ->orWhere('q.NO_RM', 'like', "%{$search}%")
                  ->orWhere('q.ADDRESS', 'like', "%{$search}%");
            });
        }

        $paginated = $query
            ->orderBy('p.ANTRIAN', 'asc')
            ->select([
                'p.MEDIS_ID as kode_medis',
                'p.PASIEN_ID as id_pasien',
                'p.ANTRIAN as antrian',
                'p.GROUP_ANTRIAN as group_antrian',
                'q.NO_RM as no_rm',
                'q.NAME as nama_pasien',
                'q.TGL_LAHIR as tgl_lahir',
                'q.ADDRESS as alamat',
                'q.ALERGI as alergi',
                'p.ASURANSI_ID as asuransi_id',
                'p.STATUS_ANTRI as status_antri',
                'p.PRIORITAS as prioritas',
            ])
            ->paginate($perPage);

        $paginated->getCollection()->transform(function ($item) {
            $umur      = $item->tgl_lahir ? Carbon::parse($item->tgl_lahir)->age . ' th' : '0 th';
            $hasAlergi = !empty(trim((string) $item->alergi));
            $isBpjs    = in_array(strtoupper((string) $item->asuransi_id), ['BPJS', '0001']);
            $noAntri   = trim((string) ($item->antrian ?? '') . (string) ($item->group_antrian ?? ''));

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
                'status'        => (int) $item->status_antri === 2 ? 'Selesai' : 'Menunggu',
                'kategoriTab'   => match ((int) $item->status_antri) {
                    2 => 'sudah',
                    3 => 'mutasi',
                    default => 'belum',
                },
                'catatanKlinis' => $hasAlergi ? [
                    'teks'     => "Alergi: {$item->alergi}",
                    'isAlergi' => true,
                ] : null,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $paginated->items(),
            'counts' => $counts,
            'meta'   => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
        ]);
    }
}