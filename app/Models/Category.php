<?php

/**
 * Modello Eloquent delle categorie hardware StackPC (CPU, RAM, GPU, ecc.).
 * Definisce ordine nel configuratore, requisiti di completezza e limiti quantità per categoria.
 */

namespace App\Models;

use App\Support\BuildItemQuantity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'short_label',
        'sort_order',
        'required_for_complete',
        'optional_for_complete',
    ];

    protected $casts = [
        'required_for_complete' => 'boolean',
        'optional_for_complete' => 'boolean',
    ];

    protected $appends = [
        'max_quantity',
        'quantity_label',
    ];

    public function getMaxQuantityAttribute(): int
    {
        return BuildItemQuantity::maxForCategorySlug($this->slug);
    }

    public function getQuantityLabelAttribute(): ?string
    {
        return BuildItemQuantity::quantityLabelForCategorySlug($this->slug);
    }

    public function components()
    {
        return $this->hasMany(Component::class);
    }
}
