<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMutation extends Model
{
    protected $fillable = ['product_id', 'type', 'qty', 'stock_before', 'stock_after', 'reference'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}