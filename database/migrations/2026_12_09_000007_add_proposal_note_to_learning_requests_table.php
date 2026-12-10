<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->text('proposal_note')->nullable()->after('training_title');
        });
    }

    public function down(): void
    {
        Schema::table('learning_requests', function (Blueprint $table) {
            $table->dropColumn('proposal_note');
        });
    }
};
