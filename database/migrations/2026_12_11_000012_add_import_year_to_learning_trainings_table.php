<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            // Tahun jadwal hasil import Excel. Dipakai untuk mendeteksi duplikat
            // per tahun; data training biasa (dibuat lewat form) dibiarkan null.
            $table->unsignedSmallInteger('import_year')->nullable()->after('planned_month')->index();
        });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn('import_year');
        });
    }
};
