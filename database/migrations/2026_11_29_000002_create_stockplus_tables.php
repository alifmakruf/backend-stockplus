<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 2. Data item updated dari import & barang baru
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('type', 64)->nullable();
            $table->string('group', 64)->nullable();
            $table->string('brand', 64)->default('NO MERK');
            $table->unsignedBigInteger('cost')->default(0);
            $table->unsignedBigInteger('price')->default(0);
            $table->integer('stock')->default(0);
            $table->boolean('is_new')->default(false);
            $table->timestamp('last_imported_at')->nullable();
            $table->timestamps();
        });

        // 3. Data export (catatan export DATA ITEM 1 HARGA ke iPOS)
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->string('shift', 20)->default('Pagi');
            $table->string('exported_by', 100);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('item_count')->default(0);
            $table->unsignedInteger('total_qty')->default(0);
            $table->json('rows');
            $table->string('status', 30)->default('Terkirim');
            $table->timestamps();
        });

        // 4. Data riwayat (Barang Baru & Penyesuaian stok)
        Schema::create('histories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->string('by', 100);
            $table->string('shift', 20)->default('Pagi');
            $table->string('date_label', 40);
            $table->string('status', 30)->default('Terkirim');
            $table->json('rows');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Rekomendasi tambahan: pengaturan workspace & status import terakhir lintas device
        Schema::create('workspace_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_settings');
        Schema::dropIfExists('histories');
        Schema::dropIfExists('exports');
        Schema::dropIfExists('items');
    }
};
