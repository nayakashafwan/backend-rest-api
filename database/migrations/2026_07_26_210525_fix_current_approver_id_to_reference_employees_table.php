<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            // Hapus FK lama yang salah arah (ke users.id)
            $table->dropForeign('requests_current_approver_id_foreign');
        });

        Schema::table('requests', function (Blueprint $table) {
            // Ubah tipe kolom dari bigint ke char(26) supaya cocok dengan employees.id (ULID)
            $table->char('current_approver_id', 26)->nullable()->change();
        });

        Schema::table('requests', function (Blueprint $table) {
            // Pasang FK baru yang benar, mengarah ke employees.id
            $table->foreign('current_approver_id')->references('id')->on('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->dropForeign(['current_approver_id']);
        });

        Schema::table('requests', function (Blueprint $table) {
            $table->unsignedBigInteger('current_approver_id')->nullable()->change();
        });

        Schema::table('requests', function (Blueprint $table) {
            $table->foreign('current_approver_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};