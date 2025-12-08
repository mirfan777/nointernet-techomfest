<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class address extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'addresses';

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
        'location' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
