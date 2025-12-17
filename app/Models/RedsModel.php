<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedsModel extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'engine', 'main_script'];

}
