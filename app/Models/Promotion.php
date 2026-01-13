<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Promotion extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'promotions';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'promotion_id';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'promotion_name',
        'item_name',
        'hotel_id',
        'item_id',
        'previous_price',
        'discount_value',
        'discount_type',
        'description',
        'usage_limit_total',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'promotion_name'     => 'array',
        'item_name'          => 'array',
        'description'        => 'array',
        'discount_type'      => 'array',  
        'previous_price'     => 'decimal:2',
        'discount_value'     => 'decimal:2',
        'usage_limit_total'  => 'integer',
        'start_date'         => 'date',
        'end_date'           => 'date',
        'start_time'         => 'datetime:H:i',
        'end_time'           => 'datetime:H:i',
        'is_active'          => 'boolean',
    ];

    /**
     * Append accessor for translated name/description in current locale.
     */
   

    // ------------------------------------------------------------------
    // Relationships
    // ------------------------------------------------------------------

    public function hotels(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id', 'hotel_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'item_id', 'item_id');
    }

public function attachments()
{
    return $this->hasMany(Attachment::class, 'promotion_id', 'promotion_id');
}

}