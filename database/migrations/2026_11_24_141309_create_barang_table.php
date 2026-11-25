<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode_barang', 50);
            $table->string('nama_barang', 150);
            $table->string('satuan', 30);
            $table->integer('stok_minimum')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Partial unique index: kode_barang hanya harus unik untuk data aktif (belum soft delete)
        DB::statement(
            'CREATE UNIQUE INDEX barang_kode_barang_active_unique ON barang (kode_barang) WHERE deleted_at IS NULL'
        );

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE barang ADD CONSTRAINT barang_stok_minimum_check CHECK (stok_minimum >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
