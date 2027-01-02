<?php

namespace App\Http\Controllers;

use App\Http\Responses\ErrorResponse;
use App\Http\Responses\SuccessResponse;
use App\Http\Services\PasienService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PasienController
{
    public function __construct(
        private readonly PasienService $pasienService,
    ) {}

    public function getPasienListDokter(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'tanggal' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
        ])->validate();

        $service = $this->pasienService->getPasienListDokter([
            'tanggal' => $validated['tanggal'],
            'dr_id' => (string) ($validated['dr_id'] ?? ''),
        ]);

        return SuccessResponse::make($service['data'], 'get dokter by pasien list successful', 200);
    }

    public function getPasienList(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'status_periksa' => ['nullable', 'string', 'in:belum,sudah,mutasi_ranap,semua'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'poli_id' => ['required', 'string'],
            'dr_id' => ['required', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $data = $this->pasienService->getPasienList([
            'statusPeriksa' => (string) ($validated['status_periksa'] ?? 'belum'),
            'tanggal' => (string) $validated['tanggal'],
            'poli_id' => (string) $validated['poli_id'],
            'dr_id' => (string) $validated['dr_id'],
            'search' => $validated['search'] ?? null,
            'page' => (int) ($validated['page'] ?? 1),
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ]);

        return SuccessResponse::make($data['data'], 'get pasien list successful', 200, $data['meta']);
    }

    public function getRiwayatKunjunganPasien(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'dr_id' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $data = $this->pasienService->getRiwayatKunjunganPasien([
            'dr_id' => (string) ($validated['dr_id'] ?? ''),
            'pasien_id' => $pasien_id,
            'page' => (int) ($validated['page'] ?? 1),
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ]);

        return SuccessResponse::make($data['data'], 'get riwayat kunjungan succesful', 200, $data['meta']);
    }

    public function getDetailRiwayatKunjunganPasien(
        Request $request,
        string $pasien_id,
    ) {
        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'rawat' => ['required', 'in:RJ,RI'],
        ])->validate();

        $data = $this->pasienService->getDetailRiwayatKunjunganPasien([
            'trx_id' => $validated['trx_id'],
            'pasien_id' => $pasien_id,
            'dr_id' => (string) ($validated['dr_id'] ?? ''),
            'rawat' => $validated['rawat'],
        ]);

        return SuccessResponse::make(
            $data,
            'get detail riwayat kunjungan successful'
        );
    }

    public function getLabRadiologi(
        Request $request,
        string $pasien_id,
    ) {
        Log::info('pasien_id', ['pasien_id' => $pasien_id]);

        $validated = Validator::make($request->query(), [
            'trx_id' => ['required', 'string'],
            'rawat' => ['required', 'in:RJ,RI'],
        ])->validate();

        $labData = $this->pasienService->getLab([
            'rawat' => $validated['rawat'],
            'trxId' => $validated['trx_id'],
        ]);

        $radiologiData = $this->pasienService->getRadiologi([
            'rawat' => $validated['rawat'],
            'trxId' => $validated['trx_id'],
        ]);

        return SuccessResponse::make([
            'lab' => $labData['data'],
            'radiologi' => $radiologiData['data'],
        ], 'get lab & radiologi successful');
    }

    public function copyDiagnosa(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'in:RJ,RI'],
        ])->validate();

        $result = $this->pasienService->copyDiagnosa([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
            ...$this->copyContext($request, $pasien_id, $validated),
        ]);

        return $this->copyResponse(
            $result,
            'copy diagnosa successful',
            'Data diagnosa sumber tidak ditemukan atau gagal disalin.',
        );
    }

    public function copyProcedure(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'in:RJ,RI'],
            'procedures' => ['nullable', 'array'],
            'procedures.*' => ['string'],
        ])->validate();

        $result = $this->pasienService->copyProcedure([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
            'procedures' => $validated['procedures'] ?? [],
            ...$this->copyContext($request, $pasien_id, $validated),
        ]);

        return $this->copyResponse(
            $result,
            'copy procedure successful',
            'Data procedure sumber tidak ditemukan atau gagal disalin.',
        );
    }

    public function copySubjektif(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'in:RJ,RI'],
        ])->validate();

        $result = $this->pasienService->copySubjektif([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
            ...$this->copyContext($request, $pasien_id, $validated),
        ]);

        return $this->copyResponse(
            $result,
            'copy subjektif successful',
            'Data subjektif sumber tidak ditemukan atau gagal disalin.',
        );
    }

    public function copyObjektif(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'in:RJ,RI'],
        ])->validate();

        $result = $this->pasienService->copyObjektif([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
            ...$this->copyContext($request, $pasien_id, $validated),
        ]);

        return $this->copyResponse(
            $result,
            'copy objektif successful',
            'Data objektif sumber tidak ditemukan atau gagal disalin.',
        );
    }

    private function copyContext(Request $request, string $pasienId, array $validated): array
    {
        $userAuth = $request->attributes->get('userAuth')
            ?? $request->attributes->get('getCurrentUser');

        return [
            'pasien_id' => $pasienId,
            'dr_id' => (string) (
                $userAuth?->dokter?->dr_id
                ?? $validated['dr_id']
                ?? $request->user()?->dr_id
                ?? ''
            ),
            'user_id' => (string) (
                $userAuth?->user_id
                ?? $userAuth?->id
                ?? $request->user()?->user_id
                ?? ''
            ),
            'perawatan' => (string) ($validated['perawatan'] ?? 'RJ'),
        ];
    }

private function copyResponse(array $result, string $successMessage, string $failureMessage)
{
    if (($result['status'] ?? false) !== true) {
        if (request()->header('X-Inertia')) {
            return back()->withErrors(['copy' => $failureMessage]);
        }

        return ErrorResponse::make(422, $failureMessage);
    }

    if (request()->header('X-Inertia')) {
        return back()->with('success', $successMessage);
    }

    return SuccessResponse::make($result, $successMessage);
}
}