<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['anyam_id', 'name', 'bio', 'avatar_path'])]
class SocialProfile extends Model
{
    use HasFactory;

    public function posts()
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    public function following()
    {
        return $this->belongsToMany(self::class, 'follows', 'follower_id', 'followed_id');
    }

    public function followers()
    {
        return $this->belongsToMany(self::class, 'follows', 'followed_id', 'follower_id');
    }
}
