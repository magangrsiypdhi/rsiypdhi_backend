<?php

namespace App\Http\Middleware;

use App\Http\Responses\ErrorResponse;
use App\Http\Services\BannerPasienService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMedisDateIsToday
{
    public function __construct(
        private readonly BannerPasienService $bannerPasienService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Temporary testing bypass. Restore the guard below after testing.
        return $next($request);

        /*
        if ($this->isStandaloneLookup($request)) {
            return $next($request);
        }

        $pasienId = trim((string) $request->route('pasien_id', ''));
        $medisId = $this->resolveMedisId($request);

        if (
            $medisId !== null
            && $this->bannerPasienService->isMedisDateToday($pasienId, $medisId)
        ) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return ErrorResponse::make(
                403,
                'Asesmen Awal dan Entry Pemeriksaan hanya dapat diakses untuk kunjungan medis hari ini.',
            )->toResponse($request);
        }

        $target = '/dashboard/rawat_jalan/pasien/'.rawurlencode($pasienId).'/rekam_medis';
        if ($medisId !== null) {
            $target .= '?medis_id='.rawurlencode($medisId);
        }

        return redirect()->to($target)->with(
            'error',
            'Asesmen Awal dan Entry Pemeriksaan hanya dapat diakses untuk kunjungan medis hari ini.',
        );
        */
    }

    private function resolveMedisId(Request $request): ?string
    {
        $medisIds = [];

        foreach ([
            $request->query('medis_id'),
            $request->input('medis_id'),
            $request->input('medisId'),
            $request->query('trx_id'),
            $request->input('trx_id'),
        ] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                $medisIds[] = trim((string) $candidate);
            }
        }

        $medisIds = array_values(array_unique($medisIds));

        return count($medisIds) === 1 ? $medisIds[0] : null;
    }

    private function isStandaloneLookup(Request $request): bool
    {
        $uri = (string) ($request->route()?->uri() ?? '');

        return str_ends_with($uri, '/master')
            || str_ends_with($uri, '/permasalahan_medis/search');
    }
}
