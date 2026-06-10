<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_mutation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->integer('stok_awal');
            $table->integer('jumlah_perubahan');
            $table->integer('stok_akhir');
            $table->enum('tipe_kejadian', ['barang_masuk', 'penjualan', 'retur_baik', 'retur_rusak', 'stock_opname']);
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // Index
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutation_logs');
    }
};
