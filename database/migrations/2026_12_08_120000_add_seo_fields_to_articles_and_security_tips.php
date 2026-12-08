<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['articles', 'security_tips'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('seo_title')->nullable();
                $table->string('seo_description', 1000)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['articles', 'security_tips'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['seo_title', 'seo_description']);
            });
        }
    }
};
