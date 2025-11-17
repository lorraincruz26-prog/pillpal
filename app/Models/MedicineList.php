<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicineList extends Model
{
    use SoftDeletes;

    protected $table = 'medicine_list';

    protected $fillable = [
        'name',
        'description',
        'category_id',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the category for the medicine list item.
     */
    public function category()
    {
        return $this->belongsTo(MedicineCategory::class);
    }

    /**
     * Get the medicines for the medicine list item.
     */
    public function medicines()
    {
        return $this->hasMany(Medicine::class, 'medicine_id');
    }

    /**
     * Check if the medicine is currently in use by any users.
     */
    public function isInUse()
    {
        return $this->medicines()->count() > 0;
    }

    /**
     * Get the count of users using this medicine.
     */
    public function getUsageCount()
    {
        return $this->medicines()->count();
    }

    /**
     * Get unique users using this medicine.
     */
    public function getUsingUsers()
    {
        return $this->medicines()->with('user')->get()->pluck('user')->unique('id');
    }

    /**
     * Scope for active (non-deleted) medicines.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }
}
