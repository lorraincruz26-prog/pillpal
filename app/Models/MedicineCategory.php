<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineCategory extends Model
{
    protected $fillable = [
        'category_name',
    ];

    /**
     * Get the medicine list items for the category.
     */
    public function medicineLists()
    {
        return $this->hasMany(MedicineList::class);
    }

    /**
     * Get the active medicine list items for the category.
     */
    public function activeMedicineLists()
    {
        return $this->medicineLists()->active();
    }

    /**
     * Get the medicines for the category.
     */
    public function medicines()
    {
        return $this->hasManyThrough(Medicine::class, MedicineList::class);
    }

    /**
     * Get the count of active medicines in this category.
     */
    public function getActiveMedicinesCount()
    {
        return $this->activeMedicineLists()->count();
    }

    /**
     * Check if category has any medicines in use.
     */
    public function hasMedicinesInUse()
    {
        return $this->medicineLists()->whereHas('medicines')->count() > 0;
    }
}
