<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('editorial_mcp_tokens') || Schema::hasColumn('editorial_mcp_tokens', 'provider')) {
            return;
        }

        Schema::table('editorial_mcp_tokens', function (Blueprint $table): void {
            $table->string('provider', 80)->default('Non précisé')->after('name');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('editorial_mcp_tokens') && Schema::hasColumn('editorial_mcp_tokens', 'provider')) {
            Schema::table('editorial_mcp_tokens', function (Blueprint $table): void {
                $table->dropColumn('provider');
            });
        }
    }
};
