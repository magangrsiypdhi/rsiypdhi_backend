<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\GroupSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("ATTACH DATABASE ':memory:' AS rs");

        Schema::create('rs.RS_GROUP', function (Blueprint $table): void {
            $table->string('group_id')->primary();
            $table->string('group_name')->nullable();
            $table->string('modiby')->nullable();
            $table->string('modidate')->nullable();
        });

        Schema::create('rs.RS_USER', function (Blueprint $table): void {
            $table->string('user_id')->primary();
            $table->string('group_id')->nullable();
            $table->string('user_name')->nullable();
            $table->string('password')->nullable();
            $table->string('login_status')->nullable();
            $table->string('last_login')->nullable();
            $table->string('lock_status')->nullable();
            $table->string('change_password')->nullable();
            $table->string('password_date')->nullable();
            $table->string('user_rule')->nullable();
            $table->string('modiby')->nullable();
            $table->string('modidate')->nullable();
            $table->string('default_poli')->nullable();
            $table->string('default_bangsal')->nullable();
            $table->string('dr_id')->nullable();
            $table->string('perawat_id')->nullable();
            $table->string('md5')->nullable();
            $table->string('nik_karyawan')->nullable();
            $table->string('user_asli')->nullable();
            $table->string('menu_user')->nullable();
        });
    }

    public function test_user_seeder_stores_sdmws_password_hash(): void
    {
        $this->seed(GroupSeeder::class);

        Http::preventStrayRequests();
        Http::fake([
            '192.168.1.225:8072/sdmws/webservice/encrypt' => Http::response([
                'metadata' => [
                    'code' => 200,
                    'message' => 'Berhasil encrypt text',
                    'data' => '20445520820448522620452522220447521110008',
                ],
            ]),
        ]);

        $this->seed(UserSeeder::class);

        $this->assertDatabaseHas('rs_user', [
            'user_id' => 'dr_adam',
            'group_id' => 'dokter',
            'user_name' => 'dr_adam',
            'password' => '20445520820448522620452522220447521110008',
            'dr_id' => 'dr_adam',
            'perawat_id' => null,
        ]);

        $this->assertDatabaseHas('rs_user', [
            'user_id' => 'pr_hawa',
            'group_id' => 'perawat',
            'user_name' => 'pr_hawa',
            'password' => '20445520820448522620452522220447521110008',
            'dr_id' => null,
            'perawat_id' => 'pr_hawa',
        ]);

        $this->assertDatabaseHas('rs_user', [
            'user_id' => 'pr_hawa2',
            'group_id' => 'perawat',
            'user_name' => 'pr_hawa2',
            'password' => '20445520820448522620452522220447521110008',
            'dr_id' => null,
            'perawat_id' => 'pr_hawa2',
        ]);

        $this->assertDatabaseMissing('rs_user', ['user_id' => 'dr_alip']);

        $this->assertSame(3, User::query()->count());
    }
}
