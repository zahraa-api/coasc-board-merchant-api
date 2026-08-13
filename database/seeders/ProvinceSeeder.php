<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $provinces = [
            ['name_ar' => 'بغداد', 'name_en' => 'Baghdad'],
            ['name_ar' => 'البصرة', 'name_en' => 'Basra'],
            ['name_ar' => 'أربيل', 'name_en' => 'Erbil'],
        ];

        foreach ($provinces as $province) {
            Province::updateOrCreate(['name_en' => $province['name_en']], $province);
        }
    }
}
