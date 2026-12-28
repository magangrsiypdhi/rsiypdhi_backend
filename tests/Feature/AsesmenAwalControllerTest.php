<?php

namespace Tests\Feature;

use App\Http\Controllers\AsesmenAwalController;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class AsesmenAwalControllerTest extends TestCase
{
    /**
     * Every asesmen awal endpoint: HTTP method, URI, controller action.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function asesmenAwalRoutes(): array
    {
        $prefix = 'api/rawat_jalan/pasien/{pasien_id}/asesmen_awal';

        return [
            'get keperawatan' => ['GET', $prefix.'/keperawatan', 'showKeperawatan'],
            'post keperawatan' => ['POST', $prefix.'/keperawatan', 'saveAll'],
            'post laboratorium copy diagnosa' => ['POST', $prefix.'/laboratorium/copy-diagnosa', 'copyLatestDiagnosaForLaboratorium'],
            'post keperawatan resiko tinggi' => ['POST', $prefix.'/keperawatan/resiko_tinggi', 'saveResikoTinggi'],
            'post keperawatan tindakan mandiri' => ['POST', $prefix.'/keperawatan/tindakan_mandiri', 'saveTindakanMandiri'],
            'get keperawatan obat master' => ['GET', $prefix.'/keperawatan/obat/master', 'searchMasterObat'],
            'post keperawatan obat' => ['POST', $prefix.'/keperawatan/obat', 'addRekonsiliasiObat'],
            'post keperawatan obat delete' => ['POST', $prefix.'/keperawatan/obat/delete', 'deleteRekonsiliasiObat'],
            'get keperawatan diagnosa master' => ['GET', $prefix.'/keperawatan/diagnosa/master', 'searchMasterDiagnosa'],
            'post keperawatan diagnosa' => ['POST', $prefix.'/keperawatan/diagnosa', 'storeDiagnosa'],
            'post keperawatan diagnosa delete' => ['POST', $prefix.'/keperawatan/diagnosa/delete', 'deleteDiagnosa'],
            'get pengkajian keperawatan' => ['GET', $prefix.'/pengkajian_keperawatan', 'showPengkajianKeperawatan'],
            'get pengkajian keperawatan latest' => ['GET', $prefix.'/pengkajian_keperawatan/latest', 'latestPengkajianKeperawatan'],
            'get pengkajian keperawatan history' => ['GET', $prefix.'/pengkajian_keperawatan/history', 'historyPengkajianKeperawatan'],
            'post pengkajian keperawatan' => ['POST', $prefix.'/pengkajian_keperawatan', 'storePengkajianKeperawatan'],
            'get risiko jatuh gizi' => ['GET', $prefix.'/risiko_jatuh_gizi', 'showRisikoJatuhGizi'],
            'post risiko jatuh gizi' => ['POST', $prefix.'/risiko_jatuh_gizi', 'storeRisikoJatuhGizi'],
            'get psikososial' => ['GET', $prefix.'/psikososial', 'showPsikososial'],
            'post psikososial' => ['POST', $prefix.'/psikososial', 'storePsikososial'],
            'get spiritual' => ['GET', $prefix.'/spiritual', 'showSpiritual'],
            'post spiritual' => ['POST', $prefix.'/spiritual', 'storeSpiritual'],
            'get lanjutan' => ['GET', $prefix.'/lanjutan', 'showLanjutan'],
            'post lanjutan' => ['POST', $prefix.'/lanjutan', 'storeLanjutan'],
        ];
    }

    public function test_all_asesmen_awal_routes_are_registered_and_point_to_the_controller(): void
    {
        $registered = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            if (! str_contains($route->uri(), 'asesmen_awal')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $action = $route->getActionName();

                if (is_array($action)) {
                    $action = implode('@', $action);
                }

                $registered[$method.' '.$route->uri()] = $action;
            }
        }

        $this->assertCount(31, $registered);

        foreach (self::asesmenAwalRoutes() as $scenario => [$method, $uri, $action]) {
            $key = $method.' '.$uri;

            $this->assertArrayHasKey($key, $registered, "Missing route for [{$scenario}].");
            $this->assertSame(
                AsesmenAwalController::class.'@'.$action,
                $registered[$key],
                "Route [{$key}] does not point to the expected controller action.",
            );
        }
    }

    public function test_asesmen_awal_controller_implements_every_registered_action(): void
    {
        foreach (self::asesmenAwalRoutes() as $scenario => [, , $action]) {
            $this->assertTrue(
                method_exists(AsesmenAwalController::class, $action),
                "Controller action [{$action}] for [{$scenario}] does not exist.",
            );
        }
    }

    public function test_keperawatan_detail_returns_422_when_medis_id_is_missing(): void
    {
        $this->getJson('/api/rawat_jalan/pasien/P001/asesmen_awal/keperawatan')
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.medis_id.0', 'The medis id field is required.');
    }

    public function test_psikososial_detail_returns_422_when_medis_id_is_missing(): void
    {
        $this->getJson('/api/rawat_jalan/pasien/P001/asesmen_awal/psikososial')
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.medis_id.0', 'The medis id field is required.');
    }

    public function test_save_keperawatan_returns_422_when_medis_id_is_missing(): void
    {
        $this->postJson('/api/rawat_jalan/pasien/P001/asesmen_awal/keperawatan', [])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.medis_id.0', 'The medis id field is required.');
    }

    public function test_copy_latest_diagnosa_returns_422_when_trx_id_is_missing(): void
    {
        $this->postJson('/api/rawat_jalan/pasien/P001/asesmen_awal/laboratorium/copy-diagnosa', [])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('errors.trx_id.0', 'The trx id field is required.');
    }

    public function test_delete_rekonsiliasi_obat_returns_422_when_required_fields_are_missing(): void
    {
        $this->postJson('/api/rawat_jalan/pasien/P001/asesmen_awal/keperawatan/obat/delete', [])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 422)
            ->assertJsonStructure(['errors' => ['medis_id', 'id_obat']]);
    }

    public function test_unknown_asesmen_awal_route_returns_404(): void
    {
        $this->getJson('/api/rawat_jalan/pasien/P001/asesmen_awal/tidak_ada')
            ->assertNotFound()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('status_code', 404);
    }
}
