<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_ledger_tool_calls', function (Blueprint $table) {
            $table->id();
            $table->char('invocation_id', 36)->nullable()->index();
            $table->string('tool_invocation_id')->unique();
            $table->enum('tool_type', ['agent', 'mcp_server', 'mcp_client'])->default('agent');
            $table->string('agent_class')->nullable();
            $table->string('tool_class');
            $table->string('tool_name');
            $table->json('arguments')->nullable();
            $table->longText('result')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->enum('status', ['started', 'completed', 'failed'])->default('started');
            $table->json('tags')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index('tool_name');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_ledger_tool_calls');
    }
};
