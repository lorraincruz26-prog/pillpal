<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = [
        'user_id',
        'medicine_id',
        'dosage',
        'frequency',
        'time_of_intake',
        'start_date',
        'end_date',
        'notes',
        'reminder_type_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'time_of_intake' => 'datetime:H:i',
    ];

    /**
     * Get the user that owns the medicine.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the reminder type for the medicine.
     */
    public function reminderType()
    {
        return $this->belongsTo(ReminderType::class);
    }

    /**
     * Get the medicine list item for the medicine.
     */
    public function medicineList()
    {
        return $this->belongsTo(MedicineList::class, 'medicine_id');
    }

    /**
     * Get the medicine times for the medicine.
     */
    public function medicineTimes()
    {
        return $this->hasMany(MedicineTime::class);
    }
}
