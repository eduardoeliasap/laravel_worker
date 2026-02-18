<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('job_uuid')->unique()->comment('UUID gerado pelo Laravel Queue');
            $table->string('status')->default('processing')->comment('processing | done | failed');
            $table->string('type')->nullable()->comment('Tipo da notificação (email, push, etc.)');
            $table->string('recipient')->nullable();
            $table->jsonb('payload')->comment('Payload completo recebido pelo job');
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->text('error_message')->nullable()->comment('Mensagem de erro em caso de falha');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
