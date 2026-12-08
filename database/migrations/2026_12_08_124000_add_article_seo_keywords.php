<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['articles', 'security_tips'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'seo_primary_keyword')) {
                    $table->string('seo_primary_keyword', 255)->nullable();
                }

                if (! Schema::hasColumn($tableName, 'seo_related_keywords')) {
                    $table->text('seo_related_keywords')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['articles', 'security_tips'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $columns = array_filter([
                    Schema::hasColumn($tableName, 'seo_primary_keyword') ? 'seo_primary_keyword' : null,
                    Schema::hasColumn($tableName, 'seo_related_keywords') ? 'seo_related_keywords' : null,
                ]);

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
