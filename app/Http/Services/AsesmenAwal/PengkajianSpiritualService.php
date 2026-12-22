<?php

namespace App\Http\Services\AsesmenAwal;

use App\Http\Services\BannerPasienService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PengkajianSpiritualService
{
    public function __construct(
        private BannerPasienService $bannerPasienService
    ) {}

    public function getDetail(string $pasienId, string $medisId = ''): array
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $banner = $this->bannerPasienService->getBannerData($cleanId, $cleanMedisId);

        $resolvedPasienId = trim((string) ($banner['patient']['pasienId'] ?? $cleanId));
        $resolvedMedisId = $cleanMedisId !== ''
            ? $cleanMedisId
            : trim((string) ($banner['visit']['transactionNo'] ?? ''));

        $cacheKey = "pengkajian_spiritual:{$resolvedPasienId}:{$resolvedMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($resolvedPasienId, $resolvedMedisId) {
            $row = Cache::store('file')->remember(
                "rs_ass_rawat_jalan:{$resolvedMedisId}",
                60,
                function () use ($resolvedMedisId): ?array {
                    $result = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                        ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                        ->first();

                    return $result ? (array) $result : null;
                }
            );

            $wajibIbadahRaw = strtolower(trim((string) ($row['WAJIB_IBADAH'] ?? $row['wajib_ibadah'] ?? '')));
            $halanganRaw = strtolower(trim((string) ($row['HALANGAN'] ?? $row['halangan'] ?? '')));
            $thoharohRaw = strtolower(trim((string) ($row['THOHAROH'] ?? $row['thoharoh'] ?? '')));
            $sholatRaw = strtolower(trim((string) ($row['SHOLAT'] ?? $row['sholat'] ?? '')));

            $diagnosaRaw = trim((string) ($row['DIAGNOSA_SPIRITUAL'] ?? $row['diagnosa_spiritual'] ?? ''));
            $diagnosaLower = strtolower($diagnosaRaw);
            $diagnosaJenis = 'standar';
            $diagnosaLainnya = '';

            if ($diagnosaRaw === '' || $diagnosaLower === 'bisa melakukan ibadah standar') {
                $diagnosaJenis = 'standar';
            } elseif ($diagnosaLower === 'perlu bimbingan') {
                $diagnosaJenis = 'bimbingan';
            } else {
                $diagnosaJenis = 'lainnya';
                $diagnosaLainnya = $diagnosaRaw;
            }

            $bimbinganRaw = trim((string) ($row['BIMBINGAN'] ?? $row['bimbingan'] ?? ''));
            $bimbinganLower = strtolower($bimbinganRaw);
            $bimbinganSpiritual = $bimbinganRaw !== '' && (str_contains($bimbinganLower, 'motivasi') || str_contains($bimbinganLower, 'spiritual'));
            $bimbinganIbadah = $bimbinganRaw !== '' && str_contains($bimbinganLower, 'ibadah');

            $nilaiKeyakinanRaw = trim((string) ($row['NILAI_KEYAKINAN'] ?? $row['nilai_keyakinan'] ?? ''));
            $hasNilaiKeyakinan = $nilaiKeyakinanRaw !== ''
                && strcasecmp($nilaiKeyakinanRaw, 'tidak') !== 0
                && strcasecmp($nilaiKeyakinanRaw, 'tidak ada') !== 0;
            $nilaiKeyakinanKet = $hasNilaiKeyakinan
                ? trim((string) preg_replace('/^(ya|ada)\s*[:,-]?\s*/i', '', $nilaiKeyakinanRaw))
                : '';

            $tambahanRaw = trim((string) ($row['TAMBAHAN_SPIRITUAL'] ?? $row['tambahan_spiritual'] ?? ''));
            $tambahanList = array_values(array_filter(
                array_map('trim', explode('|', $tambahanRaw)),
                fn (string $v): bool => $v !== ''
            ));

            return [
                'meta' => [
                    'pasienId' => $resolvedPasienId,
                    'medisId' => $resolvedMedisId,
                ],
                'baligh' => $wajibIbadahRaw !== 'belum baligh',
                'halanganIbadah' => $halanganRaw === 'halangan',
                'thoharohBerwudhu' => $thoharohRaw !== 'tayamum',
                'posisiSholat' => in_array($sholatRaw, ['berdiri', 'duduk', 'berbaring'], true) ? $sholatRaw : 'berbaring',
                'diagnosaSpiritual' => $diagnosaJenis,
                'diagnosaSpiritualLainnya' => $diagnosaLainnya,
                'bimbinganSpiritual' => $bimbinganSpiritual,
                'bimbinganIbadah' => $bimbinganIbadah,
                'nilaiKeyakinan' => $hasNilaiKeyakinan,
                'nilaiKeyakinanKeterangan' => $nilaiKeyakinanKet,
                'tambahanSpiritual' => $tambahanList,
                'raw' => [
                    'WAJIB_IBADAH' => trim((string) ($row['WAJIB_IBADAH'] ?? $row['wajib_ibadah'] ?? '')),
                    'HALANGAN' => trim((string) ($row['HALANGAN'] ?? $row['halangan'] ?? '')),
                    'THOHAROH' => trim((string) ($row['THOHAROH'] ?? $row['thoharoh'] ?? '')),
                    'SHOLAT' => trim((string) ($row['SHOLAT'] ?? $row['sholat'] ?? '')),
                    'DIAGNOSA_SPIRITUAL' => $diagnosaRaw,
                    'BIMBINGAN' => $bimbinganRaw,
                    'NILAI_KEYAKINAN' => $nilaiKeyakinanRaw,
                    'TAMBAHAN_SPIRITUAL' => $tambahanRaw,
                ],
            ];
        });
    }

    public function save(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $banner = $this->bannerPasienService->getBannerData($cleanId, $cleanMedisId);

        $resolvedPasienId = trim((string) ($banner['patient']['pasienId'] ?? $cleanId));
        $resolvedMedisId = $cleanMedisId !== ''
            ? $cleanMedisId
            : trim((string) ($banner['visit']['transactionNo'] ?? ''));

        $wajibIbadahDb = filter_var($input['baligh'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? 'baligh'
            : 'belum baligh';

        $halanganDb = filter_var($input['halanganIbadah'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'halangan'
            : 'tidak halangan';

        $thoharohDb = filter_var($input['thoharohBerwudhu'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? 'berwudhu'
            : 'tayamum';

        $allowedSholat = ['berdiri', 'duduk', 'berbaring'];
        $sholatInput = strtolower(trim((string) ($input['posisiSholat'] ?? 'berbaring')));
        $sholatDb = in_array($sholatInput, $allowedSholat, true) ? $sholatInput : 'berbaring';

        $diagnosaJenis = strtolower(trim((string) ($input['diagnosaSpiritual'] ?? 'standar')));
        $diagnosaLainnya = trim((string) ($input['diagnosaSpiritualLainnya'] ?? ''));
        $diagnosaDb = match ($diagnosaJenis) {
            'bimbingan', 'perlu bimbingan' => 'perlu bimbingan',
            'lainnya' => $diagnosaLainnya,
            default => 'bisa melakukan ibadah standar',
        };

        $bimbinganParts = [];
        if (filter_var($input['bimbinganSpiritual'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'motivasi kesembuhan';
        }
        if (filter_var($input['bimbinganIbadah'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $bimbinganParts[] = 'bimbingan ibadah';
        }
        $bimbinganDb = implode(', ', $bimbinganParts);

        $hasNilaiKeyakinan = filter_var($input['nilaiKeyakinan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $nilaiKeyakinanKet = trim((string) ($input['nilaiKeyakinanKeterangan'] ?? ''));
        $nilaiKeyakinanDb = $hasNilaiKeyakinan
            ? trim("ya {$nilaiKeyakinanKet}")
            : 'tidak';

        $tambahanInput = $input['tambahanSpiritual'] ?? [];
        $tambahanClean = is_array($tambahanInput)
            ? array_values(array_filter(array_map('trim', $tambahanInput), fn (string $v): bool => $v !== ''))
            : [];
        $tambahanDb = ! empty($tambahanClean) ? implode('|', $tambahanClean) . '|' : '';

        DB::transaction(function () use (
            $resolvedMedisId,
            $wajibIbadahDb,
            $halanganDb,
            $thoharohDb,
            $sholatDb,
            $diagnosaDb,
            $bimbinganDb,
            $nilaiKeyakinanDb,
            $tambahanDb,
            $userId
        ) {
            $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'WAJIB_IBADAH' => $wajibIbadahDb,
                'HALANGAN' => $halanganDb,
                'THOHAROH' => $thoharohDb,
                'SHOLAT' => $sholatDb,
                'DIAGNOSA_SPIRITUAL' => $diagnosaDb,
                'BIMBINGAN' => $bimbinganDb,
                'NILAI_KEYAKINAN' => $nilaiKeyakinanDb,
                'TAMBAHAN_SPIRITUAL' => $tambahanDb,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if ($rjRow) {
                DB::table('RS_ASS_RAWAT_JALAN')
                    ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                    ->update($payload);
            } else {
                $payload['TRX_ID'] = $resolvedMedisId;
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
                DB::table('RS_ASS_RAWAT_JALAN')->insert($payload);
            }
        });

        Cache::store('file')->forget("rs_ass_rawat_jalan:{$resolvedMedisId}");
        Cache::store('file')->forget("pengkajian_spiritual:{$resolvedPasienId}:{$resolvedMedisId}");
    }
}