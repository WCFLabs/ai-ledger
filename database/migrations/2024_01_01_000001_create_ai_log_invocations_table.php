<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_ledger_invocations', function (Blueprint $table) {
            $table->id();
            $table->char('invocation_id', 36)->unique();
            $table->string('agent_class');
            $table->string('provider', 100);
            $table->string('model', 100);
            $table->longText('prompt')->nullable();
            $table->longText('response_text')->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('cache_write_input_tokens')->default(0);
            $table->unsignedInteger('cache_read_input_tokens')->default(0);
            $table->unsignedInteger('reasoning_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 12, 8)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->boolean('is_streaming')->default(false);
            $table->string('finish_reason', 50)->nullable();
            $table->unsignedInteger('steps_count')->default(0);
            $table->enum('status', ['started', 'completed', 'failed'])->default('started');
            $table->char('conversation_id', 36)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('tags')->nullable();
            $table->json('citations')->nullable();
            $table->timestamps();

            $table->index('agent_class');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_ledger_invocations');
    }
};
