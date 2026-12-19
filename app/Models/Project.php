<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'slug',
        'name_en',
        'name_ar',
        'category',
        'location',
        'district',
        'status',
        'completion_year',
        'area_sqm',
        'budget',
        'summary_en',
        'summary_ar',
        'image_url',
        'highlights',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'area_sqm' => 'integer',
            'highlights' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
