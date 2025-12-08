<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class AdminProfile extends Model
{
    use HasUlids, SoftDeletes, HasFactory, Notifiable;

    protected $fillable = [
        'user_id',
        'avatar',
        'permission',
    ];

    protected $casts = [
        'permission' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
