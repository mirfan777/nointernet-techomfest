<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class PointInterested extends Model
{
    use HasUlids;

    protected $table = 'point_interesteds';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'point_type',
        'point_id',
        'user_id',
    ];

    protected $casts = [
        'id' => 'string',
        'point_id' => 'string',
        'user_id' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function point(): MorphTo
    {
        // uses point_type and point_id by convention
        return $this->morphTo();
    }
}
