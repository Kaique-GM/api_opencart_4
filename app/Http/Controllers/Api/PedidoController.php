<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\OcErpOrderPagos;

class PedidoController extends Controller
{
    public function index()
    {
        try {
            $pedidos = OcErpOrderPagos::with('produtos')->get();

            $dados = $pedidos->map(function ($pedido) {
                return [
                    'order_id'          => $pedido->order_id,
                    'cliente_nome'      => $pedido->cliente_nome,
                    'cpf_cnpj'          => $pedido->cpf_cnpj,
                    'inscricao_estadual' => $pedido->inscricao_estadual, // Não é obrigatório
                    'endereco_completo' => $pedido->endereco_completo,
                    'codigo_ibge'       => $pedido->codigo_ibge, // Não é obrigatório
                    'transportadora'    => $pedido->transportadora,
                    'frete_valor'       => $pedido->frete_valor,
                    'produtos'          => $pedido->produtos->map(function ($produto) {
                        return [
                            'product_id'       => $produto->product_id,
                            'codigo_comercial' => $produto->codigo_comercial,
                            'sku'              => $produto->sku,
                            'quantidade'       => $produto->quantidade,
                            'valor'            => $produto->valor,
                        ];
                    }),
                ];
            });

            return response()->json([
                'status' => 'success',
                'total_pedidos' => $dados->count(),
                'data' => $dados
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch orders',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}
