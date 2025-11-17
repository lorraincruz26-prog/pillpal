<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Medicine;
use App\Models\MedicineTime;

class ReportController extends Controller
{
    /**
     * Display medicine reports
     */
    public function index()
    {
        // Get all medicines with their relationships
        $reports = Medicine::with([
            'user:id,name,email',
            'medicineList:id,name,category_id',
            'medicineList.category:id,category_name',
            'reminderType:id,type_name',
            'medicineTimes:id,medicine_id,intake_time,status,time_taken'
        ])
        ->select([
            'id',
            'user_id',
            'medicine_id',
            'dosage',
            'frequency',
            'time_of_intake',
            'start_date',
            'end_date',
            'notes',
            'reminder_type_id',
            'created_at'
        ])
        ->whereHas('user') // Ensure user exists
        ->whereHas('medicineList') // Ensure medicine exists
        ->orderBy('created_at', 'desc')
        ->get();

        // Debug: Log the data structure
        if (config('app.debug')) {
            \Log::info('Reports data count: ' . $reports->count());
            if ($reports->count() > 0) {
                \Log::info('First report relationships:', [
                    'user' => $reports->first()->user ? 'loaded' : 'null',
                    'medicineList' => $reports->first()->medicineList ? 'loaded' : 'null',
                    'medicineTimes_count' => $reports->first()->medicineTimes ? $reports->first()->medicineTimes->count() : 0,
                ]);
            }
        }

        return view('pages.admin.reports', compact('reports'));
    }
}

