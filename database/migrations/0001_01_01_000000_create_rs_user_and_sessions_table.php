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
        if (DB::connection()->getDriverName() === 'sqlsrv') {
            $this->createSqlServerTables();

            return;
        }

        Schema::create('rs_user', function (Blueprint $table) {
            // Primary Key
            $table->string('user_id', 20)->primary();

            // User Information
            $table->string('group_id', 10)->nullable();
            $table->string('user_name', 100)->nullable();
            $table->string('password', 100)->nullable();

            // Login Information
            $table->char('login_status', 1)->nullable();
            $table->dateTime('last_login')->nullable();
            $table->char('lock_status', 1)->nullable();
            $table->char('change_password', 1)->nullable();
            $table->dateTime('password_date')->nullable();

            // User Rules
            $table->string('user_rule', 4)->nullable();

            // Modification Information
            $table->string('modiby', 20)->nullable();
            $table->dateTime('modidate')->nullable();

            // Default User Settings
            $table->string('default_poli', 20)->nullable();
            $table->string('default_bangsal', 20)->nullable();

            // Doctor & Nurse Information
            $table->string('dr_id', 20)->nullable();
            $table->string('perawat_id', 20)->nullable();

            // Additional Information
            $table->string('md5', 225)->nullable();
            $table->string('nik_karyawan', 255)->nullable();
            $table->string('user_asli', 4)->nullable();

            // Menu User
            $table->char('menu_user', 1)->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id', 20)->nullable();
            $table->foreign('user_id')->references('user_id')->on('rs_user')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Create the SQL Server tables using the reference column types.
     */
    private function createSqlServerTables(): void
    {
        $reference = file_get_contents(database_path('schema/reference.sql'));

        if (preg_match('/CREATE TABLE \[rs_user\] \(.*?\n\);/is', $reference, $matches) !== 1) {
            throw new RuntimeException('RS_USER definition was not found in the reference schema.');
        }

        DB::statement($matches[0]);

        DB::statement('
            CREATE TABLE [sessions] (
                [id] nvarchar(255) NOT NULL PRIMARY KEY,
                [user_id] varchar(20) NULL,
                [ip_address] nvarchar(45) NULL,
                [user_agent] nvarchar(max) NULL,
                [payload] nvarchar(max) NOT NULL,
                [last_activity] int NOT NULL
            )
        ');

        DB::statement('CREATE INDEX [sessions_last_activity_index] ON [sessions] ([last_activity])');
        DB::statement('ALTER TABLE [sessions] ADD CONSTRAINT [sessions_user_id_foreign] FOREIGN KEY ([user_id]) REFERENCES [rs_user]([user_id]) ON DELETE SET NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('rs_user');
    }
};
