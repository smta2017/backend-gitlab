<?php

namespace Database\Seeders;

use App\Entities\Evidence;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UpdateEvidenceIds extends Seeder
{
    /**
     * Run the database seeds
     */
    public function run(): void
    {
        Evidence::where('pillar_id', '<>', 0)
        ->update([
            'evidencable_id' => \DB::raw('pillar_id'),
            'evidencable_type' => 'App\Entities\Pillar',
        ]);
    }
}
