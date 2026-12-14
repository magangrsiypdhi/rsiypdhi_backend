<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RiwayatKunjunganController 
{
    /**
     * GET /api/pasien/{pasienId}/riwayat-kunjungan?dr_id=...
     */
    public function index(Request $request, string $pasienId): JsonResponse
    {
        $drId = (string) $request->query('dr_id', '');

        $rows = DB::select('EXEC rs.SP_GET_HISTORY_RAWAT_PASIEN_REV1 ?, ?', [
            $pasienId,
            '',
        ]);

        $visits = collect($rows)->map(function ($row) use ($drId) {
            $arr = array_values((array) $row);

            $trxId      = (string) ($arr[0] ?? '');
            $tanggal    = $arr[1] ?? null;
            $rawat      = strtoupper(trim((string) ($arr[2] ?? 'RJ'))); // RJ | RI
            $dokter     = trim((string) ($arr[3] ?? ''));
            $unit       = trim((string) ($arr[4] ?? ''));
            $rowDrId    = trim((string) ($arr[5] ?? ''));
            $statusKons = trim((string) ($arr[6] ?? ''));

            $type = $rawat === 'RI' ? 'RI' : 'RJ';
            if (stripos($unit, 'UGD') !== false || stripos($unit, 'IGD') !== false) {
                $type = 'UGD';
            }

            $unitLabel = $unit . ($statusKons !== '' ? ' (KONSUL)' : '');

            return [
                'id'         => $trxId,
                'visitedAt'  => $tanggal ? Carbon::parse($tanggal)->toIso8601String() : '',
                'unit'       => $unitLabel,
                'doctor'     => $dokter,
                'number'     => "{$rawat}-{$trxId}",
                'type'       => $type,
                'isMyDoctor' => $drId !== '' && strcasecmp($rowDrId, $drId) === 0,
            ];
        })->values();

        return response()->json([
            'data' => $visits,
        ]);
    }

    /**
     * GET /api/pasien/{pasienId}/riwayat-kunjungan/{trxId}?type=RJ&dr_id=...
     */
    public function show(Request $request, string $pasienId, string $trxId): JsonResponse
    {
        $rawat = strtoupper((string) $request->query('type', 'RJ'));
        $drId  = (string) $request->query('dr_id', '');

        // Info header kunjungan (tanggal, unit, dokter) untuk melengkapi kunjunganData
        $tanggalKunjungan = '';
        $unitKunjungan    = '';
        $dokterKunjungan  = '';

        if ($rawat === 'RI') {
            $opname = DB::table('rs.RS_PASIEN_OPNAME')
                ->select(['TGL_MASUK', 'KAMAR_ID', 'DPJP'])
                ->where('OPNAME_ID', $trxId)
                ->first();

            if ($opname) {
                $tanggalKunjungan = isset($opname->TGL_MASUK)
                    ? Carbon::parse($opname->TGL_MASUK)->format('Y-m-d H:i')
                    : '';
                $unitKunjungan   = (string) ($opname->KAMAR_ID ?? 'Rawat Inap');
                $dokterKunjungan = (string) ($opname->DPJP ?? '');
            }
        } else {
            $medis = DB::table('rs.RS_PASIEN_MEDIS as A')
                ->leftJoin('rs.RS_DOKTER as B', 'A.DR_ID', '=', 'B.DR_ID')
                ->leftJoin('rs.RS_POLIKLINIK as C', 'A.POLI_ID', '=', 'C.POLI_ID')
                ->select(['A.DATETIME_MEDIS', 'B.NAME as DOKTER', 'C.NAME as POLI'])
                ->where('A.MEDIS_ID', $trxId)
                ->first();

            if ($medis) {
                $tanggalKunjungan = isset($medis->DATETIME_MEDIS)
                    ? Carbon::parse($medis->DATETIME_MEDIS)->format('Y-m-d H:i')
                    : '';
                $unitKunjungan   = (string) ($medis->POLI ?? '');
                $dokterKunjungan = (string) ($medis->DOKTER ?? '');
            }
        }

        // 1. Pemeriksaan & Catatan Tambahan Rehabilitasi (cekPemeriksaan)
        $periksa = DB::table('rs.RS_PERIKSA as A')
            ->leftJoin('rs.RS_DOKTER as B', 'A.DR_ID', '=', 'B.DR_ID')
            ->select([
                'B.NAME as DOKTER',
                'A.PEMERIKSAAN',
                'A.KELUHAN_UTAMA',
                'A.RPS',
                'A.RPD',
                'A.RPK',
                'A.INFORMASI_LAIN',
                'A.PF_KEPALA',
                'A.PF_LEHER',
                'A.PF_COR',
                'A.PF_PULMO',
                'A.PF_ABDOMEN',
                'A.PF_EKSTREMIS',
                'A.PF_STATUS_LOKALIS',
                'A.PF_PEM_LAIN',
                'A.REHAB_ANJURAN',
                'A.REHAB_EVALUASI',
                'A.REHAB_SUSPEK_PENYAKIT_KERJA',
                'A.REHAB_FREKUENSI_TINDAKAN_SIKLUS',
                'A.REHAB_TINDAKAN',
            ])
            ->where('A.TRX_ID', $trxId)
            ->first();

        if ($periksa && !empty($periksa->DOKTER)) {
            $dokterKunjungan = (string) $periksa->DOKTER;
        }

        $subjective = collect([
            $periksa->KELUHAN_UTAMA ?? null,
            $periksa->RPS ?? null,
            $periksa->RPD ?? null,
            $periksa->RPK ?? null,
            $periksa->INFORMASI_LAIN ?? null,
        ])->filter()->implode(' | ');

        $objective = $periksa->PEMERIKSAAN ?? '';
        if ($objective === '' && $periksa) {
            $objective = collect([
                $periksa->PF_KEPALA ?? null,
                $periksa->PF_LEHER ?? null,
                $periksa->PF_COR ?? null,
                $periksa->PF_PULMO ?? null,
                $periksa->PF_ABDOMEN ?? null,
                $periksa->PF_EKSTREMIS ?? null,
                $periksa->PF_STATUS_LOKALIS ?? null,
                $periksa->PF_PEM_LAIN ?? null,
            ])->filter()->implode(', ');
        }

        // 2. Diagnosa (cekDiagnosa & cekDiagnosaCoding)
        $diagRows = DB::table('rs_diagnosa_dokter')
            ->select(['PENYAKIT_ID', 'DIAGNOSA', 'PS'])
            ->where('DIAGNOSA_ID', $trxId)
            ->where('ACTIVE', 1)
            ->get();

        if ($diagRows->isEmpty()) {
            $diagRows = DB::table('rs_diagnosa')
                ->select(['PENYAKIT_ID', 'DIAGNOSA', 'PS'])
                ->where('DIAGNOSA_ID', $trxId)
                ->where(function ($q) {
                    $q->where('ACTIVE', '<>', 0)->orWhereNull('ACTIVE');
                })
                ->get();
        }

        $diagnosisData = $diagRows->values()->map(function ($d, $idx) {
            return [
                'urutan' => $idx + 1,
                'kode'   => (string) ($d->PENYAKIT_ID ?: 'NON-ICD'),
                'nama'   => (string) ($d->DIAGNOSA ?? ''),
                'tipe'   => ((int) ($d->PS ?? 0) === 1 || $idx === 0) ? 'Primer' : 'Sekunder',
            ];
        })->all();

        // 3. Prosedur (cekProsedurDokter & cekProsedur)
        $procRow = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
            ->select(['ICD9', 'NAMA'])
            ->where('TRX_ID', $trxId)
            ->where('ACTIVE', 1)
            ->first();

        if (!$procRow) {
            $procRow = DB::table('rs.RS_PROCEDURE_PASIEN')
                ->select(['ICD9', 'NAMA'])
                ->where('TRX_ID', $trxId)
                ->where(function ($q) {
                    $q->where('ACTIVE', '<>', 0)->orWhereNull('ACTIVE');
                })
                ->first();
        }

        $prosedurData = [
            'nama' => (string) ($procRow->NAMA ?? 'Tidak ada prosedur'),
            'kode' => (string) ($procRow->ICD9 ?? ''),
        ];

        // 4. Tindakan Medis (cekTindakan)
        $tindakanTable = $rawat === 'RI' ? 'RS_OPNAME_TINDAKAN' : 'RS_MEDIS_TINDAKAN';
        $tindakanCol   = $rawat === 'RI' ? 'OPNAME_ID' : 'MEDIS_ID';

        $tindakanRows = DB::table("{$tindakanTable} as P")
            ->leftJoin('RS_TINDAKAN as Q', 'P.TINDAKAN_ID', '=', 'Q.TINDAKAN_ID')
            ->select([
                'P.TINDAKAN_ID',
                'Q.NAME as TINDAKAN_NAME',
                DB::raw('CASE WHEN P.DR_ID IS NOT NULL THEN P.DR_ID ELSE P.PERAWAT_ID END as PETUGAS_NAME'),
                'P.NOTE',
                'P.DATE_TIME',
            ])
            ->where("P.{$tindakanCol}", $trxId)
            ->orderByDesc('P.DATE_TIME')
            ->get();

        $tindakanMedisData = $tindakanRows->values()->map(function ($t, $idx) {
            return [
                'id'         => "{$t->TINDAKAN_ID}-{$idx}",
                'nama'       => trim(($t->TINDAKAN_NAME ?? '') . " ({$t->TINDAKAN_ID})"),
                'petugas'    => (string) ($t->PETUGAS_NAME ?? ''),
                'keterangan' => (string) ($t->NOTE ?? ''),
                'waktu'      => $t->DATE_TIME ? Carbon::parse($t->DATE_TIME)->format('d-M-Y H:i:s') : '',
            ];
        })->all();

        // 5. e-Resep (cekResep)
        $eResepData = [];
        $antriResep = DB::table('RS_ANTRI_RESEP')->where('RESEP_ID', $trxId)->first();

        if ($antriResep && !empty($antriResep->RESEP ?? $antriResep->resep)) {
            $eResepData[] = [
                'id'    => "antri-{$trxId}",
                'resep' => (string) ($antriResep->RESEP ?? $antriResep->resep),
                'signa' => 'e-Resep Elektronik',
            ];
        } else {
            $resepNotes = DB::table('rs.RS_RESEP')
                ->where('MEDIS_ID', $trxId)
                ->whereNotNull('Note')
                ->get();

            foreach ($resepNotes as $idx => $r) {
                $eResepData[] = [
                    'id'    => "resep-{$trxId}-{$idx}",
                    'resep' => (string) $r->Note,
                    'signa' => '',
                ];
            }
        }

        // 6. Catatan Penting (CekCatatanPasien & Alergi di RS_PASIEN)
        $alergi = DB::table('rs.RS_PASIEN')
            ->where('PASIEN_ID', $pasienId)
            ->value('ALERGI');

        $catatanDokter = $drId !== ''
            ? DB::table('RS_CATATAN_MEDIS_PASIEN')
                ->where('PASIEN_ID', $pasienId)
                ->where('DOKTER_ID', $drId)
                ->where('STATUS', 1)
                ->value('CATATAN')
            : null;

        $catatanPenting = collect([
            !empty($alergi) ? "Alergi: {$alergi}" : null,
            !empty($catatanDokter) ? "Catatan Dokter: {$catatanDokter}" : null,
        ])->filter()->implode(' | ');

        // 7. SEP & Tarif (cekTarif)
        $sepRow = DB::table('rs.INA_PASIEN as A')
            ->leftJoin('rs.INA_GROUPER as B', 'A.nomor_sep', '=', 'B.NOSEP')
            ->leftJoin('rs.INA_DATA_KLAIM as C', 'A.nomor_sep', '=', 'C.nomor_sep')
            ->select([
                'A.nomor_sep',
                'B.TOTAL as TARIF_CBG',
                DB::raw('
                    COALESCE(CAST(C.prosedur_non_bedah AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.konsultasi AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.tenaga_ahli AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.keperawatan AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.penunjang AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.radiologi AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.laboratorium AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.pelayanan_darah AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.rehabilitasi AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.kamar AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.rawat_intensif AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.obat AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.alkes AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.bmhp AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.sewa_alat AS DECIMAL(18,2)), 0) +
                    COALESCE(CAST(C.prosedur_bedah AS DECIMAL(18,2)), 0) AS TARIF_RS
                '),
            ])
            ->where('A.TRXID', $trxId)
            ->first();

        $tarifRs  = (float) ($sepRow->TARIF_RS ?? 0);
        $tarifCbg = (float) ($sepRow->TARIF_CBG ?? 0);

        if ($tarifRs == 0.0) {
            $tarifRs = (float) DB::table('RS_TRX_PASIEN')
                ->where('TRX_ID', $trxId)
                ->sum('TRX_AMOUNT');
        }

        $assessmentText = collect($diagnosisData)->map(fn ($d) => "[{$d['kode']}] {$d['nama']}")->implode(', ');
        $planText       = collect($eResepData)->pluck('resep')->implode('; ');

        return response()->json([
            'data' => [
                'kunjunganData' => [
                    'noKunjungan' => "{$rawat}-{$trxId}",
                    'tanggal'     => $tanggalKunjungan,
                    'unit'        => $unitKunjungan,
                    'dokter'      => $dokterKunjungan,
                    'soap'        => [
                        's' => $subjective !== '' ? $subjective : '',
                        'o' => $objective !== '' ? $objective : 'Tidak ada catatan pemeriksaan',
                        'a' => $assessmentText !== '' ? $assessmentText : 'Belum ada diagnosa',
                        'p' => $planText !== '' ? $planText : 'Tidak ada resep',
                    ],
                    'catatanTambahan' => [
                        'anjuranRehabilitasi'  => (string) ($periksa->REHAB_ANJURAN ?? ''),
                        'evaluasi'             => (string) ($periksa->REHAB_EVALUASI ?? ''),
                        'suspekPak'            => (string) ($periksa->REHAB_SUSPEK_PENYAKIT_KERJA ?? ''),
                        'frekuensiSiklus'      => (string) ($periksa->REHAB_FREKUENSI_TINDAKAN_SIKLUS ?? ''),
                        'tindakanRehabilitasi' => (string) ($periksa->REHAB_TINDAKAN ?? ''),
                    ],
                ],
                'tindakanMedisData'  => $tindakanMedisData,
                'eResepData'         => $eResepData,
                'catatanPentingData' => $catatanPenting !== '' ? $catatanPenting : 'Tidak ada catatan khusus',
                'diagnosisData'      => $diagnosisData,
                'prosedurData'       => $prosedurData,
                'sepData'            => [
                    'nomor'       => (string) ($sepRow->nomor_sep ?? 'Non-SEP / Umum'),
                    'tarifRs'     => 'Rp ' . number_format($tarifRs, 0, ',', '.'),
                    'tarifInaCbg' => 'Rp ' . number_format($tarifCbg, 0, ',', '.'),
                ],
            ],
        ]);
    }
}