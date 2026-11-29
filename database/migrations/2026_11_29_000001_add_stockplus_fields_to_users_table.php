<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->string('passkey')->nullable()->after('password');
            $table->string('role', 20)->default('Karyawan')->after('passkey');
            $table->string('shift', 20)->default('Pagi')->after('role');
            $table->string('api_token', 80)->nullable()->unique()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'passkey', 'role', 'shift', 'api_token']);
        });
    }
};
