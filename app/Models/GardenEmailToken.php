<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;


class GardenEmailToken extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = ['garden_id', 'email', 'email_confirmation_token', ];

}
