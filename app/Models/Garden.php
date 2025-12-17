<?php

/*
    * Garden model
    *
    * An analogue for User for gardenREDS, one which doesnt use standard Login functionality and stores the garden-specific map-data
    *
    * Began with a more generic Contributor model until understanding that the garden 'user' is going to remain too different
    * to other users. Maybe it can be refactored to be more general when other use cases emerge
    *
    * 2024-06-07 10:34:51
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Garden extends Model
{
    protected $fillable = ['name', 'guid', 'email', 'email_status', 'password', 'privacy'
        , 'realness', 'skin', 'bottom_menu_buttons_clicked', 'map_data', 'country', 'layer_metadata'
        , 'device_data', 'referrer-querystring', 'prolific_id', 'source', 'map_cellularisation_status'
        , 'edition', 'progress_markers', 'tasks_completed'];

    protected $hidden = ['password', 'remember_token'];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->guid)) {
                throw new \Exception('GUID is required');
            }
        });
    }

    public function logs()
    {
        return $this->hasMany(GardenLog::class, 'garden_guid', 'guid' );
    }

    public function gardenExports()
    {
        return $this->belongsToMany(GardenExport::class, 'garden_export_garden', 'garden_id', 'garden_export_id');
    }

}
