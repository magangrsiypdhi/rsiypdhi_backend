<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\GroupSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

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

        $this->assertDatabaseMissing('rs_user', ['user_id' => 'dr_alip']);

        $this->assertSame(2, User::query()->count());
    }
}
