<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reporter_id', 'reportable_type', 'reportable_id', 'reason'])]
class Report extends Model
{
    public function reporter()
    {
        return $this->belongsTo(SocialProfile::class, 'reporter_id');
    }

    public function reportable()
    {
        return $this->morphTo();
    }
}
