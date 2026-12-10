<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur sertifikat Learning dihapus. Tabel dibuat nullable-free dan tidak
 * dipakai lagi, jadi aman dibuang. dropIfExists supaya migration tetap
 * jalan di database yang belum pernah membuat tabelnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('learning_certificates');
    }

    public function down(): void
    {
        // Sengaja tidak dibuat ulang: fitur sertifikat sudah dihapus.
    }
};
