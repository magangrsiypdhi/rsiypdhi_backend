<?php

namespace App\Http\Controllers\Inertia;

use App\Http\Services\CopyRekamMedisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InertiaCopyRekamMedisController extends Controller
{
    public function __construct(
        private readonly CopyRekamMedisService $copyRekamMedisService,
    ) {}

    public function copySubjektif(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
        ]);

        $result = $this->copyRekamMedisService->copySubjektif([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
        ]);

        if (! ($result['status'] ?? false)) {
            return back()->with('error', 'Data subjektif tidak berhasil disalin.');
        }

        return back()->with('success', 'Subjektif berhasil digunakan pada kunjungan aktif.');
    }

    public function copyObjektif(Request $request, string $pasien_id): RedirectResponse
    {
        $validated = $request->validate([
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
        ]);

        $result = $this->copyRekamMedisService->copyObjektif([
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
        ]);

        if (! ($result['status'] ?? false)) {
            return back()->with('error', 'Data objektif tidak berhasil disalin.');
        }

        return back()->with('success', 'Objektif berhasil digunakan pada kunjungan aktif.');
    }

    public function copyDiagnosa(Request $request, string $pasien_id): RedirectResponse
    {
        $userAuth = $request->attributes->get('userAuth');

        $validated = $request->validate([
            'source_trx_id' => ['required', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'perawatan' => ['nullable', 'string', 'in:RJ,RI'],
        ]);

        $result = $this->copyRekamMedisService->copyDiagnosa([
            'pasien_id' => $pasien_id,
            'source_trx_id' => $validated['source_trx_id'],
            'target_trx_id' => $validated['target_trx_id'],
            'dr_id' => (string) ($validated['dr_id'] ?? $userAuth?->dokter?->dr_id ?? $this->resolveDoctorId($request)),
            'user_id' => (string) ($userAuth?->user_id ?? $request->user()?->user_id ?? ''),
            'perawatan' => (string) ($validated['perawatan'] ?? 'RJ'),
        ]);

        if (! ($result['status'] ?? false)) {
            return back()->with('error', 'Diagnosa tidak berhasil disalin.');
        }

        return back()->with('success', 'Diagnosa berhasil digunakan pada kunjungan aktif.');
    }

    public function copyProcedure(Request $request, string $pasien_id): RedirectResponse
    {
        $userAuth = $request->attributes->get('userAuth');

        $validated = $request->validate([
            'source_trx_id' => ['nullable', 'string'],
            'target_trx_id' => ['required', 'string'],
            'dr_id' => ['nullable', 'string'],
            'procedures' => ['nullable', 'array'],
            'procedures.*' => ['string'],
        ]);

        $result = $this->copyRekamMedisService->copyProcedure([
            'source_trx_id' => (string) ($validated['source_trx_id'] ?? ''),
            'target_trx_id' => $validated['target_trx_id'],
            'dr_id' => (string) ($validated['dr_id'] ?? $userAuth?->dokter?->dr_id ?? $this->resolveDoctorId($request)),
            'procedures' => $validated['procedures'] ?? [],
        ]);

        if (! ($result['status'] ?? false)) {
            return back()->with('error', 'Procedure tidak berhasil disalin.');
        }

        return back()->with('success', 'Procedure berhasil digunakan pada kunjungan aktif.');
    }

    private function resolveDoctorId(Request $request): string
    {
        $user = $request->user();
        $user?->loadMissing('dokter');

        return (string) ($user?->dr_id ?? $user?->dokter?->dr_id ?? $user?->user_id ?? '');
    }
}
