<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;

class CopyRekamMedisService
{
    /**
     * @var array<int, string>
     */
    private const SUBJEKTIF_COLUMNS = [
        'KELUHAN_UTAMA',
        'RPS',
        'RPD',
        'RPK',
        'INFORMASI_LAIN',
    ];

    /**
     * @var array<int, string>
     */
    private const OBJEKTIF_COLUMNS = [
        'PF_KEPALA',
        'PF_LEHER',
        'PF_COR',
        'PF_PULMO',
        'PF_ABDOMEN',
        'PF_EKSTREMIS',
        'PF_STATUS_LOKALIS',
        'PF_PEM_LAIN',
    ];

    /**
     * Copy subjektif fields (KELUHAN_UTAMA, RPS, RPD, RPK, INFORMASI_LAIN) from source TRX_ID to target TRX_ID.
     *
     * @param  array{source_trx_id?: string, target_trx_id?: string}  $params
     * @return array{status: bool, data?: array<string, mixed>}
     */
    public function copySubjektif(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));

        $payload = $this->copyRsPeriksaColumns($sourceTrxId, $targetTrxId, self::SUBJEKTIF_COLUMNS);

        if ($payload === null) {
            return ['status' => false];
        }

        return ['status' => true, 'data' => $payload];
    }

    /**
     * Copy objektif fields (PF_*) from source TRX_ID to target TRX_ID.
     *
     * @param  array{source_trx_id?: string, target_trx_id?: string}  $params
     * @return array{status: bool, data?: array<string, mixed>}
     */
    public function copyObjektif(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));

        $payload = $this->copyRsPeriksaColumns($sourceTrxId, $targetTrxId, self::OBJEKTIF_COLUMNS);

        if ($payload === null) {
            return ['status' => false];
        }

        return ['status' => true, 'data' => $payload];
    }

    /**
     * Copy active diagnoses from source visit to target visit and sync RS_MEDICAL_RECORD.
     *
     * @param  array{source_trx_id?: string, target_trx_id?: string, pasien_id?: string, dr_id?: string, user_id?: string, perawatan?: string}  $params
     * @return array{status: bool, copied: int}
     */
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

        if ($sourceTrxId === '' || $targetTrxId === '') {
            return ['status' => false, 'copied' => 0];
        }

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
        ): void {
            DB::table('rs.RS_DIAGNOSA_DOKTER')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->update(['ACTIVE' => 0]);

            $noSeq = (int) (DB::table('rs.RS_DIAGNOSA')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->max('SEQ_NO') ?? 0);

            foreach ($sources as $row) {
                $diagnosa = trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? ''));
                if ($diagnosa === '' || $diagnosa === '....') {
                    continue;
                }

                $noSeq++;
                $ps = $copied === 0 ? 1 : 0;

                DB::table('rs.RS_DIAGNOSA')->insert([
                    'DIAGNOSA_ID' => $targetTrxId,
                    'SEQ_NO' => $noSeq,
                    'DIAGNOSA' => $diagnosa,
                    'DIAGNOSA_TYPE' => $diagnosaType,
                    'DR_ID' => $drId,
                    'DT_DIAGNOSA' => $now,
                    'MODIBY' => $userId,
                    'MODIDATE' => $this->currentDbTimestamp(),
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
                    'MODIDATE' => $this->currentDbTimestamp(),
                    'PS' => $ps,
                    'APPROVED' => 0,
                    'ACTIVE' => 1,
                ]);

                $copied++;
            }

            if ($copied === 0) {
                return;
            }

            DB::table('rs.RS_MEDICAL_RECORD')
                ->where('DIAGNOSA_ID', $targetTrxId)
                ->delete();

            if ($pasienId === '') {
                return;
            }

            $intSeqNo = (int) (DB::table('rs.RS_MEDICAL_RECORD')
                ->where('PASIEN_ID', $pasienId)
                ->max('SEQ_NO') ?? 0) + 1;

            foreach ($sources as $row) {
                $diagnosa = trim((string) ($row->DIAGNOSA ?? $row->diagnosa ?? ''));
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
                    'MODIDATE' => $this->currentDbTimestamp(),
                    'DIAGNOSA_ID' => $targetTrxId,
                    'SEQ_NO1' => $intSeqNo,
                ]);

                $intSeqNo++;
            }
        });

        return ['status' => $copied > 0, 'copied' => $copied];
    }

    /**
     * Copy active doctor procedures from source visit to target visit.
     *
     * @param  array{source_trx_id?: string, target_trx_id?: string, dr_id?: string, procedures?: array<int, string>}  $params
     * @return array{status: bool, copied: int}
     */
    public function copyProcedure(array $params): array
    {
        $sourceTrxId = trim((string) ($params['source_trx_id'] ?? ''));
        $targetTrxId = trim((string) ($params['target_trx_id'] ?? ''));
        $drId = trim((string) ($params['dr_id'] ?? ''));

        if ($targetTrxId === '') {
            return ['status' => false, 'copied' => 0];
        }

        $inputProcedures = array_values(array_filter(
            array_map(static fn ($nama) => trim((string) $nama), (array) ($params['procedures'] ?? [])),
            static fn ($nama) => $nama !== '',
        ));

        if ($inputProcedures === [] && $sourceTrxId !== '') {
            $inputProcedures = DB::table('rs.RS_PROCEDURE_PASIEN_DOKTER')
                ->where('TRX_ID', $sourceTrxId)
                ->where('ACTIVE', 1)
                ->get(['NAMA'])
                ->map(static fn ($row) => trim((string) ($row->NAMA ?? $row->nama ?? '')))
                ->filter(static fn ($nama) => $nama !== '')
                ->values()
                ->all();
        }

        if ($inputProcedures === []) {
            return ['status' => false, 'copied' => 0];
        }

        DB::transaction(function () use ($targetTrxId, $drId, $inputProcedures): void {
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
                    'MODIDATE' => $this->currentDbTimestamp(),
                    'NAMA' => $nama,
                    'ACTIVE' => 1,
                ]);
            }
        });

        return ['status' => true, 'copied' => count($inputProcedures)];
    }

    /**
     * Fetch selected columns from RS_PERIKSA for source TRX_ID and upsert into target TRX_ID.
     *
     * @param  array<int, string>  $columns
     * @return array<string, mixed>|null
     */
    private function copyRsPeriksaColumns(string $sourceTrxId, string $targetTrxId, array $columns): ?array
    {
        if ($sourceTrxId === '' || $targetTrxId === '') {
            return null;
        }

        $source = DB::table('rs.RS_PERIKSA')
            ->select($columns)
            ->where('TRX_ID', $sourceTrxId)
            ->first();

        if (! $source) {
            return null;
        }

        $payload = [];
        $hasNonEmpty = false;

        foreach ($columns as $column) {
            $lowerKey = strtolower($column);
            $value = $source->{$column} ?? $source->{$lowerKey} ?? null;

            if (is_string($value) && trim($value) !== '') {
                $hasNonEmpty = true;
            } elseif ($value !== null && ! is_string($value)) {
                $hasNonEmpty = true;
            }

            $payload[$column] = $value;
        }

        if (! $hasNonEmpty) {
            return null;
        }

        DB::transaction(function () use ($targetTrxId, $payload): void {
            $exists = DB::table('rs.RS_PERIKSA')
                ->where('TRX_ID', $targetTrxId)
                ->exists();

            if ($exists) {
                DB::table('rs.RS_PERIKSA')
                    ->where('TRX_ID', $targetTrxId)
                    ->update($payload);

                return;
            }

            DB::table('rs.RS_PERIKSA')->insert([
                'TRX_ID' => $targetTrxId,
                ...$payload,
            ]);
        });

        return $payload;
    }

    private function currentDbTimestamp(): mixed
    {
        return DB::getDriverName() === 'sqlsrv'
            ? DB::raw('GETDATE()')
            : now()->format('Y-m-d H:i:s');
    }
}
