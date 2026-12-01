<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RabProcessSpec extends Model
{
    protected $table = 'rab_process_specs';

    protected $fillable = [
        'rab_process_id',
        'order_no',
        'uraian',
        'spesifikasi',
        'image_path',
    ];

    protected $casts = [
        'order_no' => 'integer',
    ];

    public function rab()
    {
        return $this->belongsTo(RabProcess::class, 'rab_process_id');
    }
}