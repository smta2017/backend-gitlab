<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Question;
use App\Http\Controllers\Controller;
use App\Entities\QuestionTranslation;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ImportQuestionTranslation;
use App\Helpers\API\Client as ApiClient;
use Illuminate\Support\Facades\Storage;

class QuestionController extends Controller
{
	public function import($Qcode)
	{
		Excel::import(new ImportQuestionTranslation($Qcode), storage_path('app/public') . '/Assessment Matrix.xlsx');
		return ApiClient::respondSuccess(__('questions.success_import'));
	}


	public function index()
	{
		$questions = \DB::select('select questions.id,questions.code,question_translations.question_text from questions, question_translations where questions.id = question_translations.question_id and question_translations.locale = "ar"');

		return ApiClient::respondSuccess('Questions retrieved successfully', $questions);
	}
}
