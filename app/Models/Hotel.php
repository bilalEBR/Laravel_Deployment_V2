<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HotelScoped;

class Hotel extends Model
{
    use HasFactory, HotelScoped;

    protected $table = 'hotels';
    protected $primaryKey = 'hotel_id';

    /**
     * Keep array casting because database has JSON constraints
     */
    protected $casts = [
        'hotel_name' => 'array',
        'hotel_description' => 'array',
        'hotel_status' => 'boolean',
        'star_level' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected $fillable = [
        'hotel_name',
        'star_level',
        'contact_number',
        'email',
        'website_url',
        'latitude',
        'longitude',
        'hotel_addressline1',
        'city_id',
        'hotel_description',
        'hotel_status',
        'logo_url'
    ];

    /**
     * Append accessors to JSON output
     */
    protected $appends = ['name'];

    public function cities()
    {
        return $this->belongsTo(Cities::class, 'city_id', 'city_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'hotel_id', 'hotel_id');
    }

    public function category()
    {
        return $this->hasMany(MenuCategory::class, 'hotel_id', 'hotel_id');
    }
    
    // Legacy method for backward compatibility
    public function catagory()
    {
        return $this->category();
    }

    public function feedback()
    {
        return $this->hasMany(Feedback::class, 'hotel_id', 'hotel_id');
    }

    public function attachment()
    {
        return $this->hasOne(Attachment::class, 'hotel_id', 'hotel_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'hotel_id', 'hotel_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class, 'hotel_id', 'hotel_id');
    }

    /**
     * Get name accessor for frontend compatibility
     */
    public function getNameAttribute()
    {
        $hotelName = $this->hotel_name;
        
        if (is_array($hotelName)) {
            // Return English name if available, otherwise first available name
            return $hotelName['en'] ?? array_values($hotelName)[0] ?? 'Unknown Hotel';
        }
        
        return $hotelName ?? 'Unknown Hotel';
    }

}
