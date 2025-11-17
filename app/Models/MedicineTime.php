<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineTime extends Model
{
    protected $fillable = [
        'medicine_id',
        'intake_time',
        'status',
        'time_taken',
    ];

    protected $casts = [
        'intake_time' => 'datetime',
        'time_taken' => 'datetime',
    ];

    /**
     * Get the medicine that owns the medicine time.
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
}
