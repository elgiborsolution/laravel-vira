<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vira_eval_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->nullable()->index();
            $table->string('tenant')->nullable()->index();
            $table->string('session_id')->nullable();
            $table->string('tool')->nullable();
            $table->json('args')->nullable();
            $table->json('result')->nullable();
            $table->boolean('flagged')->default(false)->index();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vira_eval_logs');
    }
};
