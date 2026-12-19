<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicInquiry extends Model
{
    protected $fillable = [
        'inquiry_type',
        'full_name',
        'company_name',
        'phone',
        'email',
        'product_id',
        'quantity',
        'service_interest',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
