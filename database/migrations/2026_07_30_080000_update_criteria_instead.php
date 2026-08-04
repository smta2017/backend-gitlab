<?php

use App\Criteria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $criteriaInstead = Criteria::where('ASSESSMENT_TYPE', 2)
            ->whereNotNull('CRITERIA_INSTEAD')
            ->groupBy('CRITERIA_INSTEAD')
            ->orderBy('CRITERIA_INSTEAD')
            ->pluck('CRITERIA_INSTEAD');

        $max_criteria_instead = DB::table('CRITERIA')->select('CRITERIA_INSTEAD')->where('ASSESSMENT_TYPE', 1)->max('CRITERIA_INSTEAD');
        $start_counter = $max_criteria_instead + 1;
        foreach ($criteriaInstead as $value) {
            Criteria::where('CRITERIA_INSTEAD', $value)
                ->where('ASSESSMENT_TYPE', 2)
                ->update(['CRITERIA_INSTEAD' => $start_counter]);

            $start_counter++;
        }
    }
};
