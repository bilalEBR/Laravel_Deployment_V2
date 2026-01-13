<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Cities extends Model
{
    use HasFactory;

    protected $table = 'cities';
    protected $primaryKey = 'city_id';
    protected $fillable = [
        'city_name',
        'region',
        'country',
        'longitude',
        'latitude', 
    ];

    protected $casts = [
    'city_name' => 'array', // Correct: JSONB
    'region' => 'array',    // Correct: JSONB
    'country' => 'array',   // Correct: JSONB
    
    // 🛑 IMPORTANT: longitude and latitude MUST NOT be cast as 'array' or 'json'
    // They should be 'float' or 'decimal' if you want explicit casting, 
    // but often they are left to the database driver's default type.
];
    public function hotels(){
        return $this->hasMany(Hotels::class,'city_id','city_id');
    }
}
