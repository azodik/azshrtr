<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_request_logs', function (Blueprint $table): void {
            $table->string('request_id', 64)->nullable()->after('id')->index();
            $table->string('route_name')->nullable()->after('path');
            $table->unsignedInteger('response_bytes')->default(0)->after('latency_ms');
            $table->boolean('billable')->default(false)->after('response_bytes');
            $table->string('ip_address', 45)->nullable()->after('billable');
            $table->string('user_agent', 1000)->nullable()->after('ip_address');
            $table->json('metadata')->nullable()->after('user_agent');
            $table->date('occurred_on')->nullable()->after('metadata')->index();
        });
    }

    public function down(): void
    {
        Schema::table('api_request_logs', function (Blueprint $table): void {
            $table->dropIndex(['request_id']);
            $table->dropIndex(['occurred_on']);
            $table->dropColumn([
                'request_id',
                'route_name',
                'response_bytes',
                'billable',
                'ip_address',
                'user_agent',
                'metadata',
                'occurred_on',
            ]);
        });
    }
};
