<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use App\Models\User;

class SwapItemPoints extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'swap_item_points';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'Title',
        'Description',
        'Condition',
        'category',
        'longitude',
        'latitude',
        'hidden',
    ];

    protected $casts = [
        'longitude' => 'float',
        'latitude' => 'float',
        'hidden' => 'boolean',
        'Condition' => 'integer',
        'user_id' => 'string',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::ulid();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
