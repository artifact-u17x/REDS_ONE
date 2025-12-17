<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GardenLog extends Model
{
    protected $fillable = ['garden_guid', 'event', 'details', 'logged_at'];

    public function garden()
    {
        return $this->belongsTo(Garden::class, 'garden_guid', 'guid');
    }
}
