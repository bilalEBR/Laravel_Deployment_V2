<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HotelScoped;

class Order extends Model
{
    use HasFactory, HotelScoped;
    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_phone',
        'hotel_id',
        'item_id',
        'order_note',
        'order_source',
        'number',
        'order_type',
        'order_status',
        'payment_method',
        'payment_status',
        'quantity',
        'subtotal_amount',
        'grand_amount',
        'chapa_tx_ref',
        'created_at',
        'updated_at',
    ];

    /**
     * User who placed the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Hotel for the order.
     */
    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id', 'hotel_id');
    }

    /**
     * The menu item that belongs to this order.
     */
    public function item()
    {
        return $this->belongsTo(MenuItem::class, 'item_id', 'item_id');
    }

    /**
     * Attachments for the order (payment screenshots).
     */
    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'order_id', 'order_id');
    }

    /**
     * Payment logs for the order (audit trail).
     */
    public function paymentLogs()
    {
        return $this->hasMany(PaymentLog::class, 'order_id', 'order_id');
    }
}
