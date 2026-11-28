<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\GroupSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_seeder_stores_sdmws_password_hash(): void
    {
        $this->seed(GroupSeeder::class);

        $existingAdmin = User::factory()->create([
            'user_name' => 'admin',
            'password' => Hash::make('old-password'),
            'md5' => md5('old-password'),
        ]);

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

        $existingAdmin->refresh();

        $this->assertSame('20445520820448522620452522220447521110008', $existingAdmin->password);
        $this->assertSame('admin', $existingAdmin->group_id);
        $this->assertNull($existingAdmin->md5);

        $this->assertDatabaseHas('rs_user', [
            'user_name' => 'dokter',
            'password' => '20445520820448522620452522220447521110008',
            'md5' => null,
        ]);

        $this->assertDatabaseHas('rs_user', [
            'user_name' => 'perawat',
            'password' => '20445520820448522620452522220447521110008',
            'md5' => null,
        ]);

        foreach (User::query()->whereIn('user_name', ['admin', 'dokter', 'perawat'])->get() as $user) {
            $this->assertDatabaseHas('rs_history_password', [
                'user_id' => $user->user_id,
                'password' => '20445520820448522620452522220447521110008',
            ]);
        }

        $this->assertDatabaseHas('rs_user', [
            'user_id' => 'agus',
            'group_id' => 'rinap',
            'user_name' => 'Agus',
            'password' => '20445520820448522620452522220447521110008',
            'login_status' => '1',
            'last_login' => '2024-05-18 19:59:45',
            'lock_status' => '1',
            'change_password' => '1',
            'password_date' => '2017-09-29 09:04:51',
            'modiby' => 'agus',
            'md5' => null,
        ]);

        $this->assertDatabaseHas('rs_user', [
            'user_id' => 'ok_agus',
            'group_id' => 'rjalan',
            'user_name' => 'Agus',
            'password' => '20445520820448522620452522220447521110008',
            'login_status' => '1',
            'last_login' => '2024-05-18 19:59:45',
            'lock_status' => '1',
            'change_password' => '1',
            'password_date' => '2017-07-26 07:59:14',
            'modiby' => 'nashrul',
            'md5' => null,
        ]);

        foreach (User::query()->whereIn('user_id', ['agus', 'ok_agus'])->get() as $user) {
            $this->assertDatabaseHas('rs_history_password', [
                'user_id' => $user->user_id,
                'password' => '20445520820448522620452522220447521110008',
            ]);
        }
    }
}
