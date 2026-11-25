<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_barang')->constrained('barang')->restrictOnDelete();
            $table->string('jenis_mutasi', 10);
            $table->integer('jumlah');
            $table->date('tanggal');
            $table->text('keperluan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('id_barang');
            $table->index('tanggal');
        });

        // CHECK constraint hanya untuk PostgreSQL (SQLite untuk tes tidak mendukung ADD CONSTRAINT)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE mutasi_stok ADD CONSTRAINT mutasi_stok_jenis_mutasi_check CHECK (jenis_mutasi IN ('Masuk', 'Keluar'))");
            DB::statement('ALTER TABLE mutasi_stok ADD CONSTRAINT mutasi_stok_jumlah_check CHECK (jumlah > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
