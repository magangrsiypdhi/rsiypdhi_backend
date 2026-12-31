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

    public function getPasienListDokter(array $params)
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

        $union = $queryRJBayar->union($queryRJBelumBayar);
        $query = DB::query()->fromSub($union, 'X');

        $total = (clone $query)->count();

        $data = $query
            ->orderByDesc('DATETIME')
            ->orderByDesc('TRXID')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data' => $data,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
            ],
        ];
    }

    public function getDetailRiwayatKunjunganPasien(array $params): array
    {
        $trxId = $params['trx_id'];
        $pasienId = $params['pasien_id'];
        $drId = $params['dr_id'] ?? '';
        $rawat = strtoupper($params['rawat']);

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

        $prosedurDokter = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER AS A')
            ->select(['A.ICD9', 'A.NAMA', 'A.MODIDATE', 'A.MODIBY AS nmDokter'])
            ->where('A.TRX_ID', $trxId)
            ->where('A.ACTIVE', 1)
            ->get();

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
                DB::raw("
                    DIAGNOSA + ' (' +
                    CASE
                        WHEN PENYAKIT_ID IS NULL THEN ''
                        ELSE PENYAKIT_ID
                    END + ')' AS diagnosa
                "),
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

        if (! $resep) {
            $resep = DB::table('rs.RS_RESEP AS Q')
                ->select('Q.NOTE')
                ->where('Q.MEDIS_ID', $trxId)
                ->get();
        }

        $catatanPasien = DB::table('rs.RS_CATATAN_MEDIS_PASIEN')
            ->where('PASIEN_ID', $pasienId)
            ->where('DOKTER_ID', $drId)
            ->where('STATUS', 1)
            ->get();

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

    public function copyDiagnosa(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));
        $pasienId = trim((string) ($params['pasien_id'] ?? ''));
        $drId = trim((string) ($params['dr_id'] ?? ''));
        $userId = trim((string) ($params['user_id'] ?? ''));
        $perawatan = strtoupper(trim((string) ($params['perawatan'] ?? 'RJ')));
        $diagnosaType = $perawatan === 'RJ' ? 2 : 1;
        $now = now()->format('Y-m-d H:i:s');

        $sources = DB::table('rs.RS_DIAGNOSA_DOKTER')
            ->select(['PENYAKIT_ID', 'DIAGNOSA', 'PS'])
            ->where('DIAGNOSA_ID', $sourceTrxId)
            ->where('ACTIVE', 1)
            ->get();

        if ($sources->isEmpty()) {
            return ['status' => false, 'copied' => 0];
        }

        $copied = 0;

        DB::transaction(function () use (
            $sources,
            $targetTrxId,
            $pasienId,
            $drId,
            $userId,
            $diagnosaType,
            $now,
            &$copied,
        ) {
            DB::table('rs.RS_DIAGNOSA_DOKTER')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            $noSeq = (int) (DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->max('SEQ_NO') ?? 0);

            foreach ($sources as $index => $row) {
                $diagnosa = trim((string) ($row->DIAGNOSA ?? ''));
                if ($diagnosa === '' || $diagnosa === '....') {
                    continue;
                }

                $noSeq++;
                $ps = $index === 0 ? 1 : 0;

                DB::table('rs.RS_DIAGNOSA')->insert([
                    'DIAGNOSA_ID' => $targetTrxId,
                    'SEQ_NO' => $noSeq,
                    'DIAGNOSA' => $diagnosa,
                    'DIAGNOSA_TYPE' => $diagnosaType,
                    'DR_ID' => $drId,
                    'DT_DIAGNOSA' => $now,
                    'MODIBY' => $userId,
                    'MODIDATE' => DB::raw('GETDATE()'),
                    'PS' => $ps,
                    'APPROVED' => 0,
                    'ACTIVE' => 1,
                    'STATUS_COPY' => 1,
                ]);

                DB::table('rs.RS_DIAGNOSA_DOKTER')->insert([
                    'DIAGNOSA_ID' => $targetTrxId,
                    'SEQ_NO' => $noSeq,
                    'DIAGNOSA' => $diagnosa,
                    'DIAGNOSA_TYPE' => $diagnosaType,
                    'DR_ID' => $drId,
                    'DT_DIAGNOSA' => $now,
                    'MODIBY' => $userId,
                    'MODIDATE' => DB::raw('GETDATE()'),
                    'PS' => $ps,
                    'APPROVED' => 0,
                    'ACTIVE' => 1,
                ]);

                $copied++;
            }

            DB::table('rs.RS_MEDICAL_RECORD')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->delete();

            $intSeqNo = (int) (DB::table('rs.RS_MEDICAL_RECORD')
                ->where('PASIEN_ID', $pasienId)
                ->max('SEQ_NO') ?? 0) + 1;

            foreach ($sources as $row) {
                $diagnosa = trim((string) ($row->DIAGNOSA ?? ''));
                if ($diagnosa === '' || $diagnosa === '....') {
                    continue;
                }

                DB::table('rs.RS_MEDICAL_RECORD')->insert([
                    'PASIEN_ID' => $pasienId,
                    'SEQ_NO' => $intSeqNo,
                    'DATA_MEDIS' => $diagnosa,
                    'DT_RECORD' => $now,
                    'DR_ID' => $drId,
                    'MODIBY' => $userId,
                    'MODIDATE' => DB::raw('GETDATE()'),
                    'DIAGNOSA_ID' => $targetTrxId,
                    'SEQ_NO1' => $intSeqNo,
                ]);

                $intSeqNo++;
            }
        });

        return ['status' => $copied > 0, 'copied' => $copied];
    }

    public function copyProcedure(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));
        $drId = trim((string) ($params['dr_id'] ?? ''));
        $inputProcedures = array_values(array_filter(
            array_map(static fn ($nama) => trim((string) $nama), (array) ($params['procedures'] ?? [])),
            static fn ($nama) => $nama !== '',
        ));

        if ($inputProcedures === [] && $sourceTrxId !== '') {
            $inputProcedures = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
                ->where('TRX_ID', $sourceTrxId)
                ->where('ACTIVE', 1)
                ->pluck('NAMA')
                ->map(static fn ($nama) => trim((string) $nama))
                ->filter(static fn ($nama) => $nama !== '')
                ->values()
                ->all();
        }

        if ($inputProcedures === []) {
            return ['status' => false, 'copied' => 0];
        }

        DB::transaction(function () use ($targetTrxId, $drId, $inputProcedures) {
            DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
                ->where('TRX_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            DB::table('rs.RS_PROCEDURE_PASIEN')
                ->where('TRX_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            foreach ($inputProcedures as $nama) {
                DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')->insert([
                    'TRX_ID' => $targetTrxId,
                    'MODIBY' => $drId,
                    'MODIDATE' => DB::raw('GETDATE()'),
                    'NAMA' => $nama,
                    'ACTIVE' => 1,
                ]);
            }
        });

        return ['status' => true, 'copied' => count($inputProcedures)];
    }

    public function copySubjektif(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));
        $drId = trim((string) ($params['dr_id'] ?? ''));
        $userId = trim((string) ($params['user_id'] ?? $drId));
        $subjektif = trim((string) ($params['subjektif'] ?? ''));

        if ($subjektif === '' && $sourceTrxId !== '') {
            $subjektif = trim((string) (DB::table('rs.RS_PERIKSA')
                ->where('TRX_ID', $sourceTrxId)
                ->value('PEMERIKSAAN') ?? ''));
        }

        if ($targetTrxId === '' || $subjektif === '') {
            return ['status' => false, 'subjektif' => ''];
        }

        DB::table('rs.RS_PERIKSA')->updateOrInsert(
            ['TRX_ID' => $targetTrxId],
            [
                'DR_ID' => $drId,
                'PEMERIKSAAN' => $subjektif,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ],
        );

        return ['status' => true, 'subjektif' => $subjektif];
    }

    public function copyObjektif(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));
        $drId = trim((string) ($params['dr_id'] ?? ''));
        $userId = trim((string) ($params['user_id'] ?? $drId));
        $objektif = trim((string) ($params['objektif'] ?? ''));

        if ($objektif === '' && $sourceTrxId !== '') {
            $objektif = trim((string) (DB::table('rs.RS_PERIKSA')
                ->where('TRX_ID', $sourceTrxId)
                ->value('PEMERIKSAAN') ?? ''));
        }

        if ($targetTrxId === '' || $objektif === '') {
            return ['status' => false, 'objektif' => ''];
        }

        DB::table('rs.RS_PERIKSA')->updateOrInsert(
            ['TRX_ID' => $targetTrxId],
            [
                'DR_ID' => $drId,
                'PEMERIKSAAN' => $objektif,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ],
        );

        return ['status' => true, 'objektif' => $objektif];
    }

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

        $rows = DB::table('rs.RS_RADIOLOGI AS P')
            ->join($detailTable, 'P.RADIO_ID', '=', 'Q.DETAIL_CODE')
            ->leftJoin('rs.RS_DOKTER AS DR', 'Q.DR_ID', '=', 'DR.DR_ID')
            ->select([
                'P.RADIO_ID',
                'Q.SEQ_NO',
                'P.NAME',
                'DR.NAME AS DOKTER_NAME',
                DB::raw("'RAFIQ' AS PERAWAT_NAME"),
            ])
            ->where($trxColumn, '=', $trxId)
            ->where('Q.DETAIL_TYPE', '=', '2')
            ->orderByDesc('Q.MODIDATE')
            ->get();

        return ['data' => $rows->toArray()];
    }

    public function getLab(array $params): array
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

        $rows = DB::table('rs.RS_LAB_ITEM AS P')
            ->join($detailTable, 'P.LAB_CODE', '=', 'Q.DETAIL_CODE')
            ->leftJoin('rs.RS_DOKTER AS DR', 'Q.DR_ID', '=', 'DR.DR_ID')
            ->select([
                'P.LAB_CODE',
                'P.NAME',
                'Q.NOTE',
                'Q.SEQ_NO',
                'Q.MODIDATE',
                'DR.NAME AS DOKTER_NAME',
                DB::raw("'RAFIQ' AS PERAWAT_NAME"),
            ])
            ->where($trxColumn, '=', $trxId)
            ->where('Q.DETAIL_TYPE', '=', '1')
            ->orderByDesc('Q.MODIDATE')
            ->get();

        Log::info('getlab', ['rows' => $rows]);

        return ['data' => $rows->toArray()];
    }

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