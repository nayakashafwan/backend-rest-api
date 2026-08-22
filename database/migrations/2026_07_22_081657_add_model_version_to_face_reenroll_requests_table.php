<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('face_reenroll_requests', function (Blueprint $table) {
            $table->string('model_version')->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('face_reenroll_requests', function (Blueprint $table) {
            $table->dropColumn('model_version');
        });
    }
};
