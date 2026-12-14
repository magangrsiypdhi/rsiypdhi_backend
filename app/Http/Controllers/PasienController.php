<?php

// namespace App\Http\Controllers;

// use App\Http\Responses\SuccessResponse;
// use App\Http\Services\PasienService;
// use Illuminate\Http\Request;

// class PasienController
// {
//     public function __construct(
//         private readonly PasienService $pasienService,
//     ) {}

//     public function getPasienList(Request $request)
//     {
//         $statusPeriksa = $request->status_periksa;
//         $data = $this->pasienService->getPasienList($statusPeriksa);

//         return SuccessResponse::make($data, "get pasien list successful");
//     }

// }


namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PasienController
{
    public function getPasienList(Request $request)
    {
        $validated = Validator::make($request->query(), [
            'status_periksa' => ['nullable', 'string', 'in:belum,sudah,mutasi_ranap,semua'],
            'tanggal'        => ['nullable', 'date_format:Y-m-d'],
            'poli_id'        => ['nullable', 'string'],
            'dr_id'          => ['nullable', 'string'],
            'search'         => ['nullable', 'string', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $data = $this->pasienService->getPasienList([
            'statusPeriksa' => $validated['status_periksa'] ?? 'belum',
            'tanggal'       => $validated['tanggal'] ?? now()->format('Y-m-d'),
            'poli_id'       => $validated['poli_id'] ?? null,
            'dr_id'         => $validated['dr_id'] ?? null,
            'search'        => $validated['search'] ?? null,
            'page'          => $validated['page'] ?? 1,
            'per_page'      => $validated['per_page'] ?? 10,
        ]);

        return SuccessResponse::make($data['data'], 'get pasien list successful', 200, $data['meta']);
    }


    public function getRiwayatPasien(Request $request)
    {
        return SuccessResponse::make(['data' => 'data'], 'get riwayat kunjungan succesful');
    }
}