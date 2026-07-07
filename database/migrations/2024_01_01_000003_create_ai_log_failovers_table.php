<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_ledger_failovers', function (Blueprint $table) {
            $table->id();
            $table->char('invocation_id', 36)->nullable()->index();
            $table->string('agent_class')->nullable();
            $table->string('from_provider', 100);
            $table->string('from_model', 100);
            $table->string('exception_class');
            $table->text('exception_message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_ledger_failovers');
    }
};
