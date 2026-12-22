<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildAttendance extends Model
{
    protected $guarded = [];

    public function worker()
    {
        return $this->belongsTo(Worker::class);
    }
}