<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fix onDelete behavior for user_id foreign keys on audit/financial tables.
 *
 * Changed from: onDelete('cascade')  — akan menghapus data keuangan jika user dihapus
 * Changed to:   onDelete('restrict') — memblok penghapusan user yang masih punya data terkait
 *
 * Tables affected:
 *  - cashier_sessions  (user_id)
 *  - transactions      (user_id)
 *  - stock_ins         (user_id)
 *  - stock_adjustments (user_id)
 *  - returns           (user_id)
 *  - stock_mutation_logs (user_id)
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- cashier_sessions ---
        Schema::table('cashier_sessions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
        });

        // --- transactions ---
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
        });

        // --- stock_ins ---
        Schema::table('stock_ins', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
        });

        // --- stock_adjustments ---
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
        });

        // --- returns ---
        Schema::table('returns', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
        });

        // --- stock_mutation_logs ---
        Schema::table('stock_mutation_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        // Revert back to cascade (original behavior)
        Schema::table('cashier_sessions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::table('stock_ins', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::table('returns', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::table('stock_mutation_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
