<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class userProfile extends Model
{
    protected $table = 'user_profiles';
    
    protected $keyType = 'string';
    
    public $incrementing = false;
    
    protected $fillable = [
        'id',
        'user_id',
        'avatar',
        'date_of_birth',
    ];
    
    protected $casts = [
        'date_of_birth' => 'date',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
