<?php

namespace App\Exports;


use App\Services\SurveyService;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;


class SurveyAnswersExport implements FromView
{
    use Exportable;
    protected $locale;
    protected $surveyService;
    protected $year;



    public function __construct(string  $year, string $locale, SurveyService $surveyService)
    {
        $this->locale = $locale;
        $this->surveyService = $surveyService;
        $this->year = $year;

    }

    /**
     * @return array
     *
     */
    public function view(): View
    {

        $data = $this->surveyService->getAllSurveyAnswers($this->year);
        $questions = $this->surveyService->getAllQuestions();

        return view('exports.survey_answers', compact('questions', 'data'));
    }
}
