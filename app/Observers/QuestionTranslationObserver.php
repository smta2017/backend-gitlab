<?php

namespace App\Observers;
use App\Entities\QuestionTranslation;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ImportQuestionTranslation;

class QuestionTranslationObserver
{

    public function Created(QuestionTranslation $QuestionTranslation)
    {
        preg_match('#\((.*?)\)#', $QuestionTranslation['title'], $Qcode);
        $rows = Excel::toArray(new ImportQuestionTranslation($Qcode),storage_path('app/public').'/Assessment Matrix.xlsx');

        foreach($rows[0] as $row)
        {
            if($Qcode && $Qcode[1] == $row[0]){
                $QuestionTranslation->current2= $row[2];
                $QuestionTranslation->current3= $row[3];
                $QuestionTranslation->current4= $row[4];
                $QuestionTranslation->current5= $row[5];
                $QuestionTranslation->future3= $row[7];
                $QuestionTranslation->future4= $row[8];
                $QuestionTranslation->future5= $row[9];
                $QuestionTranslation->future6= $row[10];
                $QuestionTranslation->save();
            }
        }
    }
}
