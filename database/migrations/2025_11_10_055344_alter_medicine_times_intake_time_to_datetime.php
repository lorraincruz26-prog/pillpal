<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Change intake_time from TIME to DATETIME
        DB::statement('ALTER TABLE medicine_times MODIFY intake_time DATETIME');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Change intake_time back from DATETIME to TIME
        DB::statement('ALTER TABLE medicine_times MODIFY intake_time TIME');
    }
};
