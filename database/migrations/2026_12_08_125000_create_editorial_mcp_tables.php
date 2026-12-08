<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_mcp_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreign('user_id', 'ed_mcp_token_user_fk')->references('id')->on('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('token_hash', 64);
            $table->string('token_preview', 30);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique('token_hash', 'ed_mcp_token_hash_uq');
        });

        Schema::create('editorial_ai_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('token_id')->nullable();
            $table->foreign('token_id', 'ed_ai_action_token_fk')->references('id')->on('editorial_mcp_tokens')->nullOnDelete();
            $table->foreignId('user_id')->nullable();
            $table->foreign('user_id', 'ed_ai_action_user_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable();
            $table->foreign('reviewed_by', 'ed_ai_action_reviewer_fk')->references('id')->on('users')->nullOnDelete();
            $table->string('tool_name', 100);
            $table->string('action_type', 20);
            $table->string('entity_type', 30);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('summary', 255);
            $table->text('reasoning');
            $table->json('parameters');
            $table->json('previous_state')->nullable();
            $table->json('result_payload')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index('status', 'ed_ai_action_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_ai_actions');
        Schema::dropIfExists('editorial_mcp_tokens');
    }
};
