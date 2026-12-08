<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'body'])]
class Post extends Model
{
    public function user()
    {
        return $this->belongsTo(SocialProfile::class, 'user_id');
    }

    public function likes()
    {
        return $this->belongsToMany(SocialProfile::class, 'post_likes', 'post_id', 'user_id')->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->latest();
    }
}
