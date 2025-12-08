<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

class DonationPoint extends Model
{
    use HasUlids, SoftDeletes, HasFactory, Notifiable;

    protected $table = 'donation_points';

    public $incrementing = false;
    protected $keyType = 'string';
    protected $primaryKey = 'id';

    protected $fillable = [
        'Title',
        'Description',
        'longitude',
        'latitude',
        'image',
        'is_completed',
        'is_hidden',
    ];

    protected $casts = [
        'id' => 'string',
        'longitude' => 'float',
        'latitude' => 'float',
        'is_completed' => 'boolean',
        'is_hidden' => 'boolean',
    ];
}
