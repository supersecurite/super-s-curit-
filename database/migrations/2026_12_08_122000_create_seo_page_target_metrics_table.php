<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_page_target_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seo_page_target_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30);
            $table->date('checked_at');
            $table->decimal('average_position', 6, 2)->nullable();
            $table->unsignedInteger('impressions_last_28d')->nullable();
            $table->unsignedInteger('clicks_last_28d')->nullable();
            $table->timestamps();
            $table->unique(['seo_page_target_id', 'source', 'checked_at']);
            $table->index(['seo_page_target_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_page_target_metrics');
    }
};
