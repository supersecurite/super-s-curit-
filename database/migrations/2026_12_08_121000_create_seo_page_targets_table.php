<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL may have created the table before failing on a later index statement.
        // In that case, keep the existing data and let the migration complete.
        if (Schema::hasTable('seo_page_targets')) {
            return;
        }

        Schema::create('seo_page_targets', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 180);
            $table->string('locale', 5);
            $table->string('primary_keyword', 255)->nullable();
            $table->text('related_keywords')->nullable();
            $table->string('search_intent', 30)->nullable();
            $table->string('priority', 2)->nullable();
            $table->text('next_action')->nullable();
            $table->string('metrics_source', 30)->nullable();
            $table->decimal('average_position', 6, 2)->nullable();
            $table->unsignedInteger('impressions_last_28d')->nullable();
            $table->unsignedInteger('clicks_last_28d')->nullable();
            $table->date('metrics_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['path', 'locale']);
            // No keyword index: this admin table is small, and older MySQL builds
            // reject the full utf8mb4 locale + keyword composite key.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_page_targets');
    }
};
