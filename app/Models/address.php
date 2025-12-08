<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

class address extends Model
{
    use HasUuids, SoftDeletes, HasFactory, Notifiable;

    protected $table = 'addresses';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'label',
        'longitude',
        'latitude',
        'city',
        'province',
        'postal_code',
        'location',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'longitude' => 'float',
        'latitude' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
