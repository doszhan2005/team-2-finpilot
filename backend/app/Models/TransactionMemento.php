<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionMemento extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'original_id', 'snapshot', 'expires_at'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'expires_at' => 'datetime'];
    }
}
