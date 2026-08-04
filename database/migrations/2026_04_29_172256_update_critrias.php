<?php

use App\Criteria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $filePath = public_path('criteria_V8 -MA.xlsx');

        if (file_exists($filePath)) {

            $data = Excel::toArray([], $filePath)[0];

            foreach (array_slice($data, 1) as  $raw) {

                $data = ['CRITERIA_TITLE_AR' => $raw[4]];

                if (is_null($raw[2])) {
                    Criteria::where([
                        "CRITERIA_CD"     => $raw[3],
                        "ASSESSMENT_TYPE" => $raw[1],
                        "CRITERIA_TYPE"   => $raw[6],
                        "STATUS"          => $raw[7]
                    ])->update($data);
                } else {
                    Criteria::where('CRITERIA_ID', $raw[0])->update($data);
                }
            }
            Criteria::whereIn('CRITERIA_ID', [2985, 2987, 2986, 2988])->delete();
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
