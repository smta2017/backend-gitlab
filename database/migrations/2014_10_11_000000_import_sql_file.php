<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('campaigns') && !Schema::hasTable('roles')) {

          // Define the path to the SQL file
          $filePath = base_path('adaa.sql');
          $criteria_dump = base_path('criteria_criteria_levels_levels.sql');

          // Check if the file exists
          if (\File::exists($filePath)) {
              // Read the SQL file content
              $sql = \File::get($filePath);
  
              // Execute the SQL
              \DB::unprepared($sql);
          } else {
              // Optionally, throw an exception or log an error if the file is missing
              throw new Exception('SQL file not found: ' . $filePath);
          }


          if (\File::exists($criteria_dump)) {
            // Read the SQL file content
            $sql = \File::get($criteria_dump);

            // Execute the SQL
            \DB::unprepared($sql);
        } else {
            // Optionally, throw an exception or log an error if the file is missing
            throw new Exception('SQL file not found: ' . $criteria_dump);
        }


        
        }
  
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
