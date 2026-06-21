<?php

/**
 * Modello Eloquent del preventivo generato da una build StackPC completata o parziale.
 * Conserva prezzo totale e snapshot JSON della configurazione al momento dell'emissione.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use HasFactory;

    protected $fillable = [
        'build_id',
        'user_id',
        'price',
        'snapshot',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'snapshot' => 'array',
    ];

    public function build()
    {
        return $this->belongsTo(Build::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
