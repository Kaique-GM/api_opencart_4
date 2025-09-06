<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ErpOrderProduct extends Model
{
    use HasFactory;

    protected $table = 'oc_erp_order_product';

    protected $fillable = [
        'order_id',
        'product_id',
        'codigo_comercial',
        'sku',
        'quantidade',
        'valor',
    ];

}
