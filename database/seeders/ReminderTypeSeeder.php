<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ReminderType;

class ReminderTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reminderTypes = [
            ['type_name' => 'alarm'],
            ['type_name' => 'vibration'],
            ['type_name' => 'popup'],
        ];

        foreach ($reminderTypes as $type) {
            ReminderType::create($type);
        }
    }
}
