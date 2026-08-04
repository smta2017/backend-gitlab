<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class StagesLookupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         if (!Schema::hasTable('stages_lookup')) {
            return;
        }

        $data = [
            [
                'stage_code' => 'self_assessment',
                'rate_type' => 1,
                'stage_ar' => 'المرحلة الأولى: التقييم الذاتي',
                'stage_en' => 'Stage 1: Self Assessment',
            ],
            [
                'stage_code' => 'assosser_1',
                'rate_type' => 2,
                'stage_ar' => 'المرحلة الثانية: تقييم المقيم',
                'stage_en' => 'Stage 2: Assosser assessment',
            ],
            [
                'stage_code' => 'assosser_2',
                'rate_type' => 4,
                'stage_ar' => 'المرحلة الرابعة: تقييم المقيم بعد الوثائق الإضافية',
                'stage_en' => 'Stage 4: Assosser assessment',
            ],
            [
                'stage_code' => 'assosser_final',
                'rate_type' => 7,
                'stage_ar' => 'المرحلة السابعة: تقييم المقيم النهائي',
                'stage_en' => 'Stage 7: Final Assosser assessment',
            ],
            [
                'stage_code' => 'entity_coodinator_more_documents',
                'rate_type' => 3,
                'stage_ar' => 'المرحلة الثالثة: الوثائق الإضافية',
                'stage_en' => 'Stage 3: more documents',
            ],
            [
                'stage_code' => 'quality_1',
                'rate_type' => 5,
                'stage_ar' => 'المرحلة الخامسة : مراجعة الجودة بعد تقييم المقيم',
                'stage_en' => 'Stage 5: quality review',
            ],
            [
                'stage_code' => 'entity_coodinator_notes',
                'rate_type' => 6,
                'stage_ar' => 'المرحلة السادسة: رفع الملاحظات',
                'stage_en' => 'Stage 6: upload notes',
            ],
            [
                'stage_code' => 'quality_2',
                'rate_type' => 8,
                'stage_ar' => 'المرحلة الثامنة: مراجعة الملاحظات',
                'stage_en' => 'Stage 8: review notes',
            ],
            [
                'stage_code' => 'master_assosser_review',
                'rate_type' => 9,
                'stage_ar' => 'المرحلة التاسعة: مراجعة رئيس المقيمين',
                'stage_en' => 'Stage 9: master assosser review',
            ],
            [
                'stage_code' => 'exective_manager_review',
                'rate_type' => 10,
                'stage_ar' => 'المرحلة العاشرة: موافقة المدير التنفيذي',
                'stage_en' => 'Stage 10: executive manager approval',
            ],
        ];

        \DB::table('stages_lookup')->upsert(
            $data,
            ['stage_code'], // unique column
            ['rate_type', 'stage_ar', 'stage_en'] // update these if exists
        );
    }
}
