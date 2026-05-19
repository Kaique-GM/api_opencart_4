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
        'email',
        'telefone',
        'metodo_pagamento',
        'total_pedido',
        'cpf_cnpj',
        'inscricao_estadual',
        'rua',
        'numero',
        'bairro',
        'cidade',
        'cep',
        'uf',
        'codigo_ibge',
        'transportadora',
        'frete_valor',
    ];

    public function produtos()
    {
        return $this->hasMany(ErpOrderProduct::class, 'order_id', 'order_id');
    }
}
