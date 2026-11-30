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
            'user_id' => 'dr_alip',
            'group_id' => 'dokter',
            'user_name' => 'dr_alip',
            'password' => '20445520820448522620452522220447521110008',
            'md5' => null,
        ]);

        $user = User::query()->where('user_id', 'dr_alip')->firstOrFail();

        $this->assertDatabaseHas('rs_history_password', [
            'user_id' => $user->user_id,
            'password' => '20445520820448522620452522220447521110008',
        ]);

        $this->assertSame(1, User::query()->count());
    }
}
