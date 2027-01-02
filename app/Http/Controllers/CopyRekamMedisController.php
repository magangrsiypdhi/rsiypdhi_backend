<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\CopyRekamMedisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CopyRekamMedisController
{
    public function __construct(
        private readonly CopyRekamMedisService $copyRekamMedisService,
    ) {}

    public function copySubjektif(Request $request, string $pasien_id): SuccessResponse
    {
        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->copyRekamMedisService->copySubjektif([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
        ]);

        return SuccessResponse::make($result, 'copy subjektif successful');
    }

    public function copyObjektif(Request $request, string $pasien_id): SuccessResponse
    {
        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
        ])->validate();

        $result = $this->copyRekamMedisService->copyObjektif([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
        ]);

        return SuccessResponse::make($result, 'copy objektif successful');
    }

    public function copyDiagnosa(Request $request, string $pasien_id): SuccessResponse
    {
        $userAuth = $request->attributes->get('userAuth');

        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ])->validate();

        $result = $this->copyRekamMedisService->copyDiagnosa([
            'pasien_id' => $pasien_id,
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
            'dr_id' => (string) ($validated['dr_id'] ?? $userAuth?->dokter?->dr_id ?? ''),
            'user_id' => (string) ($userAuth?->user_id ?? $request->user()?->user_id ?? ''),
            'perawatan' => (string) ($validated['perawatan'] ?? 'RJ'),
        ]);

        return SuccessResponse::make($result, 'copy diagnosa successful');
    }

    public function copyProcedure(Request $request, string $pasien_id): SuccessResponse
    {
        $userAuth = $request->attributes->get('userAuth');

        $validated = Validator::make($request->all(), [
            'source_trx_id' => ['nullable', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'procedures' => ['nullable', 'array'],
            'procedures.*' => ['string'],
        ])->validate();

        $result = $this->copyRekamMedisService->copyProcedure([
            'source_trx_id' => (string) ($validated['source_trx_id'] ?? ''),
            'target_trx_id' => $validated['target_trx_id'],
            'dr_id' => (string) ($validated['dr_id'] ?? $userAuth?->dokter?->dr_id ?? ''),
            'procedures' => $validated['procedures'] ?? [],
        ]);

        return SuccessResponse::make($result, 'copy procedure successful');
    }
}
