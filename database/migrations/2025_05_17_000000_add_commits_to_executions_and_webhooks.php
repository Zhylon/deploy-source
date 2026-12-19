<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('executions', function (Blueprint $table): void {
            $table->json('commit')->nullable();
        });

        Schema::table('webhooks', function (Blueprint $table): void {
            $table->json('last_push')->nullable();
            $table->timestamp('last_push_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('executions', function (Blueprint $table): void {
            $table->dropColumn('commit');
        });

        Schema::table('webhooks', function (Blueprint $table): void {
            $table->dropColumn(['last_push', 'last_push_at']);
        });
    }
};
