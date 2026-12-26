<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['action_request_id']);
            $table->foreign('action_request_id')
                ->references('id')
                ->on('action_requests')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['action_request_id']);
            $table->foreign('action_request_id')
                ->references('id')
                ->on('action_requests')
                ->cascadeOnDelete();
        });
    }
};
