<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Budget extends Model
{
    protected $fillable = ['user_id', 'category_id', 'scope', 'month', 'amount', 'currency', 'previous_amount'];

    protected $hidden = ['scope'];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'budget_categories');
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'previous_amount' => 'decimal:2'];
    }
}
