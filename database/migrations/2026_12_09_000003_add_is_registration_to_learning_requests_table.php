<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            // Membedakan pendaftaran peserta pada training yang sudah ada
            // (is_registration = true) dari usulan pelatihan external baru
            // (false), karena keduanya bisa sama-sama punya training_id
            // setelah usulan disetujui HRD.
            $table->boolean('is_registration')->default(false)->after('type');
        });

        DB::table('learning_requests')
            ->whereNotNull('training_id')
            ->where('type', 'internal')
            ->update(['is_registration' => true]);
    }

    public function down(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->dropColumn('is_registration');
        });
    }
};
