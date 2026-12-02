<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'grand_total',
    'sub_total',
    'discount',
    'delivery_charges',
    'name',
    'email',
    'phone',
    'mobile',
    'address',
    'city',
    'state',
    'zip',
    'country',
    'status',
    'payment_method',
    'payment_status'
])]
class Order extends Model
{
    use HasFactory;

    /**
     * Get the user that owns the order.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
