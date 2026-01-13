<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HotelScoped;


class Feedback extends Model
{
    use HasFactory;
    protected $table = 'feedback';
    protected $primaryKey = 'feedback_id';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'hotel_id',
        'item_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'comment',
        'rating',
        'is_annmonous',
        'is_verified',
    ];

    public function hotel(){
        return $this->belongsTo(Hotel::class,'hotel_id','hotel_id');
    }

    public function menuitem(){
        return $this->belongsTo(MenuItem::class,'item_id','item_id');
    }
}
