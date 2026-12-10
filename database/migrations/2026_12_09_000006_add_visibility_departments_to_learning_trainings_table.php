<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->json('visibility_departments')->nullable()->after('visibility_department');
        });

        // Pindahkan nilai departemen tunggal lama ke bentuk array.
        DB::table('learning_trainings')
            ->whereNotNull('visibility_department')
            ->orderBy('id')
            ->each(function ($training) {
                DB::table('learning_trainings')
                    ->where('id', $training->id)
                    ->update(['visibility_departments' => json_encode([$training->visibility_department])]);
            });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn('visibility_departments');
        });
    }
};
