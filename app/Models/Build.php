<?php

/**
 * Modello Eloquent di una configurazione PC StackPC salvata dall'utente.
 * Aggrega totali prezzo/watt, stato di completezza e righe componente (BuildItem).
 */

namespace App\Models;

use App\Enums\BuildStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Build extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'total_price',
        'total_watt',
        'status',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'total_watt' => 'integer',
        'status' => BuildStatus::class,
    ];

    protected $appends = [
        'status_label',
    ];

    public function items()
    {
        return $this->hasMany(BuildItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status?->label() ?? '';
    }
}
