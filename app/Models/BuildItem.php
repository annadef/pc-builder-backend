<?php

/**
 * Modello Eloquent per una riga componente all'interno di una build StackPC.
 * Memorizza quantità e prezzo unitario collegati al catalogo Component.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BuildItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'build_id',
        'component_id',
        'quantity',
        'price',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2',
    ];

    public function build()
    {
        return $this->belongsTo(Build::class);
    }

    public function component()
    {
        return $this->belongsTo(Component::class);
    }
}
