<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;
    protected $fillable = [
        'title', 
        'user_id', 
        'customer_description',
        'status_id',
        'price',
        'manager_description'
    ];
    public function status(): BelongsTo
    {
        return $this->belongsTo(OrderStatus::class);
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
