<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus FK lama yang salah arah (ke users.id)
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->dropForeign('approval_logs_approver_id_foreign');
        });

        // 2. Tambah kolom sementara untuk menampung ULID hasil konversi
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->char('approver_id_new', 26)->nullable()->after('approver_id');
        });

        // 3. Migrasikan data lama: map user_id -> employee_id via tabel employees
        DB::statement("
            UPDATE approval_logs al
            INNER JOIN employees e ON e.user_id = al.approver_id
            SET al.approver_id_new = e.id
        ");

        // 4. Hapus kolom lama (bigint), rename kolom baru jadi approver_id
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->dropColumn('approver_id');
        });

        Schema::table('approval_logs', function (Blueprint $table) {
            $table->renameColumn('approver_id_new', 'approver_id');
        });

        // 5. Pasang FK baru yang benar ke employees.id, dan set NOT NULL kembali
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->char('approver_id', 26)->nullable(false)->change();
            $table->foreign('approver_id')->references('id')->on('employees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('approval_logs', function (Blueprint $table) {
            $table->dropForeign(['approver_id']);
        });

        Schema::table('approval_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('approver_id')->nullable()->change();
        });

        Schema::table('approval_logs', function (Blueprint $table) {
            $table->foreign('approver_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};