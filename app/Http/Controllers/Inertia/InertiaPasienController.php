<?php

namespace App\Http\Controllers\Inertia;

use App\Http\Services\AsesmenAwalService;
use App\Http\Services\BannerPasienService;
use App\Http\Services\EntryPemeriksaanService;
use App\Http\Services\PasienService;
use App\Models\RsDokter;
use App\Models\RsPoliklinik;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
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
        $userAuth = $request->attributes->get('userAuth');

        Log::info('c_pasien', ['user_auth' => $userAuth]);

        $isDokter = collect($userAuth->groups ?? [])->contains(
            fn (array $group): bool => strtolower((string) ($group['id'] ?? '')) === 'dokter'
        );

        $tanggal = $request->query('tanggal') ?: Carbon::today()->format('Y-m-d');
        $poliId = (string) ($request->query('poli_id') ?: (
            trim((string) ($userAuth->default_poli ?? ''))
            ?: trim((string) ($userAuth->poliklinik?->poli_id ?? ''))
        ));
        $drId = $isDokter
            ? (string) ($userAuth->dokter?->dr_id ?? '')
            : (string) ($request->query('dokter_id') ?: '');

        $statusPeriksa = (string) $request->query('status_periksa');
        $search = $request->query('search') ? (string) $request->query('search') : null;

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 10)));

        return Inertia::render('pasien/list', [
            'filters' => [
                'dokter_id' => $drId,
                'poli_id' => $poliId,
                'tanggal' => $tanggal,
                'status_periksa' => $statusPeriksa,
                'search' => $search ?? '',
                'page' => $page,
                'per_page' => $perPage,
            ],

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
                'dr_id' => $isDokter ? $drId : '',
            ])['data'],

            'selectedDokter' => fn () => $drId !== ''
                ? RsDokter::query()->with('poliklinik')->where('DR_ID', $drId)->first()?->toArray()
                : null,

            'selectedPoliName' => fn () => $poliId !== ''
                ? RsPoliklinik::query()->where('POLI_ID', $poliId)->value('NAME')
                : null,
        ]);
    }

    public function rekamMedis(Request $request, string $pasien_id): Response
    {
        $userAuth = $request->attributes->get('userAuth');

        $medisId = (string) ($request->query('medis_id') ?: $request->query('trx_id') ?: '');
        $filterDrId = (string) ($request->query('filter_dr_id') ?? '');

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 10)));

        return Inertia::render('pasien/rekam-medis', [
            'pasien_id' => $pasien_id,
            'isMedisToday' => $this->bannerPasienService->isMedisDateToday($pasien_id, $medisId),

            'banner' => fn () => $this->bannerPasienService->getBannerData(
                $pasien_id,
                $medisId,
            ),

            'riwayatKunjungan' => fn () => $this->pasienService->getRiwayatKunjunganPasien([
                'dr_id' => $filterDrId,
                'pasien_id' => $pasien_id,
                'page' => $page,
                'per_page' => $perPage,
            ]),

            'detailKunjungan' => Inertia::optional(function () use ($request, $pasien_id, $userAuth): ?array {
                $trxId = trim((string) $request->query('trx_id', ''));
                $rawat = trim((string) $request->query('rawat', ''));

                $drId = (string) (
                    $request->query('detail_dr_id')
                    ?: $request->query('dr_id')
                    ?: $userAuth->dokter?->dr_id
                    ?: ''
                );

                if ($trxId === '' || ! in_array($rawat, ['RJ', 'RI'], true)) {
                    return null;
                }

                $detail = $this->pasienService->getDetailRiwayatKunjunganPasien([
                    'trx_id' => $trxId,
                    'pasien_id' => $pasien_id,
                    'dr_id' => $drId,
                    'rawat' => $rawat,
                ]);

                $labData = $this->pasienService->getLab([
                    'rawat' => $rawat,
                    'trxId' => $trxId,
                ]);

                return [
                    'trx_id' => $trxId,
                    'detail' => $detail,
                    'tarif' => $this->pasienService->getTarifKunjungan([
                        'trx_id' => $trxId,
                    ]),
                    'penunjang' => [
                        'lab' => $labData['data'] ?? [],
                        'radiologi' => $labData['data'] ?? [],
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

        $keperawatan = $this->asesmenAwalService->getDetailKeperawatan($pasien_id, $medisId);
        Log::info('c_pasien', ['keperawatan' => $keperawatan]);

        return Inertia::render('pasien/assesment-awal', [
            'pasien_id' => $pasien_id,
            'medis_id' => $medisId,
            'isMedisToday' => $this->bannerPasienService->isMedisDateToday($pasien_id, $medisId),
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
                (string) (
                    $request->query('dr_id')
                    ?? $request->query('latest_dr_id')
                    ?? data_get($banner, 'visit.dr_id')
                    ?? $request->user()?->dr_id
                    ?? ''
                ),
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

        $user = $request->user();
        $user?->loadMissing('dokter');
        $drId = (string) ($user?->dr_id ?? $user?->dokter?->dr_id ?? $user?->user_id ?? '');

        return Inertia::render('pasien/entry-pemeriksaan', [
            'pasien_id' => $pasien_id,
            'trx_id' => $trxId,
            'isMedisToday' => $this->bannerPasienService->isMedisDateToday($pasien_id, $trxId),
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
            'resep' => fn () => $trxId !== ''
                ? $this->entryPemeriksaanService->getResep($trxId)
                : ['items' => [], 'is_processed' => false, 'is_iter' => false, 'resep_text' => ''],
            'tindakan' => fn () => $trxId !== ''
                ? $this->entryPemeriksaanService->getTindakan($trxId)
                : ['items' => []],
            'tataLaksanaStatus' => fn () => $trxId !== ''
                ? $this->entryPemeriksaanService->getTataLaksanaAndStatus($trxId, $pasien_id, $drId)
                : null,
            'historiKunjungan' => fn () => $this->entryPemeriksaanService->getHistoriKunjungan($pasien_id),
        ]);
    }

    public function surat(Request $request, string $pasien_id): Response
    {
        $medisId = (string) ($request->query('medis_id') ?? $request->query('trx_id') ?? '');

        return Inertia::render('pasien/surat', [
            'pasien_id' => $pasien_id,
            'isMedisToday' => $this->bannerPasienService->isMedisDateToday(
                $pasien_id,
                (string) ($request->query('medis_id') ?: $request->query('trx_id') ?: ''),
            ),
            'banner' => fn () => $this->bannerPasienService->getBannerData($pasien_id, $medisId),
        ]);
    }
}
