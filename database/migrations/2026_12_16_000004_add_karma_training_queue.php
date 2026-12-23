<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karma_turns', function (Blueprint $table) {
            $table->string('training_status', 12)->nullable();
            $table->char('training_key', 64)->nullable();
            $table->index(['training_status', 'training_key']);
        });
    }

    public function down(): void
    {
        Schema::table('karma_turns', function (Blueprint $table) {
            $table->dropIndex(['training_status', 'training_key']);
            $table->dropColumn(['training_status', 'training_key']);
        });
    }
};
