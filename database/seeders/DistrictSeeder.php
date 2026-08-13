<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Province;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $baghdad = Province::where('name_en', 'Baghdad')->first();

        if ($baghdad) {
            $districts = [
                ['name_ar' => 'الكرادة', 'name_en' => 'Karrada'],
                ['name_ar' => 'المنصور', 'name_en' => 'Mansour'],
                ['name_ar' => 'الأعظمية', 'name_en' => 'Adhamiyah'],
            ];

            foreach ($districts as $district) {
                District::updateOrCreate(
                    ['name_en' => $district['name_en']],
                    array_merge($district, ['province_id' => $baghdad->id])
                );
            }
        }
    }
}
