<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'barcode',
        'name_en',
        'name_ar',
        'category',
        'brand',
        'item_type',
        'unit',
        'purchase_price',
        'selling_price',
        'tax_rate',
        'tax_category',
        'is_purchasable',
        'is_sellable',
        'allowed_sections',
        'reorder_level',
        'specifications',
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'is_purchasable' => 'boolean',
            'is_sellable' => 'boolean',
            'allowed_sections' => 'array',
            'specifications' => 'array',
            'reorder_level' => 'integer',
        ];
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
