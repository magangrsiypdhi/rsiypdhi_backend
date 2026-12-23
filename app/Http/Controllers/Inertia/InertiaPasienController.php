<?php

namespace App\Http\Controllers\Inertia;

use App\Http\Services\AsesmenAwalService;
use App\Http\Services\BannerPasienService;
use App\Http\Services\EntryPemeriksaanService;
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
        private readonly EntryPemeriksaanService $entryPemeriksaanService,
        private readonly AsesmenAwalService $asesmenAwalService,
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
            'detailKunjungan' => Inertia::optional(function () use ($request, $pasien_id): ?array {
                $detailTrxId = trim((string) $request->query('detail_trx_id', ''));
                $detailRawat = trim((string) $request->query('detail_rawat', ''));
                $detailDrId = (string) $request->query('detail_dr_id', '');

                if ($detailTrxId === '' || ! in_array($detailRawat, ['RJ', 'RI'], true)) {
                    return null;
                }

                $detail = $this->pasienService->getDetailRiwayatKunjunganPasien([
                    'trx_id' => $detailTrxId,
                    'pasien_id' => $pasien_id,
                    'dr_id' => $detailDrId,
                    'rawat' => $detailRawat,
                ]);

                $labData = $this->pasienService->getLab([
                    'rawat' => $detailRawat,
                    'trxId' => $detailTrxId,
                ]);

                return [
                    'trx_id' => $detailTrxId,
                    'detail' => $detail,
                    'penunjang' => [
                        'lab' => $labData['data'],
                        'radiologi' => $labData['data'],
                    ],
                ];
            }),
        ]);
    }

    public function assesmentAwal(Request $request, string $pasien_id): Response
    {
        $requestedMedisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');
        $banner = $this->bannerPasienService->getBannerData($pasien_id, $requestedMedisId);
        $visitTrx = (string) data_get($banner, 'visit.transaction_no', '');
        $medisId = $requestedMedisId !== ''
            ? $requestedMedisId
            : ($visitTrx !== '' && $visitTrx !== '-' ? $visitTrx : (string) ($this->asesmenAwalService->getLatestMedisId($pasien_id) ?? ''));

        return Inertia::render('pasien/assesment-awal', [
            'pasien_id' => $pasien_id,
            'medis_id' => $medisId,
            'banner' => fn () => $banner,
            'keperawatan' => fn () => $medisId !== '' ? $this->asesmenAwalService->getDetailKeperawatan($pasien_id, $medisId) : null,
            'psikososial' => fn () => $medisId !== '' ? $this->asesmenAwalService->getDetailPsikososial($pasien_id, $medisId) : null,
            'lanjutan' => fn () => $medisId !== '' ? $this->asesmenAwalService->getDetailLanjutan($pasien_id, $medisId) : null,
            'risikoJatuhGizi' => fn () => $medisId !== '' ? $this->asesmenAwalService->getDetailRisikoJatuhGizi($pasien_id, $medisId) : null,
            'pengkajianKeperawatan' => fn () => $medisId !== '' ? $this->asesmenAwalService->getDetailPengkajianKeperawatan($pasien_id, $medisId) : null,
            'spiritual' => fn () => $medisId !== '' ? $this->asesmenAwalService->getDetailSpiritual($pasien_id, $medisId) : null,
            'masterObat' => Inertia::optional(fn () => $this->asesmenAwalService->searchMasterObat(
                trim((string) $request->query('obat_q', '')),
            )),
            'masterDiagnosa' => Inertia::optional(fn () => $this->asesmenAwalService->searchMasterDiagnosa(
                trim((string) $request->query('diagnosa_q', '')),
            )),
            'latestSubjektif' => Inertia::optional(fn () => $this->asesmenAwalService->getLatestRiwayat(
                $pasien_id,
                (string) ($request->query('latest_dr_id') ?? $request->user()?->dr_id ?? ''),
                (string) ($request->query('exclude_medis_id') ?? $medisId),
            )),
        ]);
    }

    public function entryPemeriksaan(Request $request, string $pasien_id): Response
    {
        $medisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');
        $banner = $this->bannerPasienService->getBannerData($pasien_id, $medisId);
        $visitTrx = (string) data_get($banner, 'visit.transaction_no', '');
        $trxId = $medisId !== '' ? $medisId : ($visitTrx !== '' && $visitTrx !== '-' ? $visitTrx : '');

        return Inertia::render('pasien/entry-pemeriksaan', [
            'pasien_id' => $pasien_id,
            'trx_id' => $trxId,
            'banner' => fn () => $banner,
            'anamnesa' => fn () => $trxId !== '' ? $this->entryPemeriksaanService->getAnamnesa($trxId, $pasien_id) : null,
            'vitalSign' => fn () => $trxId !== '' ? $this->entryPemeriksaanService->getVitalSign($trxId) : null,
            'masalahMedis' => fn () => $trxId !== ''
                ? $this->entryPemeriksaanService->getMasalahMedis($trxId)
                : ['items' => [], 'summary' => ['tolak_ukur' => '']],
            'diagnosa' => fn () => $trxId !== ''
                ? $this->entryPemeriksaanService->getDiagnosa($trxId)
                : ['items' => [], 'status_kasus' => null],
            'prosedur' => fn () => $trxId !== ''
                ? $this->entryPemeriksaanService->getProsedur($trxId)
                : ['items' => []],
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
