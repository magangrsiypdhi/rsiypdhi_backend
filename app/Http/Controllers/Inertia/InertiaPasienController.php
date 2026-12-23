<?php

namespace App\Http\Controllers\Inertia;

use App\Http\Services\BannerPasienService;
use App\Http\Services\PasienService;
use App\Models\RsDokter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

class InertiaPasienController extends Controller
{
    public function __construct(
        private readonly PasienService $pasienService,
        private readonly BannerPasienService $bannerPasienService,
    ) {}

    public function list(Request $request): Response
    {
        $user = $request->user();
        $user?->loadMissing(['dokter', 'poliklinik']);

        $tanggal = (string) ($request->query('tanggal') ?: '2026-12-11');
        $poliId = (string) ($request->query('poli_id') ?: ($user?->poliklinik?->poli_id ?: 'PO03'));
        $drId = (string) ($request->query('dokter_id') ?: ($user?->dr_id ?: 'SPPD'));
        $statusPeriksa = (string) ($request->query('status_periksa') ?: 'semua');
        $search = $request->query('search') ? (string) $request->query('search') : null;
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 10)));

        $filters = [
            'dokter_id' => $drId,
            'poli_id' => $poliId,
            'tanggal' => $tanggal,
            'status_periksa' => $statusPeriksa,
            'search' => $search ?? '',
            'page' => $page,
            'per_page' => $perPage,
        ];

        return Inertia::render('pasien/list', [
            'filters' => $filters,
            'patients' => fn () => $this->pasienService->getPasienList([
                'statusPeriksa' => $statusPeriksa,
                'tanggal' => $tanggal,
                'poli_id' => $poliId,
                'dr_id' => $drId,
                'search' => $search,
                'page' => $page,
                'per_page' => $perPage,
            ]),
            'dokters' => fn () => $this->pasienService->getPasienListDokter([
                'tanggal' => $tanggal,
            ])['data'],
            'selectedDokter' => fn () => $drId !== ''
                ? RsDokter::query()->with('poliklinik')->where('DR_ID', $drId)->first()?->toArray()
                : null,
        ]);
    }

    public function rekamMedis(Request $request, string $pasien_id): Response
    {
        $user = $request->user();
        $medisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 10)));
        $drId = (string) ($request->query('dr_id') ?? $user?->dr_id ?? '');

        return Inertia::render('pasien/rekam-medis', [
            'pasien_id' => $pasien_id,
            'banner' => fn () => $this->bannerPasienService->getBannerData($pasien_id, $medisId),
            'riwayatKunjungan' => fn () => $this->pasienService->getRiwayatKunjunganPasien([
                'dr_id' => $drId,
                'pasien_id' => $pasien_id,
                'page' => $page,
                'per_page' => $perPage,
            ]),
        ]);
    }

    public function assesmentAwal(Request $request, string $pasien_id): Response
    {
        $medisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');

        return Inertia::render('pasien/assesment-awal', [
            'pasien_id' => $pasien_id,
            'banner' => fn () => $this->bannerPasienService->getBannerData($pasien_id, $medisId),
        ]);
    }

    public function entryPemeriksaan(Request $request, string $pasien_id): Response
    {
        $medisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');

        return Inertia::render('pasien/entry-pemeriksaan', [
            'pasien_id' => $pasien_id,
            'banner' => fn () => $this->bannerPasienService->getBannerData($pasien_id, $medisId),
        ]);
    }

    public function surat(Request $request, string $pasien_id): Response
    {
        $medisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');

        return Inertia::render('pasien/surat', [
            'pasien_id' => $pasien_id,
            'banner' => fn () => $this->bannerPasienService->getBannerData($pasien_id, $medisId),
        ]);
    }
}
