<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model  // Changed from Attachement
{
    use HasFactory;
    
    protected $table = 'attachments';  // Changed from attachements
    protected $primaryKey = 'attachment_id';  // Changed from attachement_id

    protected $fillable = [
        'hotel_id',
        'item_id',
        'user_id',
        'order_id',
        'promotion_id',
        'file_name',
        'file_type',
        'file_size',
        'file_path',
        'attachment_type'  // Changed from attachement_type
    ];

    // the hotel have only one logo is uploaded
    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id', 'hotel_id');
    }

    // the menu item have multiple photo
    public function item()
    {
        return $this->belongsTo(MenuItem::class, 'item_id', 'item_id');
    }

    // user have one profile
    public function user()  // Changed from users
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');  // Changed from Users
    }

    // order can have payment screenshot
    public function order()
    {
        return $this->belongsTo(\App\Models\Order::class, 'order_id', 'order_id');
    }

    // promotion can have attachments
    public function promotion()
    {
        return $this->belongsTo(Promotion::class, 'promotion_id', 'promotion_id');
    }
}
