<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karma_turns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->uuid('thread');
            $table->string('kind', 20);
            $table->text('question');
            $table->mediumText('reply')->nullable();
            $table->string('source');
            $table->unsignedInteger('elapsed_ms');
            $table->boolean('flagged')->default(false);
            $table->text('correction')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'thread', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karma_turns');
    }
};
