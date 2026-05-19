<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OcErpOrderPagos;
use Illuminate\Http\Request;
use App\Models\OrderDocument;
use Illuminate\Support\Facades\DB;

class DocumentController extends Controller
{
    public function store(Request $request, $order_id)
    {

        // Validação dos arquivos
        try {
            $request->validate([
                'xml'   => 'required|file|mimes:xml|max:5120',
                'danfe' => 'required|file|mimes:pdf,jpeg,png|max:10240',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }


        // Salva os arquivos no disco 'documents'
        $xmlPath = $request->file('xml')->storeAs("orders/{$order_id}", 'document.xml', 'documents');
        $danfePath = $request->file('danfe')->storeAs("orders/{$order_id}", 'danfe.pdf', 'documents');

        // Grava ou atualiza no banco
        $orderDocument = OrderDocument::updateOrCreate(
            ['order_id' => $order_id],
            ['xml_path' => $xmlPath, 'danfe_path' => $danfePath]
        );

        //Atualiza o status e adiciona no history e remover da OcErpOrderPagos
        DB::transaction(function () use ($order_id) {

            DB::table('oc_order')
                ->where('order_id', $order_id)
                ->update([
                    'order_status_id' => 15, // Processed
                    'date_modified'   => now()
                ]);

            DB::table('oc_order_history')->insert([
                'order_id'         => $order_id,
                'order_status_id'  => 15,
                'notify'           => 0,
                'comment'          => 'Pedido faturado',
                'date_added'       => now()
            ]);

            OcErpOrderPagos::where('order_id', $order_id)->delete();
        });

        if ($orderDocument->wasRecentlyCreated) {
            $message = 'Files saved successfully.';
        } else {
            $message = 'Files updated successfully.';
        }

        return response()->json([
            'message' => $message
        ], 201);
    }
}
