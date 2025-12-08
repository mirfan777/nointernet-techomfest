<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;

class EventPoint extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'point_type',
        'Title',
        'Description',
        'category',
        'longitude',
        'latitude',
        'image',
        'start_time',
        'end_time',
        'is_completed',
        'is_hidden',
    ];

    protected $casts = [
        'start_time'   => 'datetime',
        'end_time'     => 'datetime',
        'is_completed' => 'boolean',
        'is_hidden'    => 'boolean',
        'longitude'    => 'float',
        'latitude'     => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
