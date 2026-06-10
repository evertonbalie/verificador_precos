<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceHistory extends Model
{
   protected $fillable = ['product_id', 'regular_price', 'sale_price', 'discount_percentage'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
