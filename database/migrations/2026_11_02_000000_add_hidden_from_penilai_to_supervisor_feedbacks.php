<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Atasan Penilai bisa "menutup" tanggapan & rekomendasinya dari Penilai
     * pegawai tsb. Default false = Penilai boleh melihatnya.
     */
    public function up(): void
    {
        Schema::table('supervisor_feedbacks', function (Blueprint $table) {
            if (! Schema::hasColumn('supervisor_feedbacks', 'hidden_from_penilai')) {
                $table->boolean('hidden_from_penilai')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('supervisor_feedbacks', function (Blueprint $table) {
            if (Schema::hasColumn('supervisor_feedbacks', 'hidden_from_penilai')) {
                $table->dropColumn('hidden_from_penilai');
            }
        });
    }
};
