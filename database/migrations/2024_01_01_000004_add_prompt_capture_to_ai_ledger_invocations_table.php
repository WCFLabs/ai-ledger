<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_ledger_invocations', function (Blueprint $table) {
            $table->longText('system_prompt')->nullable()->after('prompt');
            $table->json('messages')->nullable()->after('system_prompt');
        });
    }

    public function down(): void
    {
        Schema::table('ai_ledger_invocations', function (Blueprint $table) {
            $table->dropColumn(['system_prompt', 'messages']);
        });
    }
};
