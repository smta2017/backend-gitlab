<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UpdateOrCriteriaLevels extends Seeder
{
    /**
     * Run the database seeds
     */
    public function run(): void
    {       
       DB::update("UPDATE CRITERIA_LEVELS cl set OR_CRITERIA_ID = (select CRITERIA_ID from CRITERIA c where  CRITERIA_CD = cl.`OR_CRITERIA_ID` and CRITERIA_TYPE=cl.CRITERIA_TYPE )");
    }
}
