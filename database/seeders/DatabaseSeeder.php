<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\EntitiesLookup::factory(50)->create();
        $this->call([
            CleanUpAIPCriteriaTable::class,
            ImportCriteriaInestead::class,
            UpdateOrCriteriaLevels::class,
            UpdateEvidenceIds::class,
            ServiceUnitSeeder::class,
            ServiceSeeder::class,
            EntityTypeSeeder::class,
            ExecutiveManagerRoleSeeder::class,
            StagesLookupSeeder::class,
            AssessmentTypeLookupSeeder::class,
        ]);
    }
}
