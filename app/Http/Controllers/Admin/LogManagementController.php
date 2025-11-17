<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MedicineTime;

class LogManagementController extends Controller
{
    /**
     * Display all medicine logs/reminders
     */
    public function index()
    {
        $logs = MedicineTime::with(['medicine.user', 'medicine.medicineList.category'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pages.admin.logs', compact('logs'));
    }
}

