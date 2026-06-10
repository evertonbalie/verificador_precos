<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
   protected $fillable = ['sku', 'name', 'url', 'is_active'];

    public function priceHistories()
    {
        return $this->hasMany(PriceHistory::class);
    }
}
