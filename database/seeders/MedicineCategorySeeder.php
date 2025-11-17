<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MedicineCategory;

class MedicineCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Remove the 'others' category if it exists
        MedicineCategory::where('category_name', 'others')->delete();

        $categories = [
            ['category_name' => 'tablet'],
            ['category_name' => 'capsule'],
            ['category_name' => 'syrup'],
            ['category_name' => 'injection'],
            ['category_name' => 'cream'],
            ['category_name' => 'ointment'],
            ['category_name' => 'gel'],
            ['category_name' => 'drops'],
            ['category_name' => 'inhaler'],
            ['category_name' => 'nebulizer'],
            ['category_name' => 'suppository'],
        ];

        foreach ($categories as $category) {
            MedicineCategory::updateOrCreate(
                ['category_name' => $category['category_name']],
                $category
            );
        }
    }
}
