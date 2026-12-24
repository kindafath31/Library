<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Book extends Model
{
    protected $fillable = [
        'name',
        'author',
        'category_id',
        'quantity',
        'price',
        'description'
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    public function borrowingItems(): HasMany
{
    return $this->hasMany(BorrowingItem::class);
}
}