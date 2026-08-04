<?php

namespace Database\Seeders;

use App\Entities\EntityType;
use Illuminate\Database\Seeder;

class EntityTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            ['ar' => 'المؤسسة', 'en' => 'Institution', 'code' => 'institution'],
            ['ar' => 'الجمارك', 'en' => 'Customs', 'code' => 'customs'],
            ['ar' => 'المدينة', 'en' => 'City', 'code' => 'city'],
            ['ar' => 'المعهد', 'en' => 'Institute', 'code' => 'institute'],
            ['ar' => 'الصادرات', 'en' => 'Exports', 'code' => 'exports'],
            ['ar' => 'المركز', 'en' => 'Center', 'code' => 'center'],
            ['ar' => 'المجلس', 'en' => 'Council', 'code' => 'council'],
            ['ar' => 'البنك', 'en' => 'Bank', 'code' => 'bank'],
            ['ar' => 'الوزارة', 'en' => 'Ministry', 'code' => 'ministry'],
            ['ar' => 'الهيئة', 'en' => 'Authority', 'code' => 'authority'],
            ['ar' => 'الصندوق', 'en' => 'Fund', 'code' => 'fund'],
            ['ar' => 'الرئاسة', 'en' => 'Presidency', 'code' => 'presidency'],
        ];

        foreach ($types as $type) {
            EntityType::updateOrCreate(
                ['code' => $type['code']],
                [
                    'ar' => ['name' => $type['ar']],
                    'en' => ['name' => $type['en']],
                ]
            );
        }
    }
}
