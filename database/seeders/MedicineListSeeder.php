<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MedicineList;
use App\Models\MedicineCategory;

class MedicineListSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $medicines = [
            // High Blood Pressure (Hypertension)
            [
                'name' => 'Amlodipine (Norvasc)',
                'description' => 'Lowers blood pressure; prevents stroke and heart attack',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Losartan (Cozaar)',
                'description' => 'Controls blood pressure; protects kidneys and heart',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Valsartan (Diovan)',
                'description' => 'Manages hypertension and heart failure',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Metoprolol (Betaloc)',
                'description' => 'Reduces heart rate and blood pressure',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Captopril (Capoten)',
                'description' => 'Treats high blood pressure and heart failure',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],

            // High Cholesterol (Hyperlipidemia)
            [
                'name' => 'Simvastatin (Zocor)',
                'description' => 'Lowers bad cholesterol (LDL)',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Atorvastatin (Lipitor)',
                'description' => 'Reduces cholesterol and triglycerides',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Rosuvastatin (Crestor)',
                'description' => 'Improves cholesterol levels and prevents heart disease',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],

            // Diabetes (Type 2)
            [
                'name' => 'Metformin (Glucophage)',
                'description' => 'Lowers blood sugar; improves insulin use',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Glimepiride (Amaryl)',
                'description' => 'Stimulates insulin production',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Insulin (Humulin/Lantus)',
                'description' => 'Controls blood sugar',
                'category_id' => MedicineCategory::where('category_name', 'injection')->first()?->id,
            ],

            // Heart Conditions
            [
                'name' => 'Isosorbide Dinitrate (Isordil)',
                'description' => 'Relieves chest pain (angina)',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Aspirin Low Dose (Bayer)',
                'description' => 'Prevents blood clots and heart attack',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Furosemide (Lasix)',
                'description' => 'Reduces excess fluid and swelling',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],

            // Memory and Dementia
            [
                'name' => 'Donepezil (Aricept)',
                'description' => 'Slows memory loss (Alzheimer\'s disease)',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Memantine (Ebixa)',
                'description' => 'Improves brain function and memory',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],

            // Bone Health (Osteoporosis)
            [
                'name' => 'Calcium + Vitamin D (Caltrate)',
                'description' => 'Strengthens bones and prevents fractures',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Alendronate (Fosamax)',
                'description' => 'Prevents bone thinning',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],

            // Sleep and Anxiety (Doctor-supervised)
            [
                'name' => 'Diazepam (Valium)',
                'description' => 'Reduces anxiety and helps sleep',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
            [
                'name' => 'Clonazepam (Rivotril)',
                'description' => 'Controls anxiety, seizures, and sleep issues',
                'category_id' => MedicineCategory::where('category_name', 'tablet')->first()?->id,
            ],
        ];

        foreach ($medicines as $medicine) {
            MedicineList::create($medicine);
        }
    }
}
