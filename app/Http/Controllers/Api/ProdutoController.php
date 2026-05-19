<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProdutoController extends Controller
{

    public function store(Request $request)
    {
        $produtos = $request->input('produtos');

        if (!is_array($produtos) || empty($produtos)) {
            return response()->json([
                'error' => 'The "produtos" field must be an array with at least one item.'
            ], 400);
        }

        DB::beginTransaction();

        /////////////////////////////////// Categoria ///////////////////////////////////

        try {

            $idsCriados = [];

            foreach ($produtos as $produto) {
                // Validação individual
                $validated = validator($produto, [
                    'codigo_comercial' => 'required|string',             // 'model'
                    'sku' => 'required|string',                         // 'sku'    
                    'descricao_resumida' => 'required|string',          // 'name'
                    'ficha_tecnica' => 'required|string',               // 'description'
                    'quantidade' => 'required|numeric|min:0',           // 'quantity'
                    'valor' => 'required|numeric|min:0',                // 'valor'
                    'categoria_nome' => 'required|string',              // 'category.name'
                    'subcategoria_nome' => 'nullable|string',
                    'subsubcategoria_nome' => 'nullable|string',
                    'imagens' => 'required|array|min:1',                 // 'image'
                    'imagens.*' => 'url',
                    'weight' => 'required|numeric|gt:0',               // peso e dimensões
                    'length' => 'required|numeric|gt:0',
                    'width'  => 'required|numeric|gt:0',
                    'height' => 'required|numeric|gt:0',
                ])->validate();


                //Verificar se a categoria já existe (por nome)
                $categoria = DB::table('oc_category_description')
                    ->where('name', $validated['categoria_nome'])
                    ->first();

                if (!$categoria) {
                    // Criar a categoria (oc_category + oc_category_description)
                    $category_id = DB::table('oc_category')->insertGetId([
                        'parent_id'     => 0,
                        'sort_order'    => 0,
                        'status'        => 1,
                    ]);

                    DB::table('oc_category_description')->insert([
                        'category_id' => $category_id,
                        'language_id' => 1,
                        'name'        => $validated['categoria_nome'],
                        'description' => '',
                        'meta_title'  => $validated['categoria_nome'],
                        'meta_description' => '',
                        'meta_keyword'     => '',
                    ]);

                    // Associação com a loja
                    DB::table('oc_category_to_store')->insert([
                        'category_id' => $category_id,
                        'store_id'    => 0,
                    ]);

                    // Adiciona o path da categoria
                    $this->insertCategoryPath($category_id, 0);
                } else {
                    $category_id = $categoria->category_id;
                }

                $subCategory_id = $category_id;

                // Subcategoria
                if (!empty($produto['subcategoria_nome'])) {

                    $sub = DB::table('oc_category_description')
                        ->where('name', $produto['subcategoria_nome'])
                        ->where('category_id', '!=', $subCategory_id) // evita conflito
                        ->first();

                    if (!$sub) {
                        $subId = DB::table('oc_category')->insertGetId([
                            'parent_id' => $subCategory_id,
                            'sort_order' => 0,
                            'status' => 1
                        ]);

                        DB::table('oc_category_description')->insert([
                            'category_id' => $subId,
                            'language_id' => 1,
                            'name'        => $produto['subcategoria_nome'],
                            'description' => '',
                            'meta_title'  => $produto['subcategoria_nome'],
                            'meta_description' => '',
                            'meta_keyword' => '',
                        ]);

                        DB::table('oc_category_to_store')->insert([
                            'category_id' => $subId,
                            'store_id'    => 0,
                        ]);

                        $this->insertCategoryPath($subId, $subCategory_id);
                    } else {
                        $subId = $sub->category_id;
                    }

                    $category_id = $subId;
                }

                // Sub-Subcategoria
                if (!empty($produto['subsubcategoria_nome'])) {

                    $subsub = DB::table('oc_category_description')
                        ->where('name', $produto['subsubcategoria_nome'])
                        ->first();

                    if (!$subsub) {
                        $subsubId = DB::table('oc_category')->insertGetId([
                            'parent_id' => $category_id, // vincula ao sub
                            'sort_order' => 0,
                            'status' => 1
                        ]);

                        DB::table('oc_category_description')->insert([
                            'category_id' => $subsubId,
                            'language_id' => 1,
                            'name'        => $produto['subsubcategoria_nome'],
                            'description' => '',
                            'meta_title'  => $produto['subsubcategoria_nome'],
                            'meta_description' => '',
                            'meta_keyword' => '',
                        ]);

                        DB::table('oc_category_to_store')->insert([
                            'category_id' => $subsubId,
                            'store_id'    => 0,
                        ]);

                        $this->insertCategoryPath($subsubId, $category_id);
                    } else {
                        $subsubId = $subsub->category_id;
                    }

                    $category_id = $subsubId; // categoria final do produto
                }

                /////////////////////////////////// Produto ///////////////////////////////////

                // Verifica se produto já existe pelo SKU
                $produtoExistente = DB::table('oc_product')->where('sku', $validated['sku'])->first();
                if ($produtoExistente) {
                    $idsCriados[] = [
                        'sku' => $validated['sku'],
                        'status' => 'ignored',
                        'reason' => 'A product with this SKU already exists'
                    ];
                    continue;
                }

                $imagens = $produto['imagens'];
                $imagemPrincipal = $imagens[0];


                // Criar o produto na tabela principal (oc_product)
                $product_id = DB::table('oc_product')->insertGetId([
                    'model'         => $validated['codigo_comercial'],
                    'sku'           => $validated['sku'],
                    'quantity'      => $validated['quantidade'],
                    'price'         => $validated['valor'],
                    'status'        => 1,
                    'image' => $imagemPrincipal ?? '',
                    'weight'         => $validated['weight'],
                    'length'         => $validated['length'],
                    'width'         => $validated['width'],
                    'height'         => $validated['height'],
                    'length_class_id' => 1,
                    'weight_class_id' => 2,
                    'date_added'    => now(),
                    'date_modified' => now(),
                    'date_available' => now(),
                ]);

                // Adiciona imagens adicionais
                foreach (array_slice($imagens, 1) as $sortOrder => $url) {
                    DB::table('oc_product_image')->insert([
                        'product_id' => $product_id,
                        'image' => $url,
                        'sort_order' => $sortOrder,
                    ]);
                }

                // Relacionar com a loja (produto e categoria)
                DB::table('oc_product_to_store')->insert([
                    'product_id' => $product_id,
                    'store_id'   => 0,
                ]);

                // Inserir a descrição do produto (oc_product_description)
                DB::table('oc_product_description')->insert([
                    'product_id'   => $product_id,
                    'language_id'  => 1,
                    'name'         => $validated['descricao_resumida'],
                    'description'  => $validated['ficha_tecnica'] ?? '',
                    'meta_title'   => $validated['descricao_resumida'],
                    'meta_description' => $validated['descricao_resumida'],
                    'meta_keyword'     => $validated['descricao_resumida'],
                ]);

                // Data disponível
                DB::table('oc_product')->where('product_id', $product_id)->update([
                    'date_available' => now(),
                ]);

                // Relacionar produto com a categoria
                DB::table('oc_product_to_category')->insert([
                    'product_id'  => $product_id,
                    'category_id' => $category_id,
                ]);

                $idsCriados[] = [
                    'sku' => $validated['sku'],
                    'status' => 'created',
                    'product_id' => $product_id
                ];
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'results' => $idsCriados
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to save product',
                'details' => $e->getMessage()
            ], 500);
        }
    }


    // Atualizar estoque de produtos
    public function stockUpdate(Request $request)
    {
        $produtos = $request->input('produtos');

        if (!is_array($produtos) || empty($produtos)) {
            return response()->json([
                'error' => 'The "produtos" field must be an array with at least one item.'
            ], 400);
        }

        DB::beginTransaction();

        try {
            $erros = [];
            $atualizados = [];

            foreach ($produtos as $index => $produto) {
                $validated = Validator::make($produto, [
                    'produto_id' => 'required|integer|exists:oc_product,product_id',
                    'quantidade' => 'required|numeric|min:0',
                ]);

                if ($validated->fails()) {
                    $erros[] = [
                        'index' => $index,
                        'produto_id' => $produto['produto_id'],
                        'errors' => $validated->errors()->toArray()
                    ];
                    continue;
                }

                // Atualiza o estoque
                DB::table('oc_product')
                    ->where('product_id', $produto['produto_id'])
                    ->update(['quantity' => $produto['quantidade']]);

                $atualizados[] = $produto['produto_id'];
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'updated_ids' => $atualizados,
                'errors' => $erros
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'Failed to update stock',
                'details' => $e->getMessage()
            ], 500);
        }
    }



    public function update(Request $request)
    {
        $produtos = $request->input('produtos');

        if (!is_array($produtos) || empty($produtos)) {
            return response()->json([
                'error' => 'The "produtos" field must be an array with at least one item.'
            ], 400);
        }

        DB::beginTransaction();

        try {
            $results = [];

            foreach ($produtos as $produto) {

                $validated = Validator::make($produto, [
                    'produto_id' => 'required|integer|exists:oc_product,product_id',
                    'codigo_comercial' => 'sometimes|string',
                    'sku' => 'sometimes|string',
                    'descricao_resumida' => 'sometimes|string',
                    'ficha_tecnica' => 'sometimes|string',
                    'valor' => 'sometimes|numeric|min:0',
                    'categoria_nome' => 'sometimes|string',
                    'imagens' => 'sometimes|array|min:1',
                    'imagens.*' => 'url',
                    'weight' => 'sometimes|numeric|gt:0',               // peso e dimensões
                    'length' => 'sometimes|numeric|gt:0',
                    'width'  => 'sometimes|numeric|gt:0',
                    'height' => 'sometimes|numeric|gt:0',
                ])->validate();

                $produtoId = $validated['produto_id'];

                /////////////////////////////////// Verifica SKU duplicado ///////////////////////////////////
                $skuBlocked = false;
                if (isset($validated['sku'])) {
                    $skuExistente = DB::table('oc_product')
                        ->where('sku', $validated['sku'])
                        ->where('product_id', '<>', $produtoId)
                        ->first();

                    if ($skuExistente) {
                        $skuBlocked = true;
                    }
                }


                /////////////////////////////////// Categoria ///////////////////////////////////

                $category_id = null;

                if (isset($validated['categoria_nome'])) {
                    $categoria = DB::table('oc_category_description')
                        ->where('name', $validated['categoria_nome'])
                        ->first();

                    if (!$categoria) {
                        $category_id = DB::table('oc_category')->insertGetId([
                            'parent_id' => 0,
                            'sort_order' => 0,
                            'status' => 1,
                        ]);

                        DB::table('oc_category_description')->insert([
                            'category_id' => $category_id,
                            'language_id' => 1,
                            'name' => $validated['categoria_nome'],
                            'description' => '',
                            'meta_title' => $validated['categoria_nome'],
                            'meta_description' => '',
                            'meta_keyword' => '',
                        ]);

                        DB::table('oc_category_to_store')->insert([
                            'category_id' => $category_id,
                            'store_id' => 0,
                        ]);

                        DB::table('oc_category_path')->insert([
                            'category_id' => $category_id,
                            'path_id' => $category_id,
                            'level' => 0,
                        ]);
                    } else {
                        $category_id = $categoria->category_id;
                    }
                }

                // Subcategoria
                if (!empty($produto['subcategoria_nome'])) {

                    $sub = DB::table('oc_category_description')
                        ->where('name', $produto['subcategoria_nome'])
                        ->first();

                    if (!$sub) {

                        $subId = DB::table('oc_category')->insertGetId([
                            'parent_id'  => $category_id,
                            'sort_order' => 0,
                            'status'     => 1,
                        ]);

                        DB::table('oc_category_description')->insert([
                            'category_id' => $subId,
                            'language_id' => 1,
                            'name'        => $produto['subcategoria_nome'],
                            'description' => '',
                            'meta_title'  => $produto['subcategoria_nome'],
                            'meta_description' => '',
                            'meta_keyword' => '',
                        ]);

                        DB::table('oc_category_to_store')->insert([
                            'category_id' => $subId,
                            'store_id'    => 0,
                        ]);

                        $paths = DB::table('oc_category_path')
                            ->where('category_id', $category_id)
                            ->orderBy('level', 'ASC')
                            ->get();

                        foreach ($paths as $p) {
                            DB::table('oc_category_path')->insert([
                                'category_id' => $subId,
                                'path_id'     => $p->path_id,
                                'level'       => $p->level,
                            ]);
                        }
                        DB::table('oc_category_path')->insert([
                            'category_id' => $subId,
                            'path_id'     => $subId,
                            'level'       => $paths->count(),
                        ]);
                    } else {
                        $subId = $sub->category_id;
                    }

                    $category_id = $subId; // aponta para a categoria final do produto
                }

                // Sub-subcategoria
                if (!empty($produto['subsubcategoria_nome'])) {

                    $subsub = DB::table('oc_category_description')
                        ->where('name', $produto['subsubcategoria_nome'])
                        ->first();

                    if (!$subsub) {

                        $subsubId = DB::table('oc_category')->insertGetId([
                            'parent_id'  => $category_id,
                            'sort_order' => 0,
                            'status'     => 1,
                        ]);

                        DB::table('oc_category_description')->insert([
                            'category_id' => $subsubId,
                            'language_id' => 1,
                            'name'        => $produto['subsubcategoria_nome'],
                            'description' => '',
                            'meta_title'  => $produto['subsubcategoria_nome'],
                            'meta_description' => '',
                            'meta_keyword' => '',
                        ]);

                        DB::table('oc_category_to_store')->insert([
                            'category_id' => $subsubId,
                            'store_id'    => 0,
                        ]);


                        // PATH correto
                        $paths = DB::table('oc_category_path')
                            ->where('category_id', $category_id)
                            ->orderBy('level', 'ASC')
                            ->get();

                        foreach ($paths as $p) {
                            DB::table('oc_category_path')->insert([
                                'category_id' => $subsubId,
                                'path_id'     => $p->path_id,
                                'level'       => $p->level,
                            ]);
                        }

                        DB::table('oc_category_path')->insert([
                            'category_id' => $subsubId,
                            'path_id'     => $subsubId,
                            'level'       => $paths->count(),
                        ]);
                    } else {
                        $subsubId = $subsub->category_id;
                    }

                    $category_id = $subsubId; // última categoria final
                }

                if (!empty($category_id)) {

                    DB::table('oc_product_to_category')->where('product_id', $produtoId)->delete();

                    DB::table('oc_product_to_category')->insert([
                        'product_id'  => $produtoId,
                        'category_id' => $category_id,
                    ]);
                }

                /////////////////////////////////// Produto ///////////////////////////////////
                $updateData = [];

                if (isset($validated['codigo_comercial'])) $updateData['model'] = $validated['codigo_comercial'];
                if (isset($validated['valor'])) $updateData['price'] = $validated['valor'];
                if (isset($validated['imagens'])) $updateData['image'] = $validated['imagens'][0] ?? '';
                if (isset($validated['weight'])) $updateData['weight'] = $validated['weight'];
                if (isset($validated['length'])) $updateData['length'] = $validated['length'];
                if (isset($validated['width']))  $updateData['width']  = $validated['width'];
                if (isset($validated['height'])) $updateData['height'] = $validated['height'];


                if (!$skuBlocked && isset($validated['sku'])) {
                    $updateData['sku'] = $validated['sku'];
                }

                if (!empty($updateData)) {
                    $updateData['date_modified'] = now();
                    DB::table('oc_product')->where('product_id', $produtoId)->update($updateData);
                }

                if (isset($validated['descricao_resumida']) || isset($validated['ficha_tecnica'])) {
                    $descUpdate = [];
                    if (isset($validated['descricao_resumida'])) {
                        $descUpdate['name'] = $validated['descricao_resumida'];
                        $descUpdate['meta_title'] = $validated['descricao_resumida'];
                        $descUpdate['meta_description'] = $validated['descricao_resumida'];
                        $descUpdate['meta_keyword'] = $validated['descricao_resumida'];
                    }
                    if (isset($validated['ficha_tecnica'])) {
                        $descUpdate['description'] = $validated['ficha_tecnica'];
                    }

                    if (!empty($descUpdate)) {
                        DB::table('oc_product_description')->where('product_id', $produtoId)->update($descUpdate);
                    }
                }

                // ========================== Imagens adicionais ==========================
                if (isset($validated['imagens'])) {
                    DB::table('oc_product_image')->where('product_id', $produtoId)->delete();
                    foreach (array_slice($validated['imagens'], 1) as $sortOrder => $url) {
                        DB::table('oc_product_image')->insert([
                            'product_id' => $produtoId,
                            'image' => $url,
                            'sort_order' => $sortOrder,
                        ]);
                    }
                }

                $result = [
                    'produto_id' => $produtoId,
                    'status' => 'updated'
                ];

                if ($skuBlocked) {
                    $result['sku_status'] = 'ignored';
                    $result['reason'] = 'SKU existe em outro produto';
                }

                $results[] = $result;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'results' => $results
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'Failed to update products',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    public function getCategory()
    {
        $categories = DB::table('oc_category as c')
            ->join('oc_category_description as cd', 'c.category_id', '=', 'cd.category_id')
            ->leftJoin('oc_category_description as parent_cd', function ($join) {
                $join->on('c.parent_id', '=', 'parent_cd.category_id')
                    ->where('parent_cd.language_id', 1);
            })
            ->select(
                'c.category_id',
                'cd.name as category_name',
                'c.parent_id',
                'parent_cd.name as parent_name'
            )
            ->where('cd.language_id', 1)
            ->orderBy('c.category_id')
            ->get();

        return response()->json($categories);
    }

    private function insertCategoryPath($category_id, $parent_id)
    {
        // Se pai for 0 → categoria raiz
        if ($parent_id == 0) {
            DB::table('oc_category_path')->insert([
                'category_id' => $category_id,
                'path_id'     => $category_id,
                'level'       => 0
            ]);
            return;
        }

        // Copiar paths do pai
        $paths = DB::table('oc_category_path')
            ->where('category_id', $parent_id)
            ->orderBy('level', 'ASC')
            ->get();

        foreach ($paths as $path) {
            DB::table('oc_category_path')->insert([
                'category_id' => $category_id,
                'path_id'     => $path->path_id,
                'level'       => $path->level + 1
            ]);
        }

        // Inserir o path da própria categoria
        DB::table('oc_category_path')->insert([
            'category_id' => $category_id,
            'path_id'     => $category_id,
            'level'       => $paths->count()
        ]);
    }
}
