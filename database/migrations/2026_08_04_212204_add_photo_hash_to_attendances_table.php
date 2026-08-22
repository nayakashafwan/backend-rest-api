<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('check_in_photo_hash', 64)->nullable()->after('check_in_photo_path');
            $table->string('check_out_photo_hash', 64)->nullable()->after('check_out_photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_photo_hash', 'check_out_photo_hash']);
        });
    }
};