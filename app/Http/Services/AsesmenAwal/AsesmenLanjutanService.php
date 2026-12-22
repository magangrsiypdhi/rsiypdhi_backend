<?php

namespace App\Http\Services\AsesmenAwal;

use App\Http\Services\BannerPasienService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenLanjutanService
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

        $cacheKey = "asesmen_lanjutan:{$resolvedPasienId}:{$resolvedMedisId}";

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

            $isSaved = $row !== null;
            $jenis = trim((string) ($row['JENIS_RESIKO_JATUH'] ?? $row['jenis_resiko_jatuh'] ?? ''));
            $nilai = trim((string) ($row['NILAI_RESIKO_JATUH'] ?? $row['nilai_resiko_jatuh'] ?? ''));
            $ket = trim((string) ($row['KET_RESIKO_JATUH'] ?? $row['ket_resiko_jatuh'] ?? ''));
            $tindakan = trim((string) ($row['TINDAKAN_RESIKO_JATUH'] ?? $row['tindakan_resiko_jatuh'] ?? ''));

            return [
                'meta' => [
                    'pasienId' => $resolvedPasienId,
                    'medisId' => $resolvedMedisId,
                ],
                'isSaved' => $isSaved,
                'jenisResikoJatuh' => $jenis,
                'nilaiResikoJatuh' => $nilai,
                'ketResikoJatuh' => $ket,
                'tindakanResikoJatuh' => $tindakan,
                'raw' => [
                    'JENIS_RESIKO_JATUH' => $jenis,
                    'NILAI_RESIKO_JATUH' => $nilai,
                    'KET_RESIKO_JATUH' => $ket,
                    'TINDAKAN_RESIKO_JATUH' => $tindakan,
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

        $tindakan = trim((string) ($input['tindakanResikoJatuh'] ?? ''));

        DB::transaction(function () use ($resolvedMedisId, $tindakan, $userId) {
            $rjRow = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                ->select(['TRX_ID'])
                ->first();

            $payload = [
                'TINDAKAN_RESIKO_JATUH' => $tindakan,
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
        Cache::store('file')->forget("asesmen_lanjutan:{$resolvedPasienId}:{$resolvedMedisId}");
    }
}