<?php

namespace App\Imports;

use Exception;
use App\Entities\QuestionTranslation;
use App\EmployeeInputField;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class ImportQuestionTranslation implements ToCollection
{
	protected $Qcode;
    public function __construct($Qcode)
    {
        $this->Qcode = $Qcode; 
    }
    /**
    * update QuestionTranslation with excel sheet.
    * check if Qcode exsists in question_text .
	* if Qcode equals Qcode in the sheet then update 
    */
	
    public function collection(Collection $rows)
    {
		foreach ($rows as $row)
		{
			
		  $QuestionTranslation = QuestionTranslation::where('question_text','like', '%'.$this->Qcode.'%')->where('locale','ar')->first();
          // extracting Qcode from question_text
		  if($QuestionTranslation){
		      preg_match('#\((.*?)\)#', $QuestionTranslation->question_text, $matched_Qcode);
		      if($matched_Qcode[1] == $this->Qcode && $matched_Qcode[1] == $row[0]){
		          $QuestionTranslation['current2']= $row[2];
		          $QuestionTranslation['current3']= $row[3];
		          $QuestionTranslation['current4']= $row[4];
		          $QuestionTranslation['current5']= $row[5];
		          $QuestionTranslation['future3']= $row[7];
		          $QuestionTranslation['future4']= $row[8];
		          $QuestionTranslation['future5']= $row[9];
		          $QuestionTranslation['future6']= $row[10];
		          $QuestionTranslation->save();
		        }
	        }
		}
	}
}
