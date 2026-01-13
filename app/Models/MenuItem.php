<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HotelScoped;
use App\Models\MenuCategory;
use App\Models\UnitOfMeasurement;
use App\Models\Attachment;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\Promotion;

class MenuItem extends Model
{
    use HasFactory, HotelScoped;

     protected $table = 'menu_items';
     protected $primaryKey = 'item_id';
     protected $casts = [
        'item_name' => 'array',
        'item_description' => 'array',
        'unit_price' => 'decimal:2'
     ];
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'unit_id',
        'item_name',
        'unit_price',
        'item_description',
        'display_order',
        'item_status',
        'category_id',
        'photo_url',
    ];

    /**
     * Append accessors to JSON output
     */
    protected $appends = ['name', 'price', 'image'];

    /**
     * Get the category that this menu item belongs to.
     */
    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'category_id', 'category_id');
    }
    
    /**
     * Legacy accessor for backwards compatibility
     */
    public function catagory()
    {
        return $this->category();
    }

    public function attachment(){
        return $this->hasMany(Attachment::class,'item_id','item_id');
    }

    public function feedback(){
        return $this->hasMany(Feedback::class,'item_id','item_id');
    }
    public function unitofmeasurement(){
        return $this->belongsTo(UnitOfMeasurement::class,'unit_id','unit_id');
    }

    public function orders(){
        return $this->hasMany(Order::class, 'item_id', 'item_id');
    }

    public function promotions()
    {
        return $this->hasMany(Promotion::class, 'item_id', 'item_id');
    }

    /**
     * Get hotel_id through category relationship
     */
    public function getHotelIdAttribute()
    {
        return $this->category ? $this->category->hotel_id : null;
    }

    /**
     * Get name accessor for frontend compatibility
     */
    public function getNameAttribute()
    {
        $itemName = $this->item_name;
        
        if (is_array($itemName)) {
            // Return English name if available, otherwise first available name
            return $itemName['en'] ?? array_values($itemName)[0] ?? 'Unknown Item';
        }
        
        return $itemName ?? 'Unknown Item';
    }

    /**
     * Get price accessor for frontend compatibility
     */
    public function getPriceAttribute()
    {
        return $this->unit_price;
    }

    /**
     * Get image accessor for frontend compatibility
     */
    public function getImageAttribute()
    {
        return $this->photo_url;
    }

    /**
     * Scope menu items for user's hotel through category
     */
    public function scopeForUserHotel($query, $user = null)
    {
        return $query->whereHas('category', function ($q) use ($user) {
            $q->forUserHotel($user);
        });
    }
}
