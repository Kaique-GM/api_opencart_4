<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OcErpOrderPagos extends Model
{
    use HasFactory;

    protected $table = 'oc_erp_order_pagos';

    protected $fillable = [
        'order_id',
        'cliente_nome',
        'cpf_cnpj',
        'inscricao_estadual', // Não é obrigatório
        'endereco_completo',
        'codigo_ibge', // Não é obrigatório
        'transportadora',
        'frete_valor',
    ];

     public function produtos()
    {
        return $this->hasMany(ErpOrderProduct::class, 'order_id', 'order_id');
    }
}
