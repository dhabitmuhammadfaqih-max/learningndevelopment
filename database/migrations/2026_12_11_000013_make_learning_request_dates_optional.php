<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->date('proposed_start_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->date('proposed_start_date')->nullable(false)->change();
        });
    }
};
