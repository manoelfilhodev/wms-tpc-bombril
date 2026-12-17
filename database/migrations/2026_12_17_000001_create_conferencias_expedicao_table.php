<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conferencias_expedicao', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unidade_id');
            $table->unsignedBigInteger('usuario_id');
            $table->string('dt', 9);
            $table->uuid('client_uuid')->unique();
            $table->unsignedInteger('revisao');
            $table->string('cracha', 6);
            $table->unsignedInteger('skus_esperados');
            $table->unsignedInteger('skus_conferidos');
            $table->string('status', 24);
            $table->json('itens');
            $table->json('referencia');
            $table->json('comparacao');
            $table->json('decisoes');
            $table->timestamp('finalizada_em')->nullable();
            $table->timestamps();
            $table->unique(['unidade_id', 'dt']);
            $table->index(['unidade_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conferencias_expedicao');
    }
};
