<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\HotelScoped;
use App\Models\Hotel;
use App\Models\MenuItem;

class MenuCategory extends Model
{
    use HasFactory, HotelScoped;

    protected $table = 'menu_categories';
    protected $primaryKey = 'category_id';

    protected $casts = [
        'category_name' => 'array',
        'category_description' => 'array',
        'is_category_active' => 'boolean',
    ];

    protected $fillable = [
        'hotel_id',
        'category_name',
        'category_description',
        'is_category_active',
    ];

    public function menuitems()
    {
        return $this->hasMany(MenuItem::class, 'category_id', 'category_id');
    }

    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id', 'hotel_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_category_active', true);
    }

    public static function getGuestMenu($hotelId = null)
    {
        $query = self::active()->with(['menuitems' => function ($q) {
            $q->where('item_status', true);
        }]);

        if ($hotelId) {
            $query->where('hotel_id', $hotelId);
        }

        return $query->get();
    }
}
