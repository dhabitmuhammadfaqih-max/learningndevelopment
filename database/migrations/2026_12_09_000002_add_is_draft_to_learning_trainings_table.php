<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            // Draft = dibuat otomatis saat HRD menyetujui usulan, tapi belum
            // disimpan lewat form (lihat LearningController::approve()).
            $table->boolean('is_draft')->default(false)->after('flyer_path');
        });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn('is_draft');
        });
    }
};