<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('priority');
            $table->string('provider');
            $table->string('model');
            $table->unsignedInteger('timeout_ms');
            $table->timestamps();

            $table->unique(['tenant_id', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_configs');
    }
};
