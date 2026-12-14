<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RiwayatKunjunganService
{
    public function getDaftarKunjungan(string $pasienId, string $drId = ''): array
    {
        $rows = DB::select('EXEC rs.SP_GET_HISTORY_RAWAT_PASIEN_REV1 ?, ?', [
            $pasienId,
            '',
        ]);

        return array_map(function ($row) use ($drId) {
            $values = array_values((array) $row);

            $trxId      = trim((string) ($values[0] ?? ''));
            $tanggal    = $values[1] ?? null;
            $rawat      = strtoupper(trim((string) ($values[2] ?? 'RJ')));
            $namaDokter = trim((string) ($values[3] ?? ''));
            $unit       = trim((string) ($values[4] ?? ''));
            $dokterId   = trim((string) ($values[5] ?? ''));
            $konsul     = trim((string) ($values[6] ?? ''));

            $type   = strtoupper($unit) === 'UGD' ? 'UGD' : ($rawat === 'RI' ? 'RI' : 'RJ');
            $number = preg_match('/^(RJ|RI)-/i', $trxId) ? $trxId : "{$rawat}-{$trxId}";

            return [
                'id'         => $trxId,
                'visitedAt'  => $tanggal ? date('Y-m-d\TH:i', strtotime((string) $tanggal)) : '',
                'unit'       => $unit . ($konsul !== '' ? ' - KONSUL' : ''),
                'doctor'     => $namaDokter !== '' ? $namaDokter : '-',
                'number'     => $number,
                'type'       => $type,
                'isMyDoctor' => $drId !== '' && $dokterId === trim($drId),
            ];
        }, $rows);
    }

    public function getDetailKunjungan(string $pasienId, string $trxId, string $rawat = 'RJ', string $drId = ''): array
    {
        $normalizedRawat = strtoupper($rawat) === 'RI' ? 'RI' : 'RJ';

        $diagnosis   = $this->getDiagnosa($trxId);
        $tindakan    = $this->getTindakan($trxId, $normalizedRawat);
        $eResep      = $this->getEResep($trxId);
        $pemeriksaan = $this->getPemeriksaanDanCatatanTambahan($trxId, $normalizedRawat, $diagnosis, $tindakan, $eResep);

        return [
            'kunjunganData'      => $pemeriksaan,
            'tindakanMedisData'  => $tindakan,
            'eResepData'         => $eResep,
            'catatanPentingData' => $this->getCatatanPenting($pasienId, $drId),
            'diagnosisData'      => $diagnosis,
            'prosedurData'       => $this->getProsedur($trxId),
            'penunjangData'      => $this->getPenunjang($trxId, $normalizedRawat),
            'sepData'            => $this->getSepDanTarif($trxId),
        ];
    }

    public function getResumeMedisInap(string $pasienId, string $trxId): array
    {
        $opname = DB::selectOne("
            SELECT 
                OPNAME_ID,
                KAMAR_ID,
                DPJP,
                DATETIME_IN,
                DATETIME_OUT,
                STATUS_PULANG
            FROM rs.RS_PASIEN_OPNAME
            WHERE OPNAME_ID = ?
        ", [$trxId]);

        $periksa = DB::selectOne("
            SELECT 
                KELUHAN_UTAMA,
                RPS,
                PEMERIKSAAN
            FROM rs.RS_PERIKSA
            WHERE trx_id = ?
        ", [$trxId]);

        $diagnosa  = $this->getDiagnosa($trxId);
        $tindakan  = $this->getTindakan($trxId, 'RI');
        $penunjang = $this->getPenunjang($trxId, 'RI');
        $resep     = $this->getEResep($trxId);
        $catatan   = $this->getCatatanPenting($pasienId, '');

        $diagMasuk = collect($diagnosa)->firstWhere('tipe', 'Primary');
        $diagAkhir = array_values(array_filter($diagnosa, fn ($d) => $d['tipe'] !== 'Primary'));

        $hasilPenunjang = [];
        foreach ($penunjang['laboratorium'] as $lab) {
            $hasilPenunjang[] = "{$lab->nama}: {$lab->hasil}";
        }
        foreach ($penunjang['radiologi'] as $rad) {
            $hasilPenunjang[] = "{$rad->nama}: {$rad->hasil}";
        }
        foreach ($penunjang['penunjangLain'] as $lain) {
            $tindakanLain     = $lain->TINDAKAN ?? $lain->tindakan ?? 'Penunjang';
            $kesimpulan       = $lain->KESIMPULAN ?? $lain->kesimpulan ?? '-';
            $hasilPenunjang[] = "{$tindakanLain}: {$kesimpulan}";
        }

        $tindakanList = array_map(fn ($t) => $t['nama'], $tindakan);

        $prosedurAll = DB::select("
            SELECT ICD9 AS kode, NAMA AS nama
            FROM rs.RS_PROCEDURE_PASIEN
            WHERE TRX_ID = ? AND (ACTIVE <> 0 OR ACTIVE IS NULL)
        ", [$trxId]);

        foreach ($prosedurAll as $p) {
            $tindakanList[] = "[{$p->kode}] {$p->nama}";
        }

        return [
            'opnameId'            => $opname->OPNAME_ID ?? $trxId,
            'statusPulang'        => $opname->STATUS_PULANG ?? 'Membaik',
            'ruang'               => $opname->KAMAR_ID ?? '-',
            'dpjp'                => $opname->DPJP ?? '-',
            'masuk'               => !empty($opname->DATETIME_IN) ? date('Y-m-d H:i', strtotime($opname->DATETIME_IN)) : '-',
            'keluar'              => !empty($opname->DATETIME_OUT) ? date('Y-m-d H:i', strtotime($opname->DATETIME_OUT)) : 'Masih Dirawat',
            'perjalananPenyakit'  => trim(($periksa->KELUHAN_UTAMA ?? '') . ' ' . ($periksa->RPS ?? '')) ?: 'Tidak ada catatan perjalanan penyakit.',
            'pemeriksaanFisik'    => $periksa->PEMERIKSAAN ?? 'Tidak ada data pemeriksaan fisik.',
            'diagnosaMasuk'       => $diagMasuk ? "{$diagMasuk['kode']} {$diagMasuk['nama']}" : '-',
            'diagnosaAkhir'       => count($diagAkhir) > 0 ? $diagAkhir : $diagnosa,
            'hasilPenunjang'      => $hasilPenunjang,
            'tindakanDanProsedur' => $tindakanList,
            'terapiPulang'        => array_map(fn ($r) => $r['resep'], $resep),
            'catatanPenting'      => $catatan,
        ];
    }

    private function getPemeriksaanDanCatatanTambahan(
        string $trxId,
        string $rawat,
        array $diagnosis,
        array $tindakan,
        array $eResep
    ): array {
        $header = $rawat === 'RI'
            ? DB::selectOne("
                SELECT OPNAME_ID AS no_kunjungan, DATETIME_IN AS tanggal, KAMAR_ID AS unit, DPJP AS dokter
                FROM rs.RS_PASIEN_OPNAME WHERE OPNAME_ID = ?
            ", [$trxId])
            : DB::selectOne("
                SELECT A.MEDIS_ID AS no_kunjungan, A.DATETIME_MEDIS AS tanggal, C.NAME AS unit, A.DR_ID AS dokter
                FROM rs.RS_PASIEN_MEDIS A
                LEFT JOIN rs.RS_POLIKLINIK C ON A.POLI_ID = C.POLI_ID
                WHERE A.MEDIS_ID = ?
            ", [$trxId]);

        $periksa = DB::selectOne("
            SELECT 
                A.PEMERIKSAAN,
                A.KELUHAN_UTAMA,
                A.RPS,
                A.RPD,
                A.RPK,
                A.INFORMASI_LAIN,
                A.REHAB_ANJURAN,
                A.REHAB_EVALUASI,
                A.REHAB_SUSPEK_PENYAKIT_KERJA,
                A.REHAB_FREKUENSI_TINDAKAN_SIKLUS,
                A.REHAB_TINDAKAN
            FROM rs.RS_PERIKSA AS A
            WHERE A.trx_id = ?
        ", [$trxId]);

        $subjektif = collect([
            $periksa->KELUHAN_UTAMA ?? null,
            $periksa->RPS ?? null,
            $periksa->RPD ?? null,
            $periksa->RPK ?? null,
            $periksa->INFORMASI_LAIN ?? null,
        ])->filter()->implode(' | ');

        $assessment = collect($diagnosis)->map(function ($d) {
            $tag = $d['tipe'] === 'Primary' ? 'P' : 'S';
            return "[{$tag}] {$d['kode']} {$d['nama']}";
        })->implode('; ');

        $planParts = array_merge(
            array_map(fn ($t) => $t['nama'], $tindakan),
            array_map(fn ($r) => $r['resep'], $eResep)
        );

        return [
            'noKunjungan' => $header->no_kunjungan ?? $trxId,
            'tanggal'     => !empty($header->tanggal) ? date('Y-m-d H:i', strtotime($header->tanggal)) : '-',
            'unit'        => $header->unit ?? '-',
            'dokter'      => $header->dokter ?? '-',
            'soap'        => [
                's' => $subjektif !== '' ? $subjektif : ($periksa->PEMERIKSAAN ?? '-'),
                'o' => $periksa->PEMERIKSAAN ?? '-',
                'a' => $assessment !== '' ? $assessment : '-',
                'p' => !empty($planParts) ? implode(', ', $planParts) : '-',
            ],
            'catatanTambahan' => [
                'anjuranRehabilitasi'  => $periksa->REHAB_ANJURAN ?? '-',
                'evaluasi'             => $periksa->REHAB_EVALUASI ?? '-',
                'suspekPak'            => $periksa->REHAB_SUSPEK_PENYAKIT_KERJA ?? '-',
                'frekuensiSiklus'      => $periksa->REHAB_FREKUENSI_TINDAKAN_SIKLUS ?? '-',
                'tindakanRehabilitasi' => $periksa->REHAB_TINDAKAN ?? '-',
            ],
        ];
    }

    private function getCatatanPenting(string $pasienId, string $drId): string
    {
        $pasien = DB::selectOne("SELECT ALERGI FROM rs.RS_PASIEN WHERE PASIEN_ID = ?", [$pasienId]);
        $catatanMedis = null;

        if ($drId !== '') {
            $catatanMedis = DB::selectOne("
                SELECT CATATAN FROM rs.RS_CATATAN_MEDIS_PASIEN 
                WHERE PASIEN_ID = ? AND DOKTER_ID = ? AND STATUS = 1
            ", [$pasienId, $drId]);
        }

        $catatanDokter = DB::selectOne("
            SELECT CATATAN FROM rs.RS_PASIEN_CATATAN_DOKTER WHERE ID_PASIEN = ?
        ", [$pasienId]);

        $notes = collect([
            !empty($pasien->ALERGI) ? "Alergi {$pasien->ALERGI}." : null,
            !empty($catatanMedis->CATATAN) ? $catatanMedis->CATATAN : null,
            !empty($catatanDokter->CATATAN) ? $catatanDokter->CATATAN : null,
        ])->filter();

        return $notes->isNotEmpty() ? $notes->implode(' ') : 'Tidak ada catatan khusus atau alergi.';
    }

    private function getDiagnosa(string $trxId): array
    {
        $rows = DB::select("
            SELECT PENYAKIT_ID AS kode, DIAGNOSA AS nama, PS AS is_primary
            FROM rs.rs_diagnosa
            WHERE diagnosa_id = ? AND (active <> 0 OR active IS NULL)
            ORDER BY SEQ_NO ASC
        ", [$trxId]);

        if (empty($rows)) {
            $rows = DB::select("
                SELECT PENYAKIT_ID AS kode, DIAGNOSA AS nama, PS AS is_primary
                FROM rs.rs_diagnosa_dokter
                WHERE diagnosa_id = ? AND active = 1
                ORDER BY SEQ_NO ASC
            ", [$trxId]);
        }

        return array_map(fn ($row, $index) => [
            'urutan' => $index + 1,
            'kode'   => $row->kode ?? '-',
            'nama'   => $row->nama ?? '',
            'tipe'   => ($row->is_primary == 1 || $index === 0) ? 'Primary' : 'Secondary',
        ], $rows, array_keys($rows));
    }

    private function getProsedur(string $trxId): array
    {
        $row = DB::selectOne("
            SELECT TOP 1 ICD9 AS kode, NAMA AS nama
            FROM rs.RS_PROCEDURE_PASIEN
            WHERE TRX_ID = ? AND (ACTIVE <> 0 OR ACTIVE IS NULL)
        ", [$trxId]);

        if (!$row) {
            $row = DB::selectOne("
                SELECT TOP 1 ICD9 AS kode, NAMA AS nama
                FROM rs.RS_PROCEDURE_PASIEN_DOKTER
                WHERE TRX_ID = ? AND active = 1
            ", [$trxId]);
        }

        return [
            'nama' => $row->nama ?? 'Tidak ada prosedur',
            'kode' => $row->kode ?? '-',
        ];
    }

    private function getTindakan(string $trxId, string $rawat): array
    {
        $table = $rawat === 'RI' ? 'RS_OPNAME_TINDAKAN' : 'RS_MEDIS_TINDAKAN';
        $fkCol = $rawat === 'RI' ? 'OPNAME_ID' : 'MEDIS_ID';

        $rows = DB::select("
            SELECT 
                P.TINDAKAN_ID AS kode,
                Q.NAME AS nama,
                COALESCE(P.DR_ID, P.PERAWAT_ID, '-') AS petugas,
                P.NOTE AS keterangan,
                P.DATE_TIME AS waktu
            FROM rs.{$table} P
            LEFT JOIN rs.RS_TINDAKAN Q ON P.TINDAKAN_ID = Q.TINDAKAN_ID
            WHERE P.{$fkCol} = ?
            ORDER BY P.DATE_TIME DESC
        ", [$trxId]);

        return array_map(fn ($r, $idx) => [
            'id'         => (string) ($idx + 1),
            'nama'       => ($r->nama ?? 'Tindakan') . ($r->kode ? " ({$r->kode})" : ''),
            'petugas'    => $r->petugas,
            'keterangan' => $r->keterangan ?? '',
            'waktu'      => $r->waktu ? date('Y-m-d H:i', strtotime($r->waktu)) : '-',
        ], $rows, array_keys($rows));
    }

    private function getEResep(string $trxId): array
    {
        $antri = DB::select("SELECT resep FROM rs.RS_ANTRI_RESEP WHERE resep_id = ?", [$trxId]);

        if (!empty($antri)) {
            return array_map(fn ($r, $idx) => [
                'id'    => 'rx-' . ($idx + 1),
                'resep' => trim((string) ($r->resep ?? '')),
                'signa' => 'Antrian e-Resep',
            ], $antri, array_keys($antri));
        }

        $resep = DB::select("SELECT Note FROM rs.RS_RESEP WHERE MEDIS_ID = ?", [$trxId]);

        return array_map(fn ($r, $idx) => [
            'id'    => 'rx-' . ($idx + 1),
            'resep' => trim((string) ($r->Note ?? '')),
            'signa' => 'Resep Tercatat',
        ], $resep, array_keys($resep));
    }

    private function getPenunjang(string $trxId, string $rawat): array
    {
        $detailTable = $rawat === 'RI' ? 'RS_OPNAME_DETAIL' : 'RS_MEDIS_DETAIL';
        $fkCol       = $rawat === 'RI' ? 'OPNAME_ID' : 'MEDIS_ID';

        $lab = DB::select("
            SELECT P.LAB_CODE AS kode, P.NAME AS nama, Q.NOTE AS hasil, Q.MODIDATE AS waktu
            FROM rs.RS_LAB_ITEM P
            INNER JOIN rs.{$detailTable} Q ON P.LAB_CODE = Q.DETAIL_CODE
            WHERE Q.{$fkCol} = ? AND Q.DETAIL_TYPE = '1'
            ORDER BY Q.MODIDATE DESC
        ", [$trxId]);

        $rad = DB::select("
            SELECT P.RADIO_ID AS kode, P.NAME AS nama, Q.NOTE AS hasil, Q.MODIDATE AS waktu
            FROM rs.RS_RADIOLOGI P
            INNER JOIN rs.{$detailTable} Q ON P.RADIO_ID = Q.DETAIL_CODE
            WHERE Q.{$fkCol} = ? AND Q.DETAIL_TYPE = '2'
            ORDER BY Q.MODIDATE DESC
        ", [$trxId]);

        $lain = DB::select("EXEC rs.SP_GET_RME_PENUNJANG_LAIN ?", [$trxId]);

        return [
            'laboratorium'  => $lab,
            'radiologi'     => $rad,
            'penunjangLain' => $lain,
        ];
    }

    private function getSepDanTarif(string $trxId): array
    {
        $ina = DB::selectOne("
            SELECT 
                A.nomor_sep,
                (
                    ISNULL(CAST(C.prosedur_non_bedah AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.konsultasi AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.tenaga_ahli AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.keperawatan AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.penunjang AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.radiologi AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.laboratorium AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.pelayanan_darah AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.rehabilitasi AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.kamar AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.rawat_intensif AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.obat AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.alkes AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.bmhp AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.sewa_alat AS DECIMAL(18,2)), 0) +
                    ISNULL(CAST(C.prosedur_bedah AS DECIMAL(18,2)), 0)
                ) AS tarif_rs,
                ISNULL(B.TOTAL, 0) AS tarif_cbg
            FROM rs.INA_PASIEN AS A
            LEFT JOIN rs.INA_GROUPER AS B ON A.nomor_sep = B.NOSEP
            LEFT JOIN rs.INA_DATA_KLAIM AS C ON A.nomor_sep = C.nomor_sep
            WHERE A.TRXID = ?
        ", [$trxId]);

        $tarifRs  = (float) ($ina->tarif_rs ?? 0);
        $tarifCbg = (float) ($ina->tarif_cbg ?? 0);

        if ($tarifRs <= 0) {
            $trx = DB::selectOne("SELECT SUM(TRX_AMOUNT) AS total FROM rs.RS_TRX_PASIEN WHERE TRX_ID = ?", [$trxId]);
            $tarifRs = (float) ($trx->total ?? 0);
        }

        return [
            'nomor'       => $ina->nomor_sep ?? 'Non-SEP',
            'tarifRs'     => 'Rp ' . number_format($tarifRs, 0, ',', '.'),
            'tarifInaCbg' => 'Rp ' . number_format($tarifCbg, 0, ',', '.'),
        ];
    }
}