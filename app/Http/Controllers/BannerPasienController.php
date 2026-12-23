<?php

namespace App\Http\Controllers;

use App\Http\Responses\ErrorResponse;
use App\Http\Responses\SuccessResponse;
use App\Http\Services\BannerPasienService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BannerPasienController
{
    public function __construct(
        private readonly BannerPasienService $bannerPasienService,
    ) {}

    public function getBannerPasien(Request $request, string $pasien_id)
    {
        $validated = Validator::make($request->query(), [
            'medis_id' => ['nullable', 'string'],
        ])->validate();

        $payload = $this->bannerPasienService->getBannerData(
            (string) $pasien_id,
            (string) ($validated['medis_id'] ?? ''),
        );

        if (! $payload) {
            return ErrorResponse::make(404, 'Data pasien tidak ditemukan.');
        }

        return SuccessResponse::make($payload, 'get banner pasien successful');
    }
}
