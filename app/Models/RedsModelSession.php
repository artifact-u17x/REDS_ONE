<?php
namespace App\Models;



use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


/* 2024-08-25
 * Noting that this model is not generalised in that it joins specifically with the garden table
 * If we are to collect farms also, there are a number of choices:
 * 1. Create a new model for each table that we want to join with, and use Polymorphic relationships
 * 2. Rename Garden to MappedEntity or Plot and continue using the foreign key
 */

class RedsModelSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'guid',
        'garden_id',
        'map_data',
        'input_parameters',
        'reds_model_id',
        'result_value',
        'result_map',
        'status',
        'last_heartbeat_at',
        'progress_step',
        'progress_total',
        'notes',
    ];

    public function redsModel()
    {
        return $this->belongsTo(RedsModel::class, 'reds_model_id', 'id');
    }

    public function garden()
    {
        return $this->belongsTo(Garden::class, 'garden_id', 'id');
    }
}