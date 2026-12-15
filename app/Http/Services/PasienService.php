<?php

declare(strict_types=1);

namespace App\Http\Services;

use App\Models\RsPasienMedis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PasienService
{
    public function getPasienList(
        array $params): array
    {
        if (empty($params['tanggal']) || empty($params['poli_id']) || empty($params['dr_id'])) {
            throw new InvalidArgumentException('Parameter tanggal, poli_id, dan dr_id wajib diisi.');
        }

        $status  = (string) ($params['statusPeriksa'] ?? 'belum');
        $tanggal = (string) $params['tanggal'];
        $poliId  = (string) $params['poli_id'];
        $drId    = (string) $params['dr_id'];
        $search  = isset($params['search']) && $params['search'] !== '' ? (string) $params['search'] : null;
        $page    = (int) ($params['page'] ?? 1);
        $perPage = (int) ($params['per_page'] ?? 10);

        // 1. Cek aturan poli tanpa check-in
        $paramTanpaCheckIn = (string) (DB::table('RS_PARAM')
            ->where('PARAM_CODE', 'POLI_TANPA_CHECK_IN')
            ->value('PARAM_VALUE') ?? '');

        $isPoliTanpaCheckIn = str_contains($paramTanpaCheckIn, $poliId);

        // 2. Cek aturan wajib asesmen dokter
        $checkAss = DB::table('dbo.RS_DOKTER_JADWAL')
            ->where('hari', (int) date('w', (int) strtotime($tanggal)))
            ->where('DR_ID', $drId)
            ->value('CHECK_ASSESMEN');

        $wajibAsesmen = !is_null($checkAss) && (int) $checkAss !== 1;

        // 3. Bangun query utuh langsung per status
        $query = match ($status) {
            'belum'        => $this->queryBelumPeriksa($tanggal, $poliId, $drId, $search, $isPoliTanpaCheckIn, $wajibAsesmen),
            'sudah'        => $this->querySudahPeriksa($tanggal, $poliId, $drId, $search, $isPoliTanpaCheckIn),
            'mutasi_ranap' => $this->queryMutasiRanap($tanggal, $poliId, $drId, $search),
            default        => $this->querySemuaPasien($tanggal, $poliId, $drId, $search),
        };

        // $total = (clone $query)->count('P.MEDIS_ID');

        $data = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data' => $data,
            'meta' => [
                // 'total'     => $total,
                'page'      => $page,
                'per_page'  => $perPage,
                // 'last_page' => $perPage > 0 ? (int) ceil($total / $perPage) : 1,
            ],
        ];
    }

    /**
     * @return Builder<RsPasienMedis>
     */
    private function queryBelumPeriksa(
        string $tanggal,
        string $poliId,
        string $drId,
        ?string $search,
        bool $isPoliTanpaCheckIn,
        bool $wajibAsesmen
    ): Builder 
    {
        $query = RsPasienMedis::query()
            ->from('dbo.RS_PASIEN_MEDIS as P')
            ->leftJoin('dbo.RS_PASIEN as Q', 'P.PASIEN_ID', '=', 'Q.PASIEN_ID')
            ->leftJoin('dbo.RS_ASURANSI as R', 'Q.ASURANSI_ID', '=', 'R.ASURANSI_ID')
            ->leftJoin('dbo.RS_POLIKLINIK as S', 'P.POLI_ID', '=', 'S.POLI_ID')
            ->leftJoin('dbo.RS_DOKTER as D', 'P.DR_ID', '=', 'D.DR_ID')
            ->leftJoin('dbo.RS_TRIASE as W', 'W.MEDIS_ID', '=', 'P.MEDIS_ID')
            ->leftJoin('dbo.RS_PASIEN_CATATAN_DOKTER as X', 'X.ID_PASIEN', '=', 'Q.PASIEN_ID')
            ->leftJoin('dbo.RS_KONSULTASI as Z', 'P.KONSUL_ID', '=', 'Z.KONSULTASI_ID')
            ->select([
                DB::raw("CONCAT(P.ANTRIAN, P.GROUP_ANTRIAN) as NO_ANTRI"),
                'P.MEDIS_ID', 'P.PASIEN_ID', 'Q.NO_RM', 'Q.NAME', 'Q.ADDRESS',
                'P.POTENSI_PRB', 'P.SRB', 'P.ASURANSI_ID as ASURANSI_PASIEN',
                'P.ANTRIAN', 'P.GROUP_ANTRIAN', 'P.FIX_PRB', 'P.KONSUL_ID',
                'P.STATUS_ANTRI', 'P.PRIORITAS',
                DB::raw("CONCAT('Catatan Dokter: ', X.CATATAN, ' Alergi : ', Q.ALERGI, ' Catatan : ', W.CATATAN) AS CATATAN"),
                DB::raw("CASE 
                    WHEN Z.KEPERLUAN = 1 THEN 'KONSUL INTERNAL' 
                    WHEN Z.KEPERLUAN = 2 THEN 'ALIH RAWAT/RUJUK INTERNAL' 
                    WHEN Z.KEPERLUAN = 3 THEN 'RAWAT BERSAMA' 
                    WHEN Z.KEPERLUAN = 4 THEN 'Pengambil alihan kasus dan mengikuti perawatan selanjutnya' 
                    ELSE '' END AS KETERANGAN"),
            ])
            ->whereDate('P.DATETIME_MEDIS', $tanggal)
            ->where('P.POLI_ID', $poliId)
            ->where('P.DR_ID', $drId)
            ->where('P.STATUS_ANTRI', '<>', 2)
            ->where('P.ANTRIAN', '<>', 0)
            ->when($search, fn (Builder $q) => $q->where(
                fn (Builder $sub) => $sub->where('Q.NAME', 'like', "%{$search}%")->orWhere('Q.NO_RM', 'like', "%{$search}%")
            ));

        if ($isPoliTanpaCheckIn) {
            return $query->where('P.STATUS_BAYAR', '0')
                ->orderBy('P.ANTRIAN')
                ->orderBy('P.TGL_CETAK_CHECKLIST');
        }

        if ($wajibAsesmen) {
            return $query->join('dbo.RS_ASS_RAWAT_JALAN as A', 'A.TRX_ID', '=', 'P.MEDIS_ID')
                ->where('P.STATUS_BAYAR', '0')
                ->orderBy('P.ANTRIAN')
                ->orderBy('P.TGL_CETAK_CHECKLIST');
        }

        return $query->where('P.KONFIRMASI_KEDATANGAN', 1)
            ->orderBy('P.ANTRIAN', 'asc');
    }

    /**
     * @return Builder<RsPasienMedis>
     */
    private function querySudahPeriksa(
        string $tanggal,
        string $poliId,
        string $drId,
        ?string $search,
        bool $isPoliTanpaCheckIn
    ): Builder 
    {
        $query = RsPasienMedis::query()
            ->from('dbo.RS_PASIEN_MEDIS as P')
            ->leftJoin('dbo.RS_PASIEN as Q', 'P.PASIEN_ID', '=', 'Q.PASIEN_ID')
            ->leftJoin('dbo.RS_ASURANSI as R', 'Q.ASURANSI_ID', '=', 'R.ASURANSI_ID')
            ->leftJoin('dbo.RS_POLIKLINIK as S', 'P.POLI_ID', '=', 'S.POLI_ID')
            ->leftJoin('dbo.RS_DOKTER as D', 'P.DR_ID', '=', 'D.DR_ID')
            ->leftJoin('dbo.RS_TRIASE as W', 'W.MEDIS_ID', '=', 'P.MEDIS_ID')
            ->select([
                DB::raw("CONCAT(P.ANTRIAN, P.GROUP_ANTRIAN) as NO_ANTRI"),
                'P.MEDIS_ID', 'P.PASIEN_ID', 'Q.NO_RM', 'Q.NAME', 'Q.ADDRESS',
                'P.POTENSI_PRB', 'P.SRB', 'P.ASURANSI_ID as ASURANSI_PASIEN',
                'P.ANTRIAN', 'P.GROUP_ANTRIAN', 'W.CATATAN', 'P.FIX_PRB', 'P.KONSUL_ID',
                'P.STATUS_ANTRI', 'P.PRIORITAS',

                DB::raw("CASE WHEN W.MEDIS_ID IS NULL THEN 1 ELSE 0 END as BELUM_TRIASE"),
                DB::raw("CASE WHEN Q.TGL_LAHIR IS NOT NULL THEN CONCAT(DATEDIFF(YEAR, Q.TGL_LAHIR, P.DATETIME_MEDIS), ' Th') ELSE '-' END as UMUR"),

                DB::raw("CASE WHEN P.KONSUL_ID <> '' THEN 'KONSUL' ELSE '' END as KETERANGAN"),
            ])
            ->whereDate('P.DATETIME_MEDIS', $tanggal)
            ->where('P.POLI_ID', $poliId)
            ->where('P.DR_ID', $drId)
            ->where('P.STATUS_ANTRI', 2)
            ->when($search, fn (Builder $q) => $q->where(
                fn (Builder $sub) => $sub->where('Q.NAME', 'like', "%{$search}%")->orWhere('Q.NO_RM', 'like', "%{$search}%")
            ));

        if ($isPoliTanpaCheckIn) {
            return $query->orderBy('P.ANTRIAN')->orderBy('P.GROUP_ANTRIAN', 'desc');
        }

        return $query->where('P.KONFIRMASI_KEDATANGAN', 1)
            ->orderBy('P.ANTRIAN')
            ->orderBy('P.TGL_KONFIRMASI_KEDATANGAN', 'asc');
    }

    /**
     * @return Builder<RsPasienMedis>
     */
    private function queryMutasiRanap(
        string $tanggal,
        string $poliId,
        string $drId,
        ?string $search
    ): Builder 
    {
        return RsPasienMedis::query()
            ->from('dbo.RS_PASIEN_MEDIS as P')
            ->leftJoin('dbo.RS_PASIEN as Q', 'P.PASIEN_ID', '=', 'Q.PASIEN_ID')
            ->leftJoin('dbo.RS_ASURANSI as R', 'Q.ASURANSI_ID', '=', 'R.ASURANSI_ID')
            ->leftJoin('dbo.RS_POLIKLINIK as S', 'P.POLI_ID', '=', 'S.POLI_ID')
            ->leftJoin('dbo.RS_DOKTER as D', 'P.DR_ID', '=', 'D.DR_ID')
            ->join('dbo.RS_PASIEN_OPNAME as OP', 'P.MEDIS_ID', '=', 'OP.MEDIS_ID')
            ->leftJoin('dbo.RS_TRIASE as W', 'W.MEDIS_ID', '=', 'P.MEDIS_ID')
            ->select([
                DB::raw("CONCAT(P.ANTRIAN, P.GROUP_ANTRIAN) as NO_ANTRI"),
                'P.MEDIS_ID', 'P.PASIEN_ID', 'Q.NO_RM', 'Q.NAME', 'Q.ADDRESS',
                'P.POTENSI_PRB', 'P.SRB', 'P.ASURANSI_ID as ASURANSI_PASIEN',
                'P.ANTRIAN', 'P.GROUP_ANTRIAN', 'W.CATATAN', 'P.FIX_PRB', 'P.KONSUL_ID',
                'P.STATUS_ANTRI', 'P.PRIORITAS',

                DB::raw("CASE WHEN W.MEDIS_ID IS NULL THEN 1 ELSE 0 END as BELUM_TRIASE"),
                DB::raw("CASE WHEN Q.TGL_LAHIR IS NOT NULL THEN CONCAT(DATEDIFF(YEAR, Q.TGL_LAHIR, P.DATETIME_MEDIS), ' Th') ELSE '-' END as UMUR"),

                DB::raw("CASE WHEN P.KONSUL_ID <> '' THEN 'KONSUL' ELSE '' END as KETERANGAN"),
            ])
            ->whereDate('P.DATETIME_MEDIS', $tanggal)
            ->where('P.POLI_ID', $poliId)
            ->where('P.DR_ID', $drId)
            ->when($search, fn (Builder $q) => $q->where(
                fn (Builder $sub) => $sub->where('Q.NAME', 'like', "%{$search}%")->orWhere('Q.NO_RM', 'like', "%{$search}%")
            ))
            ->orderBy('P.ANTRIAN')
            ->orderBy('P.GROUP_ANTRIAN', 'desc');
    }

    /**
     * @return Builder<RsPasienMedis>
     */
    private function querySemuaPasien(
        string $tanggal,
        string $poliId,
        string $drId,
        ?string $search
    ): Builder 
    {
        return RsPasienMedis::query()
            ->from('dbo.RS_PASIEN_MEDIS as P')
            ->leftJoin('dbo.RS_PASIEN as Q', 'P.PASIEN_ID', '=', 'Q.PASIEN_ID')
            ->leftJoin('dbo.RS_ASURANSI as R', 'P.ASURANSI_ID', '=', 'R.ASURANSI_ID')
            ->leftJoin('dbo.RS_POLIKLINIK as S', 'P.POLI_ID', '=', 'S.POLI_ID')
            ->leftJoin('dbo.RS_DOKTER as D', 'P.DR_ID', '=', 'D.DR_ID')
            ->leftJoin('dbo.RS_TRIASE as W', 'W.MEDIS_ID', '=', 'P.MEDIS_ID')
            ->leftJoin('dbo.RS_PASIEN_CATATAN_DOKTER as X', 'X.ID_PASIEN', '=', 'Q.PASIEN_ID')
            ->select([
                DB::raw("CONCAT(P.ANTRIAN, P.GROUP_ANTRIAN) as NO_ANTRI"),
                'P.MEDIS_ID', 'P.PASIEN_ID', 'Q.NO_RM', 'Q.NAME', 'Q.ADDRESS',
                'P.POTENSI_PRB', 'P.SRB', 'P.ASURANSI_ID as ASURANSI_PASIEN',
                'P.ANTRIAN', 'P.GROUP_ANTRIAN', 'P.FIX_PRB', 'P.KONSUL_ID',
                'P.STATUS_ANTRI', 'P.PRIORITAS',
                DB::raw("COALESCE(R.NAME, 'UMUM') as TIPE_PASIEN"),

                DB::raw("CASE WHEN W.MEDIS_ID IS NULL THEN 1 ELSE 0 END as BELUM_TRIASE"),
                DB::raw("CASE WHEN Q.TGL_LAHIR IS NOT NULL THEN CONCAT(DATEDIFF(YEAR, Q.TGL_LAHIR, P.DATETIME_MEDIS), ' Th') ELSE '-' END as UMUR"),

                DB::raw("CONCAT('Catatan Dokter: ', X.CATATAN, ' Alergi : ', Q.ALERGI, ' Catatan : ', W.CATATAN) AS CATATAN"),
                DB::raw("CASE WHEN P.KONSUL_ID <> '' THEN 'KONSUL' ELSE '' END as KETERANGAN"),
            ])
            ->whereDate('P.DATETIME_MEDIS', $tanggal)
            ->where('P.POLI_ID', $poliId)
            ->where('P.DR_ID', $drId)
            ->where('P.STATUS_BAYAR', '0')
            ->when($search, fn (Builder $q) => $q->where(
                fn (Builder $sub) => $sub->where('Q.NAME', 'like', "%{$search}%")->orWhere('Q.NO_RM', 'like', "%{$search}%")
            ))
            ->orderBy('P.ANTRIAN')
            ->orderBy('P.TGL_CETAK_CHECKLIST');
    }
}