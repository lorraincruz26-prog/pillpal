<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderType extends Model
{
    protected $fillable = [
        'type_name',
    ];

    /**
     * Get the medicines for the reminder type.
     */
    public function medicines()
    {
        return $this->hasMany(Medicine::class);
    }
}
