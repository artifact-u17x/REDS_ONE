<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GardenCelling extends Model
{
    use HasFactory;

    protected $fillable = [
        'guid',
        'user_id',
        'status',
        'daily_build'
    ];

    public function gardens()
    {
        return $this->belongsToMany(Garden::class, 'garden_celling_garden', 'garden_celling_id', 'garden_id');
    }
}