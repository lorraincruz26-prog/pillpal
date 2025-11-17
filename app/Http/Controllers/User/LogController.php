<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MedicineTime;
use Illuminate\Support\Facades\Auth;

class LogController extends Controller
{
    /**
     * Display medicine logs
     */
    public function index()
    {
        $logs = MedicineTime::whereHas('medicine', function($query) {
            $query->where('user_id', Auth::id());
        })
        ->with('medicine.medicineList.category')
        ->orderByRaw("
            CASE 
                WHEN status = 'Pending' THEN 1
                WHEN status = 'Taken' THEN 2
                WHEN status = 'Missed' THEN 3
                ELSE 4
            END
        ")
        ->orderBy('intake_time', 'desc')
        ->get();

        return view('pages.user.logs', compact('logs'));
    }

    /**
     * Update medicine status
     */
    public function updateStatus(Request $request)
    {
        $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'intake_time' => 'required',
            'status' => 'required|in:Taken,Missed,Pending',
        ]);

        $medicineTime = MedicineTime::whereHas('medicine', function($query) use ($request) {
            $query->where('user_id', Auth::id())
                  ->where('id', $request->medicine_id);
        })
        ->where('intake_time', $request->intake_time)
        ->firstOrFail();

        $medicineTime->update([
            'status' => $request->status,
        ]);

        return redirect()->route('logs.index')->with('success', 'Status updated successfully!');
    }
}

