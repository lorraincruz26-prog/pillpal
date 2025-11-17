<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Medicine;
use App\Models\MedicineList;
use App\Models\MedicineCategory;
use App\Models\ReminderType;
use App\Models\User;
use App\Models\MedicineTime;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PatientMedicineController extends Controller
{
    /**
     * Display list of all patients (users)
     */
    public function index(Request $request)
    {
        $query = User::where('role', 'user')
            ->with(['medicines' => function($query) {
                $query->with('medicineList.category');
            }])
            ->withCount('medicines');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        // Get patients
        $patients = $query->orderBy('name')->get();

        // Update missed statuses in real-time and get missed doses count for each patient
        $patients->each(function($patient) {
            // Update missed statuses for all patient's medicines
            foreach ($patient->medicines as $medicine) {
                $this->updateRealTimeMissedStatuses($medicine);
            }
            $patient->missed_doses_count = $this->getMissedDosesCount($patient);
        });

        // Filter by missed doses
        if ($request->filled('filter')) {
            $filter = $request->filter;
            if ($filter === 'with_missed') {
                $patients = $patients->filter(function($patient) {
                    return $patient->missed_doses_count > 0;
                });
            } elseif ($filter === 'no_missed') {
                $patients = $patients->filter(function($patient) {
                    return $patient->missed_doses_count === 0;
                });
            }
        }

        // Sort by medicines count or missed doses
        if ($request->filled('sort')) {
            $sort = $request->sort;
            if ($sort === 'medicines_desc') {
                $patients = $patients->sortByDesc('medicines_count');
            } elseif ($sort === 'medicines_asc') {
                $patients = $patients->sortBy('medicines_count');
            } elseif ($sort === 'missed_desc') {
                $patients = $patients->sortByDesc('missed_doses_count');
            } elseif ($sort === 'missed_asc') {
                $patients = $patients->sortBy('missed_doses_count');
            }
        }

        return view('pages.admin.patients.index', compact('patients'));
    }

    /**
     * Display medicines for a specific patient
     */
    public function showPatientMedicines(User $user)
    {
        // Ensure user is a patient (not admin)
        if ($user->role !== 'user') {
            abort(403, 'Access denied');
        }

        $medicines = Medicine::where('user_id', $user->id)
            ->with(['medicineList.category', 'reminderType', 'medicineTimes' => function($query) {
                $query->orderBy('intake_time', 'desc');
            }])
            ->orderBy('created_at', 'desc')
            ->get();

        // Ensure intake schedules are generated for all medicines
        foreach ($medicines as $medicine) {
            $this->ensureIntakeSchedulesExist($medicine);
            // Update any missed medicine statuses in real-time
            $this->updateRealTimeMissedStatuses($medicine);
        }

        // Reload medicines with updated intake schedules
        $medicines = Medicine::where('user_id', $user->id)
            ->with(['medicineList.category', 'reminderType', 'medicineTimes' => function($query) {
                $query->orderBy('intake_time', 'asc'); // Show in chronological order
            }])
            ->orderBy('created_at', 'desc')
            ->get();

        $medicineList = MedicineList::with('category')->orderBy('name')->get();
        $categories = MedicineCategory::orderBy('category_name')->get();

        // Get missed doses alert
        $missedDoses = $this->getMissedDoses($user);

        return view('pages.admin.patients.medicines', compact(
            'user', 'medicines', 'medicineList', 'categories', 'missedDoses'
        ));
    }

    /**
     * Store a new medicine for a patient
     */
    public function store(Request $request, User $user)
    {
        // Ensure user is a patient
        if ($user->role !== 'user') {
            abort(403, 'Access denied');
        }

        $request->validate([
            'medicine_id' => 'required|exists:medicine_list,id',
            'dosage' => 'required|string|max:50',
            'frequency' => 'required|string|max:50',
            'intake_times' => 'required|array|min:1',
            'intake_times.*' => 'required|date_format:H:i',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string',
        ]);

        // Validate that intake times are not in the past relative to current date and time
        $startDate = Carbon::parse($request->start_date);
        $now = Carbon::now();

        foreach ($request->intake_times as $time) {
            $intakeDateTime = Carbon::createFromFormat('Y-m-d H:i', $startDate->format('Y-m-d') . ' ' . $time);

            if ($intakeDateTime->isPast()) {
                return back()->withErrors(['intake_times' => 'Cannot schedule medicine intake times in the past. All scheduled times must be in the future relative to the current date and time.'])->withInput();
            }
        }

        $medicine = Medicine::create([
            'user_id' => $user->id,
            'medicine_id' => $request->medicine_id,
            'dosage' => $request->dosage,
            'frequency' => $request->frequency,
            'time_of_intake' => $request->intake_times[0], // Keep first time for backward compatibility
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'notes' => $request->notes,
            'reminder_type_id' => 1, // Automatically set to Alarm
        ]);

        // Generate intake schedules for each day from start to end date
        $this->generateIntakeSchedules($medicine, $request->intake_times, $request->start_date, $request->end_date);

        // Log audit action
        AuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'create',
            'model_type' => 'Medicine',
            'model_id' => $medicine->id,
            'description' => "Added medicine '{$medicine->medicineList->name}' for patient '{$user->name}' with {$this->calculateTotalIntakes($request->intake_times, $request->start_date, $request->end_date)} intake schedules",
            'old_values' => null,
            'new_values' => $medicine->toArray(),
        ]);

        return redirect()->route('admin.patients.medicines', $user)
            ->with('success', 'Medicine added successfully for patient!');
    }

    /**
     * Update an existing medicine
     */
    public function update(Request $request, Medicine $medicine)
    {
        $request->validate([
            'medicine_id' => 'required|exists:medicine_list,id',
            'dosage' => 'required|string|max:50',
            'frequency' => 'required|string|max:50',
            'intake_times' => 'required|array|min:1',
            'intake_times.*' => 'required|date_format:H:i',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string',
        ]);

        // Validate that intake times are not in the past relative to current date and time
        $startDate = Carbon::parse($request->start_date);
        $now = Carbon::now();

        foreach ($request->intake_times as $time) {
            $intakeDateTime = Carbon::createFromFormat('Y-m-d H:i', $startDate->format('Y-m-d') . ' ' . $time);

            if ($intakeDateTime->isPast()) {
                return back()->withErrors(['intake_times' => 'Cannot schedule medicine intake times in the past. All scheduled times must be in the future relative to the current date and time.'])->withInput();
            }
        }

        $oldValues = $medicine->toArray();

        $medicine->update([
            'medicine_id' => $request->medicine_id,
            'dosage' => $request->dosage,
            'frequency' => $request->frequency,
            'time_of_intake' => $request->intake_times[0], // Keep first time for backward compatibility
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'notes' => $request->notes,
            'reminder_type_id' => 1, // Automatically set to Alarm
        ]);

        // Delete existing intake schedules and regenerate them
        MedicineTime::where('medicine_id', $medicine->id)->delete();
        $this->generateIntakeSchedules($medicine, $request->intake_times, $request->start_date, $request->end_date);

        // Log audit action
        AuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'update',
            'model_type' => 'Medicine',
            'model_id' => $medicine->id,
            'description' => "Updated medicine '{$medicine->medicineList->name}' for patient '{$medicine->user->name}' with {$this->calculateTotalIntakes($request->intake_times, $request->start_date, $request->end_date)} intake schedules",
            'old_values' => $oldValues,
            'new_values' => $medicine->toArray(),
        ]);

        return redirect()->route('admin.patients.medicines', $medicine->user)
            ->with('success', 'Medicine updated successfully!');
    }

    /**
     * Show detailed medicine schedule for a specific medicine
     */
    public function showMedicineSchedule(Medicine $medicine)
    {
        // Ensure user is a patient (not admin)
        if ($medicine->user->role !== 'user') {
            abort(403, 'Access denied');
        }

        // Ensure intake schedules exist
        $this->ensureIntakeSchedulesExist($medicine);

        // Update any missed medicine statuses in real-time
        $this->updateRealTimeMissedStatuses($medicine);

        // Get medicine with full schedule
        $medicine->load(['medicineList.category', 'reminderType', 'medicineTimes' => function($query) {
            $query->orderBy('intake_time', 'asc');
        }, 'user']);

        // Get audit logs for this medicine
        $medicineTimeIds = MedicineTime::where('medicine_id', $medicine->id)->pluck('id');

        $auditLogs = AuditLog::where(function($query) use ($medicine, $medicineTimeIds) {
                $query->where('model_type', 'Medicine')
                      ->where('model_id', $medicine->id);
            })
            ->orWhere(function($query) use ($medicineTimeIds) {
                $query->where('model_type', 'MedicineTime')
                      ->whereIn('model_id', $medicineTimeIds);
            })
            ->with('admin')
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();

        return view('pages.admin.patients.medicine-schedule', compact('medicine', 'auditLogs'));
    }

    /**
     * Update status for a specific medicine time entry
     */
    public function updateMedicineTimeStatus(MedicineTime $medicineTime)
    {
        $request = request();
        $request->validate([
            'status' => 'required|in:pending,taken,missed,Pending,Taken,Missed',
        ]);

        $oldStatus = $medicineTime->status;
        // Normalize status to capitalized form for database consistency
        $normalizedStatus = ucfirst(strtolower($request->status));
        $updateData = ['status' => $normalizedStatus];

        // Set time_taken when status changes to taken
        if ($normalizedStatus === 'Taken' && $oldStatus !== 'Taken') {
            $updateData['time_taken'] = Carbon::now();
        } elseif ($normalizedStatus !== 'Taken') {
            // Clear time_taken if status is changed from taken to something else
            $updateData['time_taken'] = null;
        }

        $medicineTime->update($updateData);

        // Log audit action
        $description = "Updated intake status for {$medicineTime->medicine->medicineList->name} on {$medicineTime->intake_time->format('M d, Y h:i A')} from '{$oldStatus}' to '{$normalizedStatus}'";
        if ($normalizedStatus === 'Taken') {
            $description .= " (taken at {$medicineTime->fresh()->time_taken->format('M d, Y h:i A')})";
        }

        AuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'status_update',
            'model_type' => 'MedicineTime',
            'model_id' => $medicineTime->id,
            'description' => $description,
            'old_values' => ['status' => $oldStatus, 'time_taken' => $medicineTime->getOriginal('time_taken')],
            'new_values' => ['status' => $request->status, 'time_taken' => $medicineTime->time_taken],
        ]);

        return response()->json(['success' => true, 'message' => 'Status updated successfully']);
    }

    /**
     * Delete a medicine
     */
    public function destroy(Medicine $medicine)
    {
        $user = $medicine->user;
        $medicineName = $medicine->medicineList->name;

        $oldValues = $medicine->toArray();

        $medicine->delete();

        // Log audit action
        AuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'delete',
            'model_type' => 'Medicine',
            'model_id' => $medicine->id,
            'description' => "Deleted medicine '{$medicineName}' for patient '{$user->name}'",
            'old_values' => $oldValues,
            'new_values' => null,
        ]);

        return redirect()->route('admin.patients.medicines', $user)
            ->with('success', 'Medicine deleted successfully!');
    }

    /**
     * Get intake history for a medicine
     */
    public function getIntakeHistory(Medicine $medicine)
    {
        // Ensure intake schedules exist before showing history
        $this->ensureIntakeSchedulesExist($medicine);

        $history = MedicineTime::where('medicine_id', $medicine->id)
            ->orderBy('intake_time', 'asc') // Show in chronological order for schedule view
            ->get()
            ->map(function ($record) {
                return [
                    'id' => $record->id,
                    'medicine_id' => $record->medicine_id,
                    'intake_time' => $record->intake_time->format('Y-m-d H:i:s'),
                    'formatted_date' => $record->intake_time->format('M d, Y'),
                    'formatted_time' => $record->intake_time->format('h:i A'),
                    'status' => $record->status,
                    'created_at' => $record->created_at->format('M d, Y H:i'),
                    'updated_at' => $record->updated_at->format('M d, Y H:i'),
                ];
            });

        return response()->json($history);
    }

    /**
     * Update intake status
     */
    public function updateIntakeStatus(Request $request, Medicine $medicine)
    {
        $request->validate([
            'status' => 'required|in:pending,taken,missed',
        ]);

        $medicineTime = MedicineTime::where('medicine_id', $medicine->id)
            ->whereDate('intake_time', Carbon::today())
            ->first();

        if (!$medicineTime) {
            $medicineTime = MedicineTime::create([
                'medicine_id' => $medicine->id,
                'intake_time' => $medicine->time_of_intake,
                'status' => $request->status,
            ]);
        } else {
            $medicineTime->update(['status' => $request->status]);
        }

        // Log audit action
        AuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'status_update',
            'model_type' => 'MedicineTime',
            'model_id' => $medicineTime->id,
            'description' => "Updated intake status to '{$request->status}' for medicine '{$medicine->medicineList->name}' of patient '{$medicine->user->name}'",
            'old_values' => ['status' => $medicineTime->getOriginal('status')],
            'new_values' => ['status' => $request->status],
        ]);

        return response()->json(['success' => true, 'message' => 'Status updated successfully']);
    }

    /**
     * Get medicine details for AJAX requests
     */
    public function getMedicineDetails(Request $request)
    {
        $medicineId = $request->get('medicine_id');
        $medicine = MedicineList::with('category')->find($medicineId);

        if (!$medicine) {
            return response()->json(['error' => 'Medicine not found'], 404);
        }

        $dosageUnit = $this->getDosageUnitForCategory($medicine->category->category_name);

        return response()->json([
            'description' => $medicine->description ?? 'No description available',
            'category' => $medicine->category->category_name,
            'dosage_unit' => $dosageUnit,
        ]);
    }

    /**
     * Get missed doses count for a patient
     */
    private function getMissedDosesCount(User $user)
    {
        return MedicineTime::whereHas('medicine', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->where('status', 'missed')
        ->whereDate('intake_time', '>=', Carbon::now()->subDays(7))
        ->count();
    }

    /**
     * Get missed doses for a patient
     */
    private function getMissedDoses(User $user)
    {
        return MedicineTime::whereHas('medicine', function($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->with('medicine.medicineList')
        ->where('status', 'missed')
        ->whereDate('intake_time', '>=', Carbon::now()->subDays(7))
        ->orderBy('intake_time', 'desc')
        ->get();
    }

    /**
     * Ensure intake schedules exist for a medicine (for backward compatibility)
     */
    private function ensureIntakeSchedulesExist(Medicine $medicine)
    {
        // Use a cache key to prevent multiple executions for the same medicine in one request
        static $processedMedicines = [];

        if (in_array($medicine->id, $processedMedicines)) {
            return; // Already processed this medicine in this request
        }

        $processedMedicines[] = $medicine->id;

        // Calculate expected number of schedules
        $frequency = $this->parseFrequency($medicine->frequency);
        $suggestedTimes = $this->getSuggestedTimes($frequency);
        $start = Carbon::parse($medicine->start_date);
        $end = $medicine->end_date ? Carbon::parse($medicine->end_date) : $start;
        $expectedDays = $start->diffInDays($end) + 1;
        $expectedSchedules = $expectedDays * count($suggestedTimes);

        // Check if medicine already has complete intake schedules for the date range
        $existingSchedules = MedicineTime::where('medicine_id', $medicine->id)->count();

        // If we have the expected number or more, don't regenerate
        if ($existingSchedules >= $expectedSchedules) {
            return;
        }

        // Check if schedules exist for the most recent date in the range
        $latestExpectedDate = $end->format('Y-m-d');
        $hasRecentSchedules = MedicineTime::where('medicine_id', $medicine->id)
            ->whereDate('intake_time', $latestExpectedDate)
            ->exists();

        if ($hasRecentSchedules && $existingSchedules > 0) {
            // Schedules seem to exist for the full range, don't regenerate
            return;
        }

        // Clean up any existing incomplete schedules and regenerate
        MedicineTime::where('medicine_id', $medicine->id)->delete();

        // Generate schedules
        $this->generateIntakeSchedules($medicine, $suggestedTimes, $medicine->start_date, $medicine->end_date);
    }

    /**
     * Generate intake schedules for each day from start to end date
     */
    private function generateIntakeSchedules(Medicine $medicine, array $intakeTimes, string $startDate, ?string $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = $endDate ? Carbon::parse($endDate) : $start;

        $currentDate = $start->copy();

        while ($currentDate <= $end) {
            foreach ($intakeTimes as $time) {
                MedicineTime::create([
                    'medicine_id' => $medicine->id,
                    'intake_time' => $currentDate->format('Y-m-d') . ' ' . $time . ':00',
                    'status' => 'pending',
                ]);
            }
            $currentDate = $currentDate->copy()->addDay();
        }
    }

    /**
     * Calculate total number of intake schedules that will be created
     */
    private function calculateTotalIntakes(array $intakeTimes, string $startDate, ?string $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = $endDate ? Carbon::parse($endDate) : $start;
        $days = $start->diffInDays($end) + 1;
        return $days * count($intakeTimes);
    }

    /**
     * Update missed medicine statuses in real-time when viewing schedule
     */
    private function updateRealTimeMissedStatuses(Medicine $medicine)
    {
        // Find medicine times that are pending and past their intake time by 30 minutes (grace period)
        $missedMedicines = MedicineTime::where('medicine_id', $medicine->id)
            ->where('status', 'pending')
            ->where('intake_time', '<', Carbon::now()->subMinutes(30))
            ->get();

        foreach ($missedMedicines as $medicineTime) {
            $oldStatus = $medicineTime->status;

            $medicineTime->update([
                'status' => 'missed',
                'time_taken' => null // Ensure time_taken is cleared for missed doses
            ]);

            // Log audit action (system action, no admin_id)
            AuditLog::create([
                'admin_id' => null, // System action
                'action' => 'auto_status_update',
                'model_type' => 'MedicineTime',
                'model_id' => $medicineTime->id,
                'description' => "Automatically marked as missed: {$medicine->medicineList->name} scheduled for {$medicineTime->intake_time->format('M d, Y h:i A')} (past due by more than 30 minutes)",
                'old_values' => ['status' => $oldStatus, 'time_taken' => $medicineTime->getOriginal('time_taken')],
                'new_values' => ['status' => 'missed', 'time_taken' => null],
            ]);
        }
    }

    /**
     * Get dosage unit based on medicine category
     */
    private function getDosageUnitForCategory(string $categoryName)
    {
        $units = [
            'tablet' => 'mg',
            'capsule' => 'mg',
            'syrup' => 'mL',
            'injection' => 'mL',
            'cream' => 'g',
            'ointment' => 'g',
            'gel' => 'g',
            'drops' => 'drops',
            'inhaler' => 'puffs',
            'nebulizer' => 'mL',
            'suppository' => 'unit',
        ];

        return $units[$categoryName] ?? 'unit';
    }

    /**
     * Parse frequency string to get number of doses per day
     */
    private function parseFrequency(string $frequency)
    {
        // Handle common frequency patterns
        $frequency = strtolower($frequency);

        if (preg_match('/(\d+)\s*x\s*(?:a\s*)?day|(\d+)\s*times?\s*(?:a\s*)?day/i', $frequency, $matches)) {
            return (int) ($matches[1] ?? $matches[2]);
        }

        // Default mappings for common terms
        $mappings = [
            'once daily' => 1,
            'twice daily' => 2,
            'three times daily' => 3,
            'four times daily' => 4,
            'five times daily' => 5,
            'as needed' => 1,
            'prn' => 1,
        ];

        foreach ($mappings as $pattern => $count) {
            if (strpos($frequency, $pattern) !== false) {
                return $count;
            }
        }

        // Default to 1 if we can't parse it
        return 1;
    }

    /**
     * Get suggested intake times based on frequency
     */
    private function getSuggestedTimes(int $frequency)
    {
        $times = [
            1 => ['08:00'], // Once daily: 8 AM
            2 => ['08:00', '20:00'], // Twice daily: 8 AM, 8 PM
            3 => ['08:00', '14:00', '20:00'], // Three times: 8 AM, 2 PM, 8 PM
            4 => ['08:00', '12:00', '16:00', '20:00'], // Four times: every 4 hours
            5 => ['08:00', '11:00', '14:00', '17:00', '20:00'], // Five times: every 3 hours
        ];

        return $times[$frequency] ?? ['08:00'];
    }
}
