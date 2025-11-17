<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Medicine;
use App\Models\MedicineList;
use App\Models\MedicineCategory;
use App\Models\ReminderType;
use App\Models\User;
use App\Models\AuditLog;
use App\Models\MedicineTime;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class MedicineController extends Controller
{
    /**
     * Display current user's medicines
     */
    public function index(Request $request)
    {
        $query = Medicine::where('user_id', Auth::id())
            ->with(['medicineList.category', 'reminderType', 'medicineTimes' => function($query) {
                $query->orderBy('intake_time', 'desc');
            }]);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('medicineList', function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            });
        }

        // Get medicines
        $medicines = $query->orderBy('created_at', 'desc')->get();

        // Ensure intake schedules are generated for all medicines
        foreach ($medicines as $medicine) {
            $this->ensureIntakeSchedulesExist($medicine);
            // Update any missed medicine statuses in real-time
            $this->updateRealTimeMissedStatuses($medicine);
        }

        // Apply client-side filtering and sorting
        if ($request->filled('category')) {
            $categoryId = $request->category;
            $medicines = $medicines->filter(function($med) use ($categoryId) {
                return $med->medicineList->category_id == $categoryId;
            });
        }

        if ($request->filled('status')) {
            $statusFilter = strtolower($request->status);
            $medicines = $medicines->filter(function($med) use ($statusFilter) {
                $todayStatus = $med->medicineTimes()->whereDate('intake_time', today())->first();
                if (!$todayStatus) {
                    return $statusFilter === 'pending';
                }
                return strtolower($todayStatus->status) === $statusFilter;
            });
        }

        // Sort
        if ($request->filled('sort')) {
            $sort = $request->sort;
            if ($sort === 'name_asc') {
                $medicines = $medicines->sortBy(function($med) {
                    return $med->medicineList->name;
                });
            } elseif ($sort === 'name_desc') {
                $medicines = $medicines->sortByDesc(function($med) {
                    return $med->medicineList->name;
                });
            } elseif ($sort === 'start_date') {
                $medicines = $medicines->sortBy('start_date');
            } elseif ($sort === 'category') {
                $medicines = $medicines->sortBy(function($med) {
                    return $med->medicineList->category->category_name;
                });
            } else {
                // Default: sort by created date (most recent first)
                $medicines = $medicines->sortByDesc('created_at');
            }
        } else {
            // Default: sort by created date (most recent first)
            $medicines = $medicines->sortByDesc('created_at');
        }

        $medicineList = MedicineList::with('category')->orderBy('name')->get();
        $categories = MedicineCategory::orderBy('category_name')->get();

        // Get missed doses alert
        $missedDoses = $this->getMissedDoses(Auth::user());

        return view('pages.user.medicines.medicines', compact(
            'medicines', 'medicineList', 'categories', 'missedDoses'
        ));
    }


    /**
     * Store a new medicine for the current user
     */
    public function store(Request $request)
    {
        $user = Auth::user();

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

        return redirect()->route('medicines.index')
            ->with('success', 'Medicine added successfully!');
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

        return redirect()->route('medicines.index')
            ->with('success', 'Medicine updated successfully!');
    }

    /**
     * Show detailed medicine schedule for a specific medicine
     */
    public function showMedicineSchedule(Medicine $medicine)
    {
        // Ensure the medicine belongs to the current user
        if ($medicine->user_id !== Auth::id()) {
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

        return view('pages.user.medicines.medicine-schedule', compact('medicine'));
    }

    /**
     * Update status for a specific medicine time entry
     */
    public function updateMedicineTimeStatus(MedicineTime $medicineTime)
    {
        // Ensure the medicine time belongs to the current user
        if ($medicineTime->medicine->user_id !== Auth::id()) {
            abort(403, 'Access denied');
        }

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
        // Ensure the medicine belongs to the current user
        if ($medicine->user_id !== Auth::id()) {
            abort(403, 'Access denied');
        }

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

        return redirect()->route('medicines.index')
            ->with('success', 'Medicine deleted successfully!');
    }

    /**
     * Get intake history for a medicine
     */
    public function getIntakeHistory(Medicine $medicine)
    {
        // Ensure the medicine belongs to the current user
        if ($medicine->user_id !== Auth::id()) {
            abort(403, 'Access denied');
        }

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
        // Ensure the medicine belongs to the current user
        if ($medicine->user_id !== Auth::id()) {
            abort(403, 'Access denied');
        }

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
     * Get upcoming and overdue medicine reminders for the current user
     */
    public function getReminders(Request $request)
    {
        $userId = Auth::id();
        $now = Carbon::now();

        // Get immediate reminders (exactly at scheduled time or within 2 minutes past)
        $upcomingReminders = MedicineTime::whereHas('medicine', function($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->with(['medicine.medicineList.category', 'medicine.reminderType'])
            ->where('status', 'pending')
            ->where('intake_time', '<=', $now) // At or past scheduled time
            ->where('intake_time', '>', $now->copy()->subMinutes(2)) // But not more than 2 minutes past
            ->orderBy('intake_time', 'asc')
            ->get()
            ->map(function ($medicineTime) use ($now) {
                $minutesUntil = $now->diffInMinutes($medicineTime->intake_time, false);
                
                // If minutesUntil is negative, it's slightly past (within 2 minutes)
                $isPastScheduled = $minutesUntil < 0;
                
                return [
                    'id' => $medicineTime->id,
                    'medicine_id' => $medicineTime->medicine_id,
                    'medicine_name' => $medicineTime->medicine->medicineList->name,
                    'dosage' => $medicineTime->medicine->dosage,
                    'frequency' => $medicineTime->medicine->frequency,
                    'scheduled_time' => $medicineTime->intake_time->format('Y-m-d H:i:s'),
                    'formatted_time' => $medicineTime->intake_time->format('h:i A'),
                    'notes' => $medicineTime->medicine->notes,
                    'category' => $medicineTime->medicine->medicineList->category->category_name,
                    'minutes_until' => $isPastScheduled ? 0 : $minutesUntil,
                    'stage' => 'immediate',
                    'type' => 'upcoming',
                    'minutes_overdue' => $isPastScheduled ? abs($minutesUntil) : null
                ];
            });

        // Get overdue medicine times (past 2 minutes to 24 hours, still pending)
        $overdueReminders = MedicineTime::whereHas('medicine', function($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->with(['medicine.medicineList.category', 'medicine.reminderType'])
            ->where('status', 'pending')
            ->where('intake_time', '<=', $now->copy()->subMinutes(2))
            ->where('intake_time', '>', $now->copy()->subDays(1)) // Don't show very old overdue reminders
            ->orderBy('intake_time', 'asc')
            ->get()
            ->map(function ($medicineTime) use ($now) {
                $minutesOverdue = $now->diffInMinutes($medicineTime->intake_time, false); // Positive value
                return [
                    'id' => $medicineTime->id,
                    'medicine_id' => $medicineTime->medicine_id,
                    'medicine_name' => $medicineTime->medicine->medicineList->name,
                    'dosage' => $medicineTime->medicine->dosage,
                    'frequency' => $medicineTime->medicine->frequency,
                    'scheduled_time' => $medicineTime->intake_time->format('Y-m-d H:i:s'),
                    'formatted_time' => $medicineTime->intake_time->format('h:i A'),
                    'notes' => $medicineTime->medicine->notes,
                    'category' => $medicineTime->medicine->medicineList->category->category_name,
                    'minutes_overdue' => $minutesOverdue,
                    'stage' => 'overdue',
                    'type' => 'overdue'
                ];
            });

        return response()->json([
            'upcoming' => $upcomingReminders,
            'overdue' => $overdueReminders,
            'timestamp' => $now->toISOString()
        ]);
    }

    /**
     * Determine notification stage based on time until reminder
     */
    private function determineNotificationStage(int $minutesUntil)
    {
        if ($minutesUntil <= 5) {
            return 'immediate';
        } elseif ($minutesUntil <= 10) {
            return 'soon';
        } else {
            return 'upcoming';
        }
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

