<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('oc_erp_order_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('cliente_nome');
            $table->string('cpf_cnpj', 30)->nullable();
            $table->string('inscricao_estadual', 30)->nullable(); // Não é obrigatório
            $table->text('endereco_completo')->nullable();
            $table->string('codigo_ibge', 10)->nullable(); // Não é obrigatório
            $table->string('transportadora')->nullable();
            $table->decimal('frete_valor', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oc_erp_order_pagos');
    }
};
