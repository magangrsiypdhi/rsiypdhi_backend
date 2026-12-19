<?php

namespace App\Http\Services\AsesmenAwal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsesmenLanjutanService
{
    public function resolveBannerContext(string $pasienId, string $medisId = ''): array
    {
        $cleanId = trim($pasienId);
        $cleanMedisId = trim($medisId);
        $bannerCacheKey = "banner_pasien:{$cleanId}:{$cleanMedisId}";

        $cachedBanner = Cache::store('file')->get($bannerCacheKey);
        if (is_array($cachedBanner)) {
            $resolvedPasienId = trim((string) ($cachedBanner['patient']['pasienId'] ?? $cleanId));
            $resolvedMedisId = $cleanMedisId !== ''
                ? $cleanMedisId
                : trim((string) ($cachedBanner['visit']['transactionNo'] ?? ''));

            return [
                'pasienId' => $resolvedPasienId !== '' ? $resolvedPasienId : $cleanId,
                'medisId' => $resolvedMedisId,
            ];
        }

        $pasien = DB::table(DB::raw('RS_PASIEN WITH (NOLOCK)'))
            ->where('PASIEN_ID', $cleanId)
            ->orWhere('NO_RM', $cleanId)
            ->select(['PASIEN_ID as pasien_id'])
            ->first();

        $resolvedPasienId = trim((string) ($pasien->pasien_id ?? $cleanId));
        $resolvedMedisId = $cleanMedisId;

        if ($resolvedMedisId === '') {
            $medis = DB::table(DB::raw('RS_PASIEN_MEDIS WITH (NOLOCK)'))
                ->where('PASIEN_ID', $resolvedPasienId)
                ->orderByDesc('DATETIME_MEDIS')
                ->orderByDesc('MEDIS_ID')
                ->select(['MEDIS_ID as medis_id'])
                ->first();

            $resolvedMedisId = trim((string) ($medis->medis_id ?? ''));
        }

        return [
            'pasienId' => $resolvedPasienId,
            'medisId' => $resolvedMedisId,
        ];
    }

    public function getDetail(string $pasienId, string $medisId = ''): array
    {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx['pasienId'];
        $resolvedMedisId = $ctx['medisId'];

        $cacheKey = "asesmen_lanjutan:{$resolvedPasienId}:{$resolvedMedisId}";

        return Cache::store('file')->remember($cacheKey, 60, function () use ($resolvedPasienId, $resolvedMedisId) {
            $row = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                ->select([
                    'TRX_ID as trx_id',
                    'JENIS_RESIKO_JATUH as jenis_resiko_jatuh',
                    'NILAI_RESIKO_JATUH as nilai_resiko_jatuh',
                    'KET_RESIKO_JATUH as ket_resiko_jatuh',
                    'TINDAKAN_RESIKO_JATUH as tindakan_resiko_jatuh',
                ])
                ->first();

            $isSaved = $row !== null;

            return [
                'meta' => [
                    'pasienId' => $resolvedPasienId,
                    'medisId' => $resolvedMedisId,
                ],
                'isSaved' => $isSaved,
                'jenisResikoJatuh' => trim((string) ($row->jenis_resiko_jatuh ?? '')),
                'nilaiResikoJatuh' => trim((string) ($row->nilai_resiko_jatuh ?? '')),
                'ketResikoJatuh' => trim((string) ($row->ket_resiko_jatuh ?? '')),
                'tindakanResikoJatuh' => trim((string) ($row->tindakan_resiko_jatuh ?? '')),
                'raw' => [
                    'JENIS_RESIKO_JATUH' => trim((string) ($row->jenis_resiko_jatuh ?? '')),
                    'NILAI_RESIKO_JATUH' => trim((string) ($row->nilai_resiko_jatuh ?? '')),
                    'KET_RESIKO_JATUH' => trim((string) ($row->ket_resiko_jatuh ?? '')),
                    'TINDAKAN_RESIKO_JATUH' => trim((string) ($row->tindakan_resiko_jatuh ?? '')),
                ],
            ];
        });
    }

    public function save(string $pasienId, string $medisId, array $input, string $userId = 'SYSTEM'): void
    {
        $ctx = $this->resolveBannerContext($pasienId, $medisId);
        $resolvedPasienId = $ctx['pasienId'];
        $resolvedMedisId = $ctx['medisId'];

        $tindakan = trim((string) ($input['tindakanResikoJatuh'] ?? ''));

        DB::transaction(function () use ($resolvedMedisId, $tindakan, $userId) {
            $exists = DB::table(DB::raw('RS_ASS_RAWAT_JALAN WITH (NOLOCK)'))
                ->whereRaw('LTRIM(RTRIM(TRX_ID)) = ?', [$resolvedMedisId])
                ->exists();

            $payload = [
                'TINDAKAN_RESIKO_JATUH' => $tindakan,
                'MODIBY' => $userId,
                'MODIDATE' => DB::raw('GETDATE()'),
            ];

            if (! $exists) {
                $payload['TGL_ASSESMEN'] = DB::raw('GETDATE()');
            }

            DB::table('RS_ASS_RAWAT_JALAN')->updateOrInsert(
                ['TRX_ID' => $resolvedMedisId],
                $payload
            );
        });

        Cache::store('file')->forget("asesmen_lanjutan:{$resolvedPasienId}:{$resolvedMedisId}");
    }
}