<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karma_intents', function (Blueprint $table) {
            $table->id();
            $table->uuid('group_key')->index();
            $table->string('phrase', 500);
            $table->char('fingerprint', 64)->unique();
            $table->string('intent', 40);
        });
        $group = (string) Illuminate\Support\Str::uuid();
        foreach (['mera aaj kon subject k class h', 'aaj kaun sa subject hai', 'aaj kya padhaya jayega'] as $phrase) {
            DB::table('karma_intents')->insert([
                'group_key' => $group, 'phrase' => $phrase, 'fingerprint' => hash('sha256', $phrase), 'intent' => 'today',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('karma_intents');
    }
};
