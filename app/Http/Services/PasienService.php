<?php

declare(strict_types=1);

namespace App\Http\Services;

use App\Http\Helpers\PasienHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PasienService
{
    public function __construct(
        private readonly PasienHelper $pasienhelper
    ) {}

    public function getPasienListDokter(array $params): array
    {
        $tanggal = (string) $params['tanggal'];
        $drId = trim((string) ($params['dr_id'] ?? ''));

        $query = DB::table('rs.RS_PASIEN_MEDIS AS A')
            ->select(['B.DR_ID', 'A.POLI_ID', 'B.NAME', 'B.MODIBY', 'B.MODIDATE', 'C.NAME AS POLI_NAME'])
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
        $search = isset($params['search']) && $params['search'] !== '' ? (string) $params['search'] : null;
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, (int) ($params['per_page'] ?? 10));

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

        $paramTanpaCheckIn = (string) (DB::table('rs.RS_PARAM')
            ->where('PARAM_CODE', 'POLI_TANPA_CHECK_IN')
            ->value('PARAM_VALUE') ?? '');

        $isPoliTanpaCheckIn = str_contains($paramTanpaCheckIn, $poliId);

        $checkAss = DB::table('rs.RS_DOKTER_JADWAL')
            ->where('hari', (int) date('w', (int) strtotime($tanggal)))
            ->where('DR_ID', $drId)
            ->value('CHECK_ASSESMEN');

        $wajibAsesmen = ! is_null($checkAss) && (int) $checkAss !== 1;

        $query = match ($status) {
            'belum' => $this->pasienhelper->queryBelumPeriksa($tanggal, $poliId, $drId, $search, $isPoliTanpaCheckIn, $wajibAsesmen),
            'sudah' => $this->pasienhelper->querySudahPeriksa($tanggal, $poliId, $drId, $search, $isPoliTanpaCheckIn),
            'mutasi_ranap' => $this->pasienhelper->queryMutasiRanap($tanggal, $poliId, $drId, $search),
            default => $this->pasienhelper->querySemuaPasien($tanggal, $poliId, $drId, $search),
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
        $pasienId = trim((string) ($params['pasien_id'] ?? ''));
        $drId = trim((string) ($params['dr_id'] ?? ''));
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

        // 2. Diagnosa
        $diagnosaDokter = DB::table('rs.RS_DIAGNOSA_DOKTER')
            ->select(['DIAGNOSA AS diagnosa'])
            ->where('DIAGNOSA_ID', $trxId)
            ->where('ACTIVE', 1)
            ->get()
            ->toArray();

        $diagnosaCoding = DB::table('rs.RS_DIAGNOSA')
            ->select([
                DB::raw("DIAGNOSA + ' (' + CASE WHEN PENYAKIT_ID IS NULL THEN '' ELSE PENYAKIT_ID END + ')' AS diagnosa"),
            ])
            ->where('DIAGNOSA_ID', $trxId)
            ->where(function ($query) {
                $query->where('ACTIVE', '<>', 0)
                    ->orWhereNull('ACTIVE');
            })
            ->get()
            ->toArray();

        // 4. Procedure
        $prosedurDokter = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER AS A')
            ->select([
                'A.ICD9',
                'A.NAMA',
                'A.MODIDATE',
                'A.MODIBY AS nmDokter',
            ])
            ->where('A.TRX_ID', $trxId)
            ->where('A.ACTIVE', 1)
            ->get()
            ->toArray();

        $prosedurCoding = DB::table('rs.RS_PROCEDURE_PASIEN AS A')
            ->select([
                'A.ICD9',
                'A.NAMA',
                'A.MODIDATE',
                'A.MODIBY AS nmDokter',
            ])
            ->where('A.TRX_ID', $trxId)
            ->where(function ($query) {
                $query->where('A.ACTIVE', '<>', 0)
                    ->orWhereNull('A.ACTIVE');
            })
            ->get()
            ->toArray();

        // 6. Tindakan
        $tindakanTable = $rawat === 'RI' ? 'RS_OPNAME_TINDAKAN' : 'RS_MEDIS_TINDAKAN';
        $tindakanForeignKey = $rawat === 'RI' ? 'OPNAME_ID' : 'MEDIS_ID';

        $tindakan = DB::table("rs.{$tindakanTable} AS P")
            ->leftJoin('rs.RS_TINDAKAN AS Q', 'P.TINDAKAN_ID', '=', 'Q.TINDAKAN_ID')
            ->select([
                'P.TINDAKAN_ID AS TINDAKAN',
                'Q.NAME AS TINDAKAN_NAME',
                DB::raw('CASE WHEN P.DR_ID IS NOT NULL THEN P.DR_ID ELSE P.PERAWAT_ID END AS PETUGAS_NAME'),
                'P.NOTE',
                'P.DATE_TIME',
            ])
            ->where("P.{$tindakanForeignKey}", $trxId)
            ->orderByDesc('P.DATE_TIME')
            ->get()
            ->toArray();

        // 7. Resep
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

        // 15. Tarif RS & INA CBG's
        $tarif = $this->getTarif($trxId);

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
            'tarif' => $tarif,
        ];
    }

    // 3. Gunakan Diagnosa (copyDiagnosa_Click)
    public function copyDiagnosa(array $params): array
    {
        $sourceTrxId = (string)$params['source_trx_id'];
        $targetTrxId = (string)$params['target_trx_id'];
        $pasienId = (string)$params['pasien_id'];
        $drId = (string)$params['dr_id'];
        $userId = (string)$params['user_id'];
        $perawatan = strtoupper((string) ($params['perawatan'] ?? 'RJ'));
        $diagnosaType =$perawatan === 'RJ' ? 2 : 1;
        $now = now()->format('Y-m-d H:i:s');

        $sources = DB::table('rs.RS_DIAGNOSA_DOKTER')
            ->select(['PENYAKIT_ID', 'DIAGNOSA', 'PS'])
            ->where('DIAGNOSA_ID', $sourceTrxId)
            ->where('ACTIVE', 1)
            ->get();

        if ($sources->isEmpty()) {
            return ['status' => false, 'copied' => 0];
        }

        DB::transaction(function () use ($sources, $targetTrxId,$pasienId, $drId,$userId, $diagnosaType,$now) {
            DB::table('rs.RS_DIAGNOSA_DOKTER')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            $noSeq = (int) (DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->max('SEQ_NO') ?? 0);

            foreach ($sources as $index =>$row) {
                $diagnosa = trim((string) ($row->DIAGNOSA ?? ''));
                if ($diagnosa === '' ||$diagnosa === '....') {
                    continue;
                }

                $noSeq++;
                $ps =$index === 0 ? 1 : 0;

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
            }

            DB::table('rs.RS_MEDICAL_RECORD')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->delete();

            $intSeqNo = (int) (DB::table('rs.RS_MEDICAL_RECORD')
                ->where('PASIEN_ID', $pasienId)
                ->max('SEQ_NO') ?? 0) + 1;

            foreach ($sources as$row) {
                $diagnosa = trim((string) ($row->DIAGNOSA ?? ''));
                if ($diagnosa === '' ||$diagnosa === '....') {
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

        return ['status' => true, 'copied' => $sources->count()];
    }

    // 5. Gunakan Procedure (copyProcedure_Click)
    public function copyProcedure(array $params): array
    {
        $targetTrxId = (string) $params['target_trx_id'];$drId = (string) $params['dr_id'];$procedures = array_values(array_filter(
            array_map(static fn ($nama) => trim((string) $nama), (array) ($params['procedures'] ?? [])),
            static fn ($nama) =>$nama !== ''
        ));

        if ($procedures === []) {
            return ['status' => false, 'copied' => 0];
        }

        DB::transaction(function () use ($targetTrxId, $drId,$procedures) {
            DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
                ->where('TRX_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            DB::table('rs.RS_PROCEDURE_PASIEN')
                ->where('TRX_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            foreach ($procedures as$nama) {
                DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')->insert([
                    'TRX_ID' => $targetTrxId,
                    'MODIBY' => $drId,
                    'MODIDATE' => DB::raw('GETDATE()'),
                    'NAMA' => $nama,
                    'ACTIVE' => 1,
                ]);
            }
        });

        return ['status' => true, 'copied' => count($procedures)];
    }

    // 9. Menampilkan Laboratorium (cekLab)
    public function getLab(array $params): array
    {
        $rawat = strtoupper((string)$params['rawat']);
        $trxId = (string)$params['trxId'];

        $detailTable =$rawat === 'RI'
            ? 'rs.RS_OPNAME_DETAIL AS Q'
            : 'rs.RS_MEDIS_DETAIL AS Q';

        $trxColumn =$rawat === 'RI'
            ? 'Q.OPNAME_ID'
            : 'Q.MEDIS_ID';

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
        $rows = DB::table('rs.RS_TEMPLAB_REPORT AS a')
            ->leftJoin('rs.RS_TEMPLAB AS b', 'a.ID_LAB', '=', 'b.ID_LAB')
            ->leftJoin('rs.RS_PASIEN AS c', 'b.pasien_id', '=', 'c.pasien_id')
            ->select([
                'a.NO_LAB',
                'a.NM_PERIKSA',
                'a.HASIL',
                'a.KETERANGAN',
                'a.N_RUJUKAN',
                'a.SATUAN',
                'a.NM_PETUGAS',
                'b.RUANGAN',
                'b.UMUR',
                'a.TGL_KIRIM',
                'b.RM',
                'c.NAME AS NAMA',
                'b.DOKTER',
                'b.MEDIS_ID',
            ])
            ->where('b.MEDIS_ID', $trxId)
            ->where('a.publish', 1)
            ->get();

        return ['data' => $rows->toArray()];
    }

    // 11. Menampilkan Radiologi (cekRad)
    public function getRadiologi(array $params): array
    {
        $rawat = strtoupper((string)$params['rawat']);
        $trxId = (string)$params['trxId'];

        $detailTable =$rawat === 'RI'
            ? 'rs.RS_OPNAME_DETAIL AS Q'
            : 'rs.RS_MEDIS_DETAIL AS Q';

        $trxColumn =$rawat === 'RI'
            ? 'Q.OPNAME_ID'
            : 'Q.MEDIS_ID';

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

    // 15. Tarif RS & Tarif INA CBG's (cekTarif)
    public function getTarif(string $trxId): array
    {
        $row = DB::table('rs.INA_PASIEN AS A')
            ->leftJoin('rs.INA_GROUPER AS B', 'A.nomor_sep', '=', 'B.NOSEP')
            ->leftJoin('rs.INA_DATA_KLAIM AS C', 'A.nomor_sep', '=', 'C.nomor_sep')
            ->select([
                'A.nomor_sep',
                'A.TRXID',
                DB::raw('
                    COALESCE(CAST(C.prosedur_non_bedah AS DECIMAL), 0) + COALESCE(CAST(C.konsultasi AS DECIMAL), 0) +
                    COALESCE(CAST(C.tenaga_ahli AS DECIMAL), 0) + COALESCE(CAST(C.keperawatan AS DECIMAL), 0) +
                    COALESCE(CAST(C.penunjang AS DECIMAL), 0) + COALESCE(CAST(C.radiologi AS DECIMAL), 0) +
                    COALESCE(CAST(C.laboratorium AS DECIMAL), 0) + COALESCE(CAST(C.pelayanan_darah AS DECIMAL), 0) +
                    COALESCE(CAST(C.rehabilitasi AS DECIMAL), 0) + COALESCE(CAST(C.kamar AS DECIMAL), 0) +
                    COALESCE(CAST(C.rawat_intensif AS DECIMAL), 0) + COALESCE(CAST(C.obat AS DECIMAL), 0) +
                    COALESCE(CAST(C.alkes AS DECIMAL), 0) + COALESCE(CAST(C.bmhp AS DECIMAL), 0) +
                    COALESCE(CAST(C.sewa_alat AS DECIMAL), 0) + COALESCE(CAST(C.prosedur_bedah AS DECIMAL), 0) AS tarif_rumah_sakit
                '),
                'B.TOTAL AS tarif_cbg',
            ])
            ->where('A.TRXID', $trxId)
            ->first();

        $nomorSep =$row->nomor_sep ?? '';
        $tarifRS = (float) ($row->tarif_rumah_sakit ?? 0);
        $tarifCBG = (float) ($row->tarif_cbg ?? 0);

        if ($tarifRS == 0.0) {$trxRows = DB::table('rs.RS_TRX_PASIEN')
                ->select(['Note', DB::raw('SUM(TRX_AMOUNT) AS jumlah')])
                ->where('TRX_ID', $trxId)
                ->groupBy('NOTE')
                ->distinct()
                ->get();

            $tarifRS = (float)$trxRows->sum('jumlah');
        }

        return [
            'nomor_sep' => $nomorSep,
            'tarif_rs' => $tarifRS,
            'tarif_cbg' => $tarifCBG,
        ];
    }
}