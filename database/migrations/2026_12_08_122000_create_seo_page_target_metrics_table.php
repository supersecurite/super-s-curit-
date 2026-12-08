<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_page_target_metrics')) {
            Schema::create('seo_page_target_metrics', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('seo_page_target_id')->constrained()->cascadeOnDelete();
                $table->string('source', 30);
                $table->date('checked_at');
                $table->decimal('average_position', 6, 2)->nullable();
                $table->unsignedInteger('impressions_last_28d')->nullable();
                $table->unsignedInteger('clicks_last_28d')->nullable();
                $table->timestamps();
            });
        }

        // MySQL limits index identifiers to 64 characters. Keep these names
        // short, and add them separately so a retry can repair a table left by
        // a previous partially successful migration.
        $indexes = collect(Schema::getIndexes('seo_page_target_metrics'))
            ->pluck('name');

        if (! $indexes->contains('seo_target_metric_period_uq')) {
            Schema::table('seo_page_target_metrics', function (Blueprint $table): void {
                $table->unique(
                    ['seo_page_target_id', 'source', 'checked_at'],
                    'seo_target_metric_period_uq'
                );
            });
        }

        if (! $indexes->contains('seo_target_metric_date_idx')) {
            Schema::table('seo_page_target_metrics', function (Blueprint $table): void {
                $table->index(
                    ['seo_page_target_id', 'checked_at'],
                    'seo_target_metric_date_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_page_target_metrics');
    }
};
