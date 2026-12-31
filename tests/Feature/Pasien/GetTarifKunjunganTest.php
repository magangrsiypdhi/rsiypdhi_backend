<?php

namespace Tests\Feature\Pasien;

use App\Http\Services\PasienService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GetTarifKunjunganTest extends TestCase
{
    /**
     * Nilai tiap komponen klaim; jika dijumlahkan seluruhnya menjadi 136000.
     *
     * @var array<string, string>
     */
    private const KOMPONEN_KLAIM = [
        'prosedur_non_bedah' => '1000',
        'konsultasi' => '2000',
        'tenaga_ahli' => '3000',
        'keperawatan' => '4000',
        'penunjang' => '5000',
        'radiologi' => '6000',
        'laboratorium' => '7000',
        'pelayanan_darah' => '8000',
        'rehabilitasi' => '9000',
        'kamar' => '10000',
        'rawat_intensif' => '11000',
        'obat' => '12000',
        'alkes' => '13000',
        'bmhp' => '14000',
        'sewa_alat' => '15000',
        'prosedur_bedah' => '16000',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("ATTACH DATABASE ':memory:' AS rs");

        Schema::create('rs.INA_PASIEN', function (Blueprint $table): void {
            $table->string('nomor_sep')->nullable();
            $table->string('TRXID')->nullable();
        });

        Schema::create('rs.INA_GROUPER', function (Blueprint $table): void {
            $table->string('NOSEP')->nullable();
            $table->string('total')->nullable();
        });

        Schema::create('rs.INA_DATA_KLAIM', function (Blueprint $table): void {
            $table->string('nomor_sep')->nullable();

            foreach (array_keys(self::KOMPONEN_KLAIM) as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
    }

    public function test_returns_null_when_trx_id_is_empty_or_unknown(): void
    {
        $service = $this->app->make(PasienService::class);

        $this->assertNull($service->getTarifKunjungan(['trx_id' => '']));
        $this->assertNull($service->getTarifKunjungan(['trx_id' => 'TRX-TIDAK-ADA']));
        $this->assertNull($service->getTarifKunjungan([]));
    }

    public function test_sums_every_claim_component_and_returns_cbg_tariff(): void
    {
        $this->insertPasien('SEP-1', 'TRX-1');
        $this->insertGrouper('SEP-1', '190400');
        $this->insertKlaim('SEP-1', self::KOMPONEN_KLAIM);

        $result = $this->app->make(PasienService::class)
            ->getTarifKunjungan(['trx_id' => 'TRX-1']);

        $this->assertNotNull($result);
        $this->assertSame('SEP-1', $result['nomor_sep']);
        $this->assertSame(136000.0, (float) $result['tarif_rumah_sakit']);
        $this->assertSame('190400', $result['tarif_cbg']);
    }

    public function test_treats_missing_claim_components_as_zero(): void
    {
        $this->insertPasien('SEP-2', 'TRX-2');
        $this->insertKlaim('SEP-2', [
            'konsultasi' => '25000',
            'obat' => '75000',
        ]);

        $result = $this->app->make(PasienService::class)
            ->getTarifKunjungan(['trx_id' => 'TRX-2']);

        $this->assertNotNull($result);
        $this->assertSame(100000.0, (float) $result['tarif_rumah_sakit']);
        $this->assertNull($result['tarif_cbg']);
    }

    public function test_returns_null_tarif_rs_when_data_klaim_is_absent(): void
    {
        $this->insertPasien('SEP-3', 'TRX-3');
        $this->insertGrouper('SEP-3', '250000');

        $result = $this->app->make(PasienService::class)
            ->getTarifKunjungan(['trx_id' => 'TRX-3']);

        $this->assertNotNull($result);
        $this->assertNull($result['tarif_rumah_sakit']);
        $this->assertSame('250000', $result['tarif_cbg']);
    }

    public function test_returns_null_cbg_when_grouper_is_absent(): void
    {
        $this->insertPasien('SEP-4', 'TRX-4');
        $this->insertKlaim('SEP-4', ['konsultasi' => '15000']);

        $result = $this->app->make(PasienService::class)
            ->getTarifKunjungan(['trx_id' => 'TRX-4']);

        $this->assertNotNull($result);
        $this->assertSame(15000.0, (float) $result['tarif_rumah_sakit']);
        $this->assertNull($result['tarif_cbg']);
    }

    private function insertPasien(string $nomorSep, string $trxId): void
    {
        DB::table('rs.INA_PASIEN')->insert([
            'nomor_sep' => $nomorSep,
            'TRXID' => $trxId,
        ]);
    }

    private function insertGrouper(string $nomorSep, string $total): void
    {
        DB::table('rs.INA_GROUPER')->insert([
            'NOSEP' => $nomorSep,
            'total' => $total,
        ]);
    }

    /**
     * @param  array<string, string>  $komponen
     */
    private function insertKlaim(string $nomorSep, array $komponen): void
    {
        DB::table('rs.INA_DATA_KLAIM')->insert(array_merge(
            ['nomor_sep' => $nomorSep],
            $komponen,
        ));
    }
}
