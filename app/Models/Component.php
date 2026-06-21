<?php

/**
 * Modello Eloquent di un componente hardware nel catalogo StackPC.
 * Contiene prezzo, wattaggio, SKU, brand e attributi tecnici usati dalle regole di compatibilità.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Component extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'price',
        'watt',
        'attributes',
        'brand',
    ];

    protected $casts = [
        'attributes' => 'array',
        'price' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
