<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->string('trainer')->nullable()->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('learning_trainings', function (Blueprint $table) {
            $table->dropColumn('trainer');
        });
    }
};
