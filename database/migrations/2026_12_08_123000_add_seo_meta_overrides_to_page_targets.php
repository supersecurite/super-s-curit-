<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_page_targets')) {
            return;
        }

        Schema::table('seo_page_targets', function (Blueprint $table): void {
            if (! Schema::hasColumn('seo_page_targets', 'seo_title')) {
                $table->string('seo_title', 255)->nullable();
            }

            if (! Schema::hasColumn('seo_page_targets', 'seo_description')) {
                $table->string('seo_description', 320)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('seo_page_targets')) {
            return;
        }

        Schema::table('seo_page_targets', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('seo_page_targets', 'seo_title') ? 'seo_title' : null,
                Schema::hasColumn('seo_page_targets', 'seo_description') ? 'seo_description' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
