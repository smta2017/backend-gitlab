<?php

namespace Database\Seeders;

use App\Entities\Pillar;
use App\Entities\Question;
use App\Entities\Section;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UpdatePillarAndSectionsCodes extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Question::get()->each(function (Question $question) {
            Section::where('id', $question->section_id)->update([
                'code' => \Str::substr($question->code, 0, -2)
            ]);
            Pillar::where('id', $question->section->pillar_id)->update([
                'code' => \Str::substr($question->code, 0, -4),
            ]);
        });
    }
}
