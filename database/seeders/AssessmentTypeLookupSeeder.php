<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssessmentTypeLookupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!Schema::hasTable('assessment_type_lookup')) {
            return;
        }

        $data = [
            [
                'id' => 1,
                'assessment_type_ar' => 'التقييم التفصيلي',
                'assessment_type_en' => 'Deep Dive Assessment',
                'code' => 'DDA',
            ],
            [
                'id' => 2,
                'assessment_type_ar' => 'التقييم الذاتي',
                'assessment_type_en' => 'Self Assessment',
                'code' => 'SA',
            ],
            [
                'id' => 3,
                'assessment_type_ar' => 'تقييم الأساسيات',
                'assessment_type_en' => 'Light Assessment',
                'code' => 'LA',
            ],
        ];

        DB::table('assessment_type_lookup')->upsert(
            $data,
            ['code'], // unique column
            ['assessment_type_ar', 'assessment_type_en'] // update these if exists
        );
    }
}
