<?php

declare(strict_types=1);

namespace App\Http\Services;

use App\Http\Helpers\PasienHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PasienService
{
    private const RIWAYAT_KUNJUNGAN_YEARS = 10;

    public function __construct(private readonly PasienHelper $pasienhelper) {}

    public function getPasienListDokter(array $params): array
    {
        $tanggal = (string) $params['tanggal'];
        $drId = trim((string) ($params['dr_id'] ?? ''));

        $query = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->select([
                'B.DR_ID',
                'A.POLI_ID',
                'B.NAME',
                'B.MODIBY',
                'B.MODIDATE',
                'C.NAME AS POLI_NAME',
            ])
            ->join('rs.RS_DOKTER AS B', 'A.DR_ID', '=', 'B.DR_ID')
            ->leftJoin('rs.RS_POLIKLINIK AS C', 'C.POLI_ID', '=', 'A.POLI_ID')
            ->whereRaw('CAST(A.DATETIME_MEDIS AS DATE) = ?', [$tanggal])
            ->when($drId !== '', fn ($query) => $query->where('B.DR_ID', $drId))
            ->distinct()
            ->get();

        return ['data' => $query];
    }

    public function getPasienList(array $params): array
    {
        Log::info('pasien_service', ['params' => $params]);

        $status = (string) ($params['statusPeriksa'] ?? 'belum');
        $tanggal = (string) ($params['tanggal'] ?? '');
        $poliId = (string) ($params['poli_id'] ?? '');
        $drId = (string) ($params['dr_id'] ?? '');
        $search =
            isset($params['search']) && $params['search'] !== ''
                ? (string) $params['search']
                : null;
        $page = (int) ($params['page'] ?? 1);
        $perPage = (int) ($params['per_page'] ?? 10);

        if ($tanggal === '' || $poliId === '' || $drId === '') {
            return [
                'data' => collect(),
                'meta' => [
                    'total' => 0,
                    'page' => $page,
                    'per_page' => $perPage,
                    'last_page' => 1,
                ],
            ];
        }

        // 1. Cek aturan poli tanpa check-in
        $paramTanpaCheckIn =
            (string) (DB::table('rs.RS_PARAM')
                ->where('PARAM_CODE', 'POLI_TANPA_CHECK_IN')
                ->value('PARAM_VALUE') ?? '');

        $isPoliTanpaCheckIn = str_contains($paramTanpaCheckIn, $poliId);

        $checkAss = DB::table('rs.RS_DOKTER_JADWAL')
            ->where('hari', (int) date('w', (int) strtotime($tanggal)))
            ->where('DR_ID', $drId)
            ->value('CHECK_ASSESMEN');

        $wajibAsesmen = ! is_null($checkAss) && (int) $checkAss !== 1;

        $query = match ($status) {
            'belum' => $this->pasienhelper->queryBelumPeriksa(
                $tanggal,
                $poliId,
                $drId,
                $search,
                $isPoliTanpaCheckIn,
                $wajibAsesmen,
            ),
            'sudah' => $this->pasienhelper->querySudahPeriksa(
                $tanggal,
                $poliId,
                $drId,
                $search,
                $isPoliTanpaCheckIn,
            ),
            'mutasi_ranap' => $this->pasienhelper->queryMutasiRanap(
                $tanggal,
                $poliId,
                $drId,
                $search,
            ),
            default => $this->pasienhelper->querySemuaPasien(
                $tanggal,
                $poliId,
                $drId,
                $search,
            ),
        };

        $total = (clone $query)->count('P.MEDIS_ID');

        $data = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data' => $data,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => $perPage > 0 ? (int) ceil($total / $perPage) : 1,
            ],
        ];
    }

    public function getRiwayatKunjunganPasien(array $params): array
    {
        $drId = trim((string) ($params['dr_id'] ?? ''));

        $queryRJBayar = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->leftJoin('rs.RS_DOKTER AS C', 'A.DR_ID', '=', 'C.DR_ID')
            ->leftJoin('rs.RS_POLIKLINIK AS D', 'A.POLI_ID', '=', 'D.POLI_ID')
            ->select([
                'A.MEDIS_ID AS TRXID',
                'A.DATETIME_MEDIS AS DATETIME',
                DB::raw("'RJ' AS RAWAT"),
                'C.NAME AS NMDOKTER',
                'D.NAME AS TEMPAT',
                'C.DR_ID',
                'A.KONSUL_ID',
            ])
            ->where('A.PASIEN_ID', $params['pasien_id'])
            ->where('A.STATUS_BAYAR', '1')
            ->when($drId !== '', function ($query) use ($drId) {
                $query->where('A.DR_ID', $drId);
            })
            ->whereRaw('YEAR(A.DATETIME_MEDIS) > (YEAR(GETDATE()) - ?)', [
                self::RIWAYAT_KUNJUNGAN_YEARS,
            ]);

        // UN-USED TABLE NOT EXIST
        $queryRI = DB::table('rs.RS_PASIEN_OPNAME AS B')
            ->leftJoin('rs.RS_KAMAR AS D1', 'B.KAMAR_ID', '=', 'D1.KAMAR_ID')
            ->select([
                'B.OPNAME_ID AS TRXID',
                'B.DATETIME_IN AS DATETIME',
                DB::raw("'RI' AS RAWAT"),
                'B.DPJP AS NMDOKTER',
                'D1.NAME AS TEMPAT',
                'B.DR_In AS DR_ID',
                DB::raw("'' AS KONSUL_ID"),
            ])
            ->where(function ($query) use ($params, $drId) {
                $query
                    ->where('B.PASIEN_ID', $params['pasien_id'])
                    ->when($drId !== '', function ($q) use ($drId) {
                        $q->where('B.DR_In', $drId);
                    })
                    ->whereRaw('YEAR(B.DATETIME_IN) > (YEAR(GETDATE()) - ?)', [
                        self::RIWAYAT_KUNJUNGAN_YEARS,
                    ]);
            });

        $queryRJBelumBayar = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->leftJoin('rs.RS_DOKTER AS C', 'A.DR_ID', '=', 'C.DR_ID')
            ->leftJoin('rs.RS_POLIKLINIK AS D', 'A.POLI_ID', '=', 'D.POLI_ID')
            ->select([
                'A.MEDIS_ID AS TRXID',
                'A.DATETIME_MEDIS AS DATETIME',
                DB::raw("'RJ' AS RAWAT"),
                'C.NAME AS NMDOKTER',
                'D.NAME AS TEMPAT',
                'C.DR_ID',
                'A.KONSUL_ID',
            ])
            ->where('A.PASIEN_ID', $params['pasien_id'])
            ->where('A.STATUS_BAYAR', '0')
            ->where('A.STATUS_ANTRI', '<>', '0')
            ->when($drId !== '', function ($query) use ($drId) {
                $query->where('A.DR_ID', $drId);
            })
            ->whereRaw('YEAR(A.DATETIME_MEDIS) > (YEAR(GETDATE()) - ?)', [
                self::RIWAYAT_KUNJUNGAN_YEARS,
            ]);

        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, (int) ($params['per_page'] ?? 10));

        if ($pasienId === '') {
            return [
                'data' => collect(),
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'last_page' => 1,
                ],
            ];
        }

        $rows = DB::select(
            'EXEC rs.SP_GET_HISTORY_RAWAT_PASIEN_REV1 ?, ?',
            [$pasienId, $drId]
        );

        $normalized = collect($rows)->map(function (object $row): object {
            $values = array_values((array) $row);

            return (object) [
                'TRXID' => $row->TRXID ?? $row->TRX_ID ?? $values[0] ?? null,
                'DATETIME' => $row->DATETIME ?? $row->DATE_TIME ?? $values[1] ?? null,
                'RAWAT' => $row->RAWAT ?? $values[2] ?? null,
                'NMDOKTER' => $row->NMDOKTER ?? $row->NM_DOKTER ?? $values[3] ?? null,
                'TEMPAT' => $row->TEMPAT ?? $values[4] ?? null,
                'DR_ID' => $row->DR_ID ?? $values[5] ?? null,
                'KONSUL_ID' => $row->KONSUL_ID ?? $values[6] ?? null,
            ];
        })->sortByDesc(function (object $item): string {
            $ts = strtotime((string) ($item->DATETIME ?? ''));
            $timeKey = $ts !== false ? str_pad((string) $ts, 12, '0', STR_PAD_LEFT) : '000000000000';

            return sprintf('%s|%s', $timeKey, (string) ($item->TRXID ?? ''));
        })->values();

        $total = $normalized->count();
        $data = $normalized
            ->slice(($page - 1) * $perPage, $perPage)
            ->values();

        return [
            'data' => $data,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
        ];
    }

    public function getDetailRiwayatKunjunganPasien(array $params): array
    {
        $trxId = (string) $params['trx_id'];
        $pasienId = (string) $params['pasien_id'];
        $drId = (string) ($params['dr_id'] ?? '');
        $rawat = strtoupper((string) $params['rawat']);

        // 1. Pemeriksaan
        $pemeriksaan = DB::table('rs.RS_PERIKSA AS A')
            ->leftJoin('rs.RS_DOKTER AS B', 'A.DR_ID', '=', 'B.DR_ID')
            ->select([
                'B.NAME',
                'A.PEMERIKSAAN',
                'A.REHAB_ANJURAN',
                'A.REHAB_EVALUASI',
                'A.REHAB_SUSPEK_PENYAKIT_KERJA',
                'A.REHAB_FREKUENSI_TINDAKAN_SIKLUS',
                'A.REHAB_TINDAKAN',
            ])
            ->where('A.TRX_ID', $trxId)
            ->first();

        if (! $pemeriksaan) {
            if ($rawat === 'RJ') {
                $pemeriksaan = DB::table('rs.RS_PASIEN_MEDIS AS A')
                    ->leftJoin('rs.RS_DOKTER AS B', 'A.DR_ID', '=', 'B.DR_ID')
                    ->select('B.NAME AS DOKTER')
                    ->where('A.MEDIS_ID', $trxId)
                    ->first();
            } elseif ($rawat === 'RI') {
                $pemeriksaan = DB::table('rs.RS_PASIEN_OPNAME AS A')
                    ->select('A.DPJP AS DOKTER')
                    ->where('A.OPNAME_ID', $trxId)
                    ->first();
            }
        }

        $tindakanTable =
            $rawat === 'RI' ? 'RS_OPNAME_TINDAKAN' : 'RS_MEDIS_TINDAKAN';

        $tindakanForeignKey = $rawat === 'RI' ? 'OPNAME_ID' : 'MEDIS_ID';

        $tindakan = DB::table("rs.{$tindakanTable} AS P")
            ->leftJoin(
                'rs.RS_TINDAKAN AS Q',
                'P.TINDAKAN_ID',
                '=',
                'Q.TINDAKAN_ID',
            )
            ->select([
                'P.TINDAKAN_ID AS TINDAKAN',
                'Q.NAME AS TINDAKAN_NAME',
                DB::raw(
                    'CASE WHEN P.DR_ID IS NOT NULL THEN P.DR_ID ELSE P.PERAWAT_ID END AS PETUGAS_NAME',
                ),
                'P.NOTE',
                'P.DATE_TIME',
            ])
            ->where("P.{$tindakanForeignKey}", $trxId)
            ->orderByDesc('P.DATE_TIME')
            ->get();

        // 4. Procedure
        $prosedurDokter = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER AS A')
            ->select(['A.ICD9', 'A.NAMA', 'A.MODIDATE', 'A.MODIBY AS nmDokter'])
            ->where('A.TRX_ID', $trxId)
            ->where('A.ACTIVE', 1)
            ->get()
            ->toArray();

        $prosedurCoding = DB::table('rs.RS_PROCEDURE_PASIEN AS A')
            ->select(['A.ICD9', 'A.NAMA', 'A.MODIDATE', 'A.MODIBY AS nmDokter'])
            ->where('A.TRX_ID', $trxId)
            ->where(function ($query) {
                $query->where('A.ACTIVE', '<>', 0)->orWhereNull('A.ACTIVE');
            })
            ->get();

        $diagnosaDokter = DB::table('rs.RS_DIAGNOSA_DOKTER')
            ->select(['DIAGNOSA AS diagnosa'])
            ->where('DIAGNOSA_ID', $trxId)
            ->where('ACTIVE', 1)
            ->get();

        $diagnosaCoding = DB::table('rs.RS_DIAGNOSA')
            ->select([
                'P.TINDAKAN_ID AS TINDAKAN',
                'Q.NAME AS TINDAKAN_NAME',
                DB::raw('CASE WHEN P.DR_ID IS NOT NULL THEN P.DR_ID ELSE P.PERAWAT_ID END AS PETUGAS_NAME'),
                'P.NOTE',
                'P.DATE_TIME',
            ])
            ->where('DIAGNOSA_ID', $trxId)
            ->where(function ($query) {
                $query->where('ACTIVE', '<>', 0)->orWhereNull('ACTIVE');
            })
            ->get();

        $resep = DB::table('rs.RS_ANTRI_RESEP')
            ->select('RESEP')
            ->where('RESEP_ID', $trxId)
            ->first();

        if (! $resep) {$resep = DB::table('rs.RS_RESEP AS Q')
                ->select('Q.NOTE')
                ->where('Q.MEDIS_ID', $trxId)
                ->get()
                ->toArray();
        }

        // 13. Penunjang Lain
        $penunjangLain = DB::select(
            'EXEC rs.SP_GET_RME_PENUNJANG_LAIN ?',
            [$trxId]
        );

        // 14. Catatan Penting
        $catatanPasien = DB::table('rs.RS_CATATAN_MEDIS_PASIEN')
            ->where('PASIEN_ID', $pasienId)
            ->where('DOKTER_ID', $drId)
            ->where('STATUS', 1)
            ->get()
            ->toArray();

        $alergi = DB::table('rs.RS_PASIEN')
            ->select('ALERGI')
            ->where('PASIEN_ID', $pasienId)
            ->first();

        $penunjangLain = $this->getPenunjangLain($trxId);

        return [
            'pemeriksaan' => $pemeriksaan,
            'tindakan' => $tindakan,
            'prosedur' => [
                'dokter' => $prosedurDokter,
                'coding' => $prosedurCoding,
            ],
            'diagnosa' => [
                'dokter' => $diagnosaDokter,
                'coding' => $diagnosaCoding,
            ],
            'resep' => $resep,
            'catatan_pasien' => $catatanPasien,
            'alergi' => $alergi,
            'penunjang_lain' => $penunjangLain,
        ];
    }

    /**
     * Tarif RS (jumlah komponen klaim) dan tarif INA-CBG untuk satu kunjungan.
     *
     * @param  array{trx_id?: string}  $params
     * @return array{nomor_sep: string|null, tarif_rumah_sakit: string|null, tarif_cbg: string|null}|null
     */
    public function getTarifKunjungan(array $params): ?array
    {
        $trxId = trim((string) ($params['trx_id'] ?? ''));

        if ($trxId === '') {
            return null;
        }

        $komponenTarif = [
            'C.prosedur_non_bedah',
            'C.konsultasi',
            'C.tenaga_ahli',
            'C.keperawatan',
            'C.penunjang',
            'C.radiologi',
            'C.laboratorium',
            'C.pelayanan_darah',
            'C.rehabilitasi',
            'C.kamar',
            'C.rawat_intensif',
            'C.obat',
            'C.alkes',
            'C.bmhp',
            'C.sewa_alat',
            'C.prosedur_bedah',
        ];

        $totalKomponen = collect($komponenTarif)
            ->map(
                fn (
                    string $kolom,
                ): string => "CAST(COALESCE({$kolom}, 0) AS DECIMAL(18,2))",
            )
            ->implode(' + ');

        $row = DB::table('rs.INA_PASIEN AS A')
            ->leftJoin('rs.INA_GROUPER AS B', 'A.nomor_sep', '=', 'B.NOSEP')
            ->leftJoin(
                'rs.INA_DATA_KLAIM AS C',
                'A.nomor_sep',
                '=',
                'C.nomor_sep',
            )
            ->select([
                'A.nomor_sep',
                DB::raw(
                    'CASE WHEN C.nomor_sep IS NULL THEN NULL ELSE '.
                        $totalKomponen.
                        ' END AS tarif_rumah_sakit',
                ),
                'B.total AS tarif_cbg',
            ])
            ->where('A.TRXID', $trxId)
            ->first();

        if (! $row) {
            return null;
        }

        return [
            'nomor_sep' => $row->nomor_sep !== null
                    ? trim((string) $row->nomor_sep)
                    : null,
            'tarif_rumah_sakit' => $row->tarif_rumah_sakit,
            'tarif_cbg' => $row->tarif_cbg,
        ];
    }

    public function getRadiologi(array $params): array
    {
        $rawat = $params['rawat'];
        $trxId = $params['trxId'];

        $detailTable =
            $rawat === 'RI'
                ? 'rs.RS_OPNAME_DETAIL AS Q'
                : 'rs.RS_MEDIS_DETAIL AS Q';

        $trxColumn = $rawat === 'RI' ? 'Q.OPNAME_ID' : 'Q.MEDIS_ID';

        $rows = DB::table('rs.RS_LAB_ITEM AS P')
            ->join($detailTable, 'P.LAB_CODE', '=', 'Q.DETAIL_CODE')
            ->select([
                'P.LAB_CODE',
                'P.NAME',
                'Q.NOTE',
                'Q.SEQ_NO',
                'Q.MODIDATE',
                'Q.DR_ID AS DOKTER_NAME',
                'Q.PERAWAT_ID AS PERAWAT_NAME',
            ])
            ->where($trxColumn, '=',$trxId)
            ->where('Q.DETAIL_TYPE', '=', '1')
            ->orderByDesc('Q.MODIDATE')
            ->get();

        return ['data' => $rows->toArray()];
    }

    // 10. Cetak Lab (Command8_Click)
    public function getCetakLab(string $trxId): array
    {
        $rawat = $params['rawat'];
        $trxId = $params['trxId'];

        Log::info('rawat & trx_id', [
            'rawat' => $rawat,
            'trx_id' => $trxId,
        ]);

        $detailTable =
            $rawat === 'RI'
                ? 'rs.RS_OPNAME_DETAIL AS Q'
                : 'rs.RS_MEDIS_DETAIL AS Q';

        $trxColumn = $rawat === 'RI' ? 'Q.OPNAME_ID' : 'Q.MEDIS_ID';

        $rows = DB::table('rs.RS_RADIOLOGI AS P')
            ->join($detailTable, 'P.RADIO_ID', '=', 'Q.DETAIL_CODE')
            ->select([
                'P.RADIO_ID',
                'P.NAME',
                'Q.NOTE',
                'Q.SEQ_NO',
                'Q.MODIDATE',
                'Q.DR_ID AS DOKTER_NAME',
                'Q.PERAWAT_ID AS PERAWAT_NAME',
            ])
            ->where($trxColumn, '=',$trxId)
            ->where('Q.DETAIL_TYPE', '=', '2')
            ->orderByDesc('Q.MODIDATE')
            ->get();

        return ['data' => $rows->toArray()];
    }

    // 12. Cetak Radiologi (Command6_Click)
    public function getCetakRadiologi(string $trxId): array
    {
        $rows = DB::table('rs.vRad')
            ->where('medis_id', $trxId)
            ->where('ket', 'SELESAI')
            ->get();

        return ['data' => $rows->toArray()];
    }

    /**
     * Ambil daftar pemeriksaan penunjang lain (echocardiography) berdasarkan transaksi.
     *
     * @return array<int, object>
     */
    private function getPenunjangLain(string $trxId): array
    {
        return DB::table('rs.RS_PERIKSA_ECHO AS A')
            ->leftJoin(
                'rs.RS_PERMINTAAN_PENUNJANG AS B',
                'B.ID_PERMINTAAN',
                '=',
                'A.ID_PERMINTAAN',
            )
            ->leftJoin(
                'rs.RS_PASIEN_MEDIS AS C',
                'C.MEDIS_ID',
                '=',
                'A.MEDIS_ID',
            )
            ->leftJoin('rs.RS_DOKTER AS D', 'D.DR_ID', '=', 'A.DR_ID')
            ->leftJoin('rs.RS_DOKTER AS E', 'E.DR_ID', '=', 'B.DR_PENGIRIM')
            ->select([
                'A.TGL_ECHO AS TGL_PERIKSA',
                DB::raw("'ECHOCARDIOGRAPY' AS TINDAKAN"),
                'A.KESIMPULAN',
                'D.NAME AS DR_PERIKSA',
                'E.NAME AS DR_PENGIRIM',
            ])
            ->where('A.MEDIS_ID', $trxId)
            ->get()
            ->all();
    }
}