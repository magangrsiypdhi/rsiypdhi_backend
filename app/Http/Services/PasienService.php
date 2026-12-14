<?php

namespace App\Http\Services;

use App\Models\RsPasienMedis;
use Illuminate\Support\Facades\DB;

class PasienService
{
    public function getPasienList(array $gpl)
    {
        $status     = $gpl['statusPeriksa'] ?? 'belum';
        $tanggal    = $gpl['tanggal'] ?? now()->format('Y-m-d');
        $poliId     = $gpl['poli_id'] ?? null;
        $drId       = $gpl['dr_id'] ?? null;
        $search     = $gpl['search'] ?? null;
        $page       = (int) ($gpl['page'] ?? 1);
        $perPage    = (int) ($gpl['per_page'] ?? 10);

        $paramTanpaCheckIn = DB::table('RS_PARAM')
            ->where('PARAM_CODE', 'POLI_TANPA_CHECK_IN')
            ->value('PARAM_VALUE') ?? '';

        $isPoliTanpaCheckIn = $poliId && str_contains($paramTanpaCheckIn, $poliId);

        $wajibAsesmen = false;
        if ($drId) {
            $hari = date('w', strtotime($tanggal)); // 0 (Minggu) - 6 (Sabtu), setara DATEPART(WEEKDAY) - 1
            $checkAss = DB::table('dbo.RS_DOKTER_JADWAL')
                ->where('hari', $hari)
                ->where('DR_ID', $drId)
                ->value('CHECK_ASSESMEN');

            $wajibAsesmen = !is_null($checkAss) && (int) $checkAss !== 1;
        }

        $query = RsPasienMedis::query()
            ->from('dbo.RS_PASIEN_MEDIS as P')
            ->leftJoin('dbo.RS_PASIEN as Q', 'P.PASIEN_ID', '=', 'Q.PASIEN_ID')
            ->leftJoin('dbo.RS_ASURANSI as R', 'Q.ASURANSI_ID', '=', 'R.ASURANSI_ID')
            ->leftJoin('dbo.RS_POLIKLINIK as S', 'P.POLI_ID', '=', 'S.POLI_ID')
            ->leftJoin('dbo.RS_DOKTER as D', 'P.DR_ID', '=', 'D.DR_ID')
            ->leftJoin('dbo.RS_TRIASE as W', 'W.MEDIS_ID', '=', 'P.MEDIS_ID')
            ->whereDate('P.DATETIME_MEDIS', $tanggal)
            ->when($poliId, fn ($q) => $q->where('P.POLI_ID', $poliId))
            ->when($drId, fn ($q) => $q->where('P.DR_ID', $drId))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('Q.NAME', 'like', "%{$search}%")
                        ->orWhere('Q.NO_RM', 'like', "%{$search}%");
                });
            });

        // Select kolom umum
        $selects = [
            DB::raw("CONCAT(P.ANTRIAN, P.GROUP_ANTRIAN) as NO_ANTRI"),
            'P.MEDIS_ID',
            'P.PASIEN_ID',
            'Q.NO_RM',
            'Q.NAME',
            'Q.ADDRESS',
            'P.POTENSI_PRB',
            'P.SRB',
            'P.ASURANSI_ID as ASURANSI_PASIEN',
            'P.ANTRIAN',
            'P.GROUP_ANTRIAN',
            'P.FIX_PRB',
            'P.KONSUL_ID',
            'P.STATUS_ANTRI',
            'P.PRIORITAS',
        ];

        // Terapkan filter berdasarkan jenis tab / option di VB6
        switch ($status) {
            case 'belum': // Option1_Click -> GetRefresh()
                $query->leftJoin('dbo.RS_PASIEN_CATATAN_DOKTER as X', 'X.ID_PASIEN', '=', 'Q.PASIEN_ID')
                      ->leftJoin('dbo.RS_KONSULTASI as Z', 'P.KONSUL_ID', '=', 'Z.KONSULTASI_ID')
                      ->where('P.STATUS_ANTRI', '<>', 2)
                      ->where('P.ANTRIAN', '<>', 0);

                $selects[] = DB::raw("CONCAT('Catatan Dokter: ', X.CATATAN, ' Alergi : ', Q.ALERGI, ' Catatan : ', W.CATATAN) AS CATATAN");
                $selects[] = DB::raw("CASE 
                    WHEN Z.KEPERLUAN = 1 THEN 'KONSUL INTERNAL' 
                    WHEN Z.KEPERLUAN = 2 THEN 'ALIH RAWAT/RUJUK INTERNAL' 
                    WHEN Z.KEPERLUAN = 3 THEN 'RAWAT BERSAMA' 
                    WHEN Z.KEPERLUAN = 4 THEN 'Pengambil alihan kasus dan mengikuti perawatan selanjutnya' 
                    ELSE '' END AS KETERANGAN");

                if ($isPoliTanpaCheckIn) {
                    $query->where('P.STATUS_BAYAR', '0')
                        ->orderBy('P.ANTRIAN')
                        ->orderBy('P.TGL_CETAK_CHECKLIST');
                } elseif ($drId && $wajibAsesmen) {
                    $query->join('RS_ASS_RAWAT_JALAN as A', 'A.TRX_ID', '=', 'P.MEDIS_ID')
                        ->where('P.STATUS_BAYAR', '0')
                        ->orderBy('P.ANTRIAN')
                        ->orderBy('P.TGL_CETAK_CHECKLIST');
                } else {
                    $query->where('P.KONFIRMASI_KEDATANGAN', 1)
                        ->orderBy('P.ANTRIAN', 'asc');
                }
                break;

            case 'sudah': // Option2_Click -> GetRefreshEnd()
                $query->where('P.STATUS_ANTRI', 2);

                $selects[] = 'W.CATATAN';
                $selects[] = DB::raw("CASE WHEN P.KONSUL_ID <> '' THEN 'KONSUL' ELSE '' END as KETERANGAN");

                if ($isPoliTanpaCheckIn) {
                    $query->orderBy('P.ANTRIAN')
                        ->orderBy('P.GROUP_ANTRIAN', 'desc');
                } else {
                    $query->where('P.KONFIRMASI_KEDATANGAN', 1)
                        ->orderBy('P.ANTRIAN')
                        ->orderBy('P.TGL_KONFIRMASI_KEDATANGAN', 'asc');
                }
                break;

            case 'mutasi_ranap': // Option17_Click
                $query->join('dbo.RS_PASIEN_OPNAME as OP', 'P.MEDIS_ID', '=', 'OP.MEDIS_ID')
                    ->orderBy('P.ANTRIAN')
                    ->orderBy('P.GROUP_ANTRIAN', 'desc');

                $selects[] = 'W.CATATAN';
                $selects[] = DB::raw("CASE WHEN P.KONSUL_ID <> '' THEN 'KONSUL' ELSE '' END as KETERANGAN");
                break;

            case 'semua': // Option18_Click
            default:
                $query->leftJoin('dbo.RS_PASIEN_CATATAN_DOKTER as X', 'X.ID_PASIEN', '=', 'Q.PASIEN_ID')
                    ->where('P.STATUS_BAYAR', '0')
                    ->orderBy('P.ANTRIAN')
                    ->orderBy('P.TGL_CETAK_CHECKLIST');

                $selects[] = DB::raw("CONCAT('Catatan Dokter: ', X.CATATAN, ' Alergi : ', Q.ALERGI, ' Catatan : ', W.CATATAN) AS CATATAN");
                $selects[] = DB::raw("CASE WHEN P.KONSUL_ID <> '' THEN 'KONSUL' ELSE '' END as KETERANGAN");
                break;
        }

        // Ambil total data sebelum pagination (opsional, berguna untuk response API)
        $total = (clone $query)->count('P.MEDIS_ID');

        $data = $query->select($selects)
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data' => $data,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => (int) ceil($total / $perPage),
            ],
        ];
    }
}