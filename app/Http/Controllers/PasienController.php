<?php

namespace App\Http\Controllers;

use App\Http\Responses\SuccessResponse;
use App\Http\Services\PasienService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PasienController
{
    public function __construct(
        private readonly PasienService $pasienService,
    ) {}

    public function getPasienList(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'status_periksa' => ['nullable', 'string', 'in:belum,sudah,mutasi_ranap,semua'],
            'tanggal'        => ['required', 'date_format:Y-m-d'],
            'poli_id'        => ['required', 'string'],
            'dr_id'          => ['required', 'string'],
            'search'         => ['nullable', 'string', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $data = $this->pasienService->getPasienList([
            'statusPeriksa' => (string) ($validated['status_periksa'] ?? 'belum'),
            'tanggal'       => (string) $validated['tanggal'],
            'poli_id'       => (string) $validated['poli_id'],
            'dr_id'         => (string) $validated['dr_id'],
            'search'        => $validated['search'] ?? null,
            'page'          => (int) ($validated['page'] ?? 1),
            'per_page'      => (int) ($validated['per_page'] ?? 10),
        ]);

        return SuccessResponse::make($data['data'], 'get pasien list successful', 200, $data['meta']);
    }


    public function getRiwayatPasien(Request $request)
    {
        return SuccessResponse::make(['data' => 'data'], 'get riwayat kunjungan succesful');
    }
}