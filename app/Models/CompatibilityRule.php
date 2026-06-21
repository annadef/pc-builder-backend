<?php

/**
 * Modello Eloquent delle regole di compatibilità tra tipologie di componente StackPC.
 * Ogni regola confronta attributi (es. socket, tipo RAM) e fornisce un messaggio d'errore localizzato.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompatibilityRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'type_a',
        'type_b',
        'rule',
        'message',
    ];

    protected $casts = [
        'rule' => 'array',
    ];
}
