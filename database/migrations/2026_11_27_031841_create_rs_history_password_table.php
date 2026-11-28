<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('rs_history_password');

        if (DB::connection()->getDriverName() === 'sqlsrv') {
            DB::statement('
                CREATE TABLE [rs_history_password] (
                    [history_id] bigint IDENTITY(1,1) NOT NULL PRIMARY KEY,
                    [user_id] varchar(20) NOT NULL,
                    [password] varchar(100) NOT NULL,
                    [modidate] datetime NULL
                )
            ');

            DB::statement('ALTER TABLE [rs_history_password] ADD CONSTRAINT [rs_history_password_user_id_foreign] FOREIGN KEY ([user_id]) REFERENCES [rs_user]([user_id]) ON DELETE CASCADE');
        } else {
            Schema::create('rs_history_password', function (Blueprint $table) {
                $table->id('history_id');
                $table->string('user_id', 20);
                $table->string('password', 100);
                $table->dateTime('modidate')->nullable();

                $table->foreign('user_id')->references('user_id')->on('rs_user')->cascadeOnDelete();
            });
        }

        // Existing users already have one password, so treat it as their first history entry.
        DB::table('rs_user')
            ->select(['user_id', 'password'])
            ->whereNotNull('password')
            ->where('password', '!=', '')
            ->orderBy('user_id')
            ->chunk(500, function ($users): void {
                $rows = [];

                foreach ($users as $user) {
                    $rows[] = [
                        'user_id' => $user->user_id,
                        'password' => $user->password,
                        'modidate' => now(),
                    ];
                }

                DB::table('rs_history_password')->insert($rows);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rs_history_password');
    }
};
