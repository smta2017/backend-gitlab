<?php

namespace Database\Seeders;

use App\Service;
use App\ServiceUnit;
use Illuminate\Database\Seeder;

class ServiceUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            [
                'type' => 'trainee',
                'name:en' => 'Trainee',
                'name:ar' => 'متدرب',
            ],
            [
                'type' => 'beneficiary',
                'name:en' => 'Beneficiary',
                'name:ar' => 'مستفيد',
            ],
            [
                'type' => 'attended_meetings',
                'name:en' => 'Attended Meetings',
                'name:ar' => 'عدد الاجتماعات',
            ],
            [
                'type' => 'form',
                'name:en' => 'Form',
                'name:ar' => 'نموذج',
            ],
            [
                'type' => 'workshop',
                'name:en' => 'Workshop',
                'name:ar' => 'ورشة عمل',
            ],
            [
                'type' => 'trainer',
                'name:en' => 'Trainer',
                'name:ar' => 'مدرب',
            ],
            [
                'type' => 'certified_practitioner',
                'name:en' => 'Certified Practitioner',
                'name:ar' => 'ممارس معتمد',
            ],
        ];

        foreach ($units as $unitData) {
            ServiceUnit::updateOrCreate(
                ['type' => $unitData['type']],
                $unitData
            );
        }
    }
}


