<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UnitOfMeasurement extends Model
{
    /** @use HasFactory<\Database\Factories\UnitOfMeasurementFactory> */
    use HasFactory;
    protected $table = 'unit_of_measurements';
    protected $primaryKey = 'unit_id';
    protected $casts = [
        'unit_name' => 'array',
        'abbreviation' => 'array',
        'description' => 'array', 
    ];
    protected $fillable = [ 
        'unit_name',
        'abbreviation',
        'description',
        'status', 
    ];
    public function menuitem(){
        return $this->hasMany(MenuItem::class,'unit_id','unit_id');
    }
}
