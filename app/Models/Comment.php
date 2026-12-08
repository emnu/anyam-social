<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'post_id', 'body'])]
class Comment extends Model
{
    public function user()
    {
        return $this->belongsTo(SocialProfile::class, 'user_id');
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
