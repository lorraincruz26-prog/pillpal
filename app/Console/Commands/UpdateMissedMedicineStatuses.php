<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\MedicineTime;
use App\Models\AuditLog;
use Carbon\Carbon;

class UpdateMissedMedicineStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'medicines:update-missed-statuses {--hours=0.5 : Hours past the intake time to consider as missed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically update medicine intake statuses to missed for past due schedules (default: 30 minutes)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $hoursThreshold = $this->option('hours');

        $this->info("Checking for missed medicine intakes (threshold: " . ($hoursThreshold * 60) . " minutes past due)...");

        // Find medicine times that are pending and past their intake time
        $thresholdTime = $hoursThreshold > 0 ? Carbon::now()->subHours($hoursThreshold) : Carbon::now();
        $missedMedicines = MedicineTime::where('status', 'pending')
            ->where('intake_time', '<', $thresholdTime)
            ->with('medicine.medicineList')
            ->get();

        $updatedCount = 0;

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
                'description' => "Automatically marked as missed: {$medicineTime->medicine->medicineList->name} scheduled for {$medicineTime->intake_time->format('M d, Y h:i A')} (past due by more than " . ($hoursThreshold * 60) . " minute" . (($hoursThreshold * 60) !== 1 ? 's' : '') . ")",
                'old_values' => ['status' => $oldStatus, 'time_taken' => $medicineTime->getOriginal('time_taken')],
                'new_values' => ['status' => 'Missed', 'time_taken' => null],
            ]);

            $updatedCount++;
        }

        $this->info("Updated {$updatedCount} medicine intake(s) to missed status.");
        $this->info('Command completed successfully.');

        return Command::SUCCESS;
    }
}
