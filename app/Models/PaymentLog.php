<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    protected $table = 'payment_logs';
    protected $primaryKey = 'log_id';

    protected $fillable = [
        'order_id',
        'user_id',
        'previous_status',
        'new_status',
        'rejection_note',
        'action',
    ];

    /**
     * Order that this log belongs to.
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /**
     * User (cashier) who made the change.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
