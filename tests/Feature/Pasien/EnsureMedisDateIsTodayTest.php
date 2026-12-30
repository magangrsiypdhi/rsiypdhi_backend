<?php

namespace Tests\Feature\Pasien;

use App\Http\Middleware\EnsureMedisDateIsToday;
use App\Http\Services\BannerPasienService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class EnsureMedisDateIsTodayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-29 17:00:00', 'UTC'));

        Route::get('/_test/medis/{pasien_id}', fn () => response()->json(['ok' => true]))
            ->middleware(EnsureMedisDateIsToday::class);
        Route::get('/api/_test/medis/{pasien_id}', fn () => response()->json(['ok' => true]))
            ->middleware(EnsureMedisDateIsToday::class);
        Route::post('/api/_test/medis/{pasien_id}', fn () => response()->json(['ok' => true]))
            ->middleware(EnsureMedisDateIsToday::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_allows_only_a_matching_visit_from_today(): void
    {
        $this->mockMedisRecords([
            'PAT-001' => [
                'MED-TODAY' => '2026-12-30 00:05:00',
                'MED-YESTERDAY' => '2026-12-29 23:59:59',
                'MED-TOMORROW' => '2026-12-31 00:00:01',
                'MED-NULL' => null,
            ],
        ]);

        $this->get('/_test/medis/PAT-001?medis_id=MED-TODAY')->assertOk();
        $this->get('/_test/medis/PAT-001?medis_id=MED-YESTERDAY')->assertRedirect();
        $this->get('/_test/medis/PAT-001?medis_id=MED-TOMORROW')->assertRedirect();
        $this->get('/_test/medis/PAT-001?medis_id=MED-NULL')->assertRedirect();
    }

    public function test_it_rejects_missing_visits_and_visits_for_another_patient(): void
    {
        $this->mockMedisRecords([
            'PAT-002' => ['MED-OTHER' => '2026-12-30 09:00:00'],
        ]);

        $service = $this->app->make(BannerPasienService::class);

        $this->assertFalse($service->isMedisDateToday('PAT-001', 'MED-OTHER'));
        $this->assertFalse($service->isMedisDateToday('PAT-001', 'MED-MISSING'));
        $this->assertFalse($service->isMedisDateToday('PAT-001', ''));

        $this->get('/_test/medis/PAT-001?medis_id=MED-OTHER')->assertRedirect();
    }

    public function test_it_returns_forbidden_for_api_requests_without_a_valid_visit(): void
    {
        $this->mockMedisRecords([
            'PAT-001' => [
                'MED-TODAY' => '2026-12-30 09:00:00',
                'MED-YESTERDAY' => '2026-12-29 23:59:59',
            ],
        ]);

        $this->getJson('/api/_test/medis/PAT-001?medis_id=MED-YESTERDAY')
            ->assertForbidden()
            ->assertJsonPath('status_code', 403);
        $this->getJson('/api/_test/medis/PAT-001')
            ->assertForbidden()
            ->assertJsonPath('status_code', 403);
        $this->postJson('/api/_test/medis/PAT-001?medis_id=MED-TODAY', [
            'trx_id' => 'MED-YESTERDAY',
        ])->assertForbidden();
    }

    private function mockMedisRecords(array $records): void
    {
        DB::shouldReceive('table')
            ->with('rs.RS_PASIEN_MEDIS')
            ->andReturnUsing(function () use ($records) {
                $pasienId = null;
                $medisId = null;
                $query = Mockery::mock();

                $query->shouldReceive('where')
                    ->twice()
                    ->andReturnUsing(function (string $column, string $value) use (&$pasienId, &$medisId, $query) {
                        if ($column === 'PASIEN_ID') {
                            $pasienId = $value;
                        } elseif ($column === 'MEDIS_ID') {
                            $medisId = $value;
                        }

                        return $query;
                    });
                $query->shouldReceive('value')
                    ->with('DATETIME_MEDIS')
                    ->andReturnUsing(function () use (&$pasienId, &$medisId, $records): ?string {
                        return $records[$pasienId][$medisId] ?? null;
                    });

                return $query;
            });
    }
}
