<?php

namespace App\Exports;

use App\Enums\AssessmentType;
use App\Enums\RatingType;
use App\Services\CampaignService;
use App\Services\RatingService;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use App\Entities\CampaingEntityQuestionsFlatScore;
use App\Entities\CampaignEntitySummaryScore;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Helpers\DataHelper;

class CampaignPerEntitySheet implements FromView, WithTitle, ShouldAutoSize
{
    private $entity;
    private $campaign;
    private $locale;

    public function __construct(Campaign $campaign, Entity $entity, string $locale, RatingService $ratingService, CampaignService $campaignService)
    {
        $this->campaign  = $campaign;
        $this->entity = $entity;
        $this->locale = $locale;
        $this->ratingService = $ratingService;
        $this->campaignService = $campaignService;
    }

    public function view(): View
    {
    	$currentUser = auth('api')->user();
	    $submitted = $this->campaign->getCampaignAllStages($this->entity->id, $currentUser);

	    $ratings_sum = ['self' => 0, 'assessor' => 0, 'advisor' => 0, 'maturity' => 0];
	    $ratings = [];
	    $pillars = $this->campaignService->getPillars($this->campaign, $this->entity);

	    $assessment_type = $this->campaignService->getAssessmentType($this->campaign, $this->entity);

	    foreach ($pillars as $pillar){
	        /*
	         * 0 => Item
	         * 1 => Self-Score
	         * 2 => AS Score
	         * 3 => AS Analysis Comment
	         * 4 => AS Improvement Plan
	         * 5 => EA Score
	         * 6 => EA Analysis Comment
	         * 7 => MA Score
	         * 8 => MA Analysis Comment
	         * 9 => MA Improvement Plan
	         * */
		    $ratings[$pillar->id] = ["* ".$pillar->name, 0, 0, "","","","",0,"",""];
		    if($assessment_type == AssessmentType::SELF_ASSESSMENT){
                $ratings[$pillar->id] = array_slice($ratings[$pillar->id], 0 ,2);
            }

		    //get pillar sections
		    $sections = $pillar->sections;
		    foreach ($sections as $section){
			    $ratings[$pillar->id."_".$section->id] = ["** ".$section->name, 0, 0, "","","","",0,"",""];
                if($assessment_type == AssessmentType::SELF_ASSESSMENT){
                    $ratings[$pillar->id."_".$section->id] = array_slice($ratings[$pillar->id."_".$section->id], 0 ,2);
                }
			    //get section questions
			    $questions = $section->questions;
			    foreach ($questions as $question){
				    $all_ratings = $this->ratingService->getFullQuestionRatings($this->campaign->id, $this->entity->id, $question->id);
				    $question_ratings = [
                        'self' => 0,
                        'assessor' => 0,
                        'advisor' => 0,
                        'maturity' => 0
                    ];
				    foreach ($all_ratings as $type_rating){
                        if($question_ratings['self'] == 0 && $type_rating->self_score != 0){
                            $question_ratings['self'] = $type_rating->self_score;
                        }
                        if($question_ratings['assessor'] == 0 && $type_rating->assessor_score != 0){
                            $question_ratings['assessor'] = $type_rating->assessor_score;
                        }
                        if($question_ratings['advisor'] == 0 && $type_rating->advisor_score != 0){
                            $question_ratings['advisor'] = $type_rating->advisor_score;
                        }
                        if($question_ratings['maturity'] == 0 && $type_rating->maturity_score != 0){
                            $question_ratings['maturity'] = $type_rating->maturity_score;
                        }
                    }

				    $ratings[$pillar->id."_".$section->id."_".$question->id] = ['*** '.$question->question_text, 0, 0, "","","","",0,"",""];
                    if($assessment_type == AssessmentType::SELF_ASSESSMENT){
                        $ratings[$pillar->id."_".$section->id."_".$question->id] = array_slice($ratings[$pillar->id."_".$section->id."_".$question->id], 0,2);
                    }

				    if(!empty($all_ratings)){
					    if( /*$submitted['self'] && */$all_ratings->count() > 0 ) {
						    $question_rating = $question_ratings['self'];
						    $ratings[$pillar->id."_".$section->id."_".$question->id][1] += $question_rating;
						    $ratings[$pillar->id."_".$section->id][1] += $question_rating;
					    }

					    if($assessment_type == AssessmentType::DEEP_DIVE){
                            if(/*$submitted['assessor'] && */$all_ratings->count() > 1){
                                $question_rating = (float) $question_ratings['assessor'];
                                $ratings[$pillar->id."_".$section->id."_".$question->id][2] += $question_rating;
                                $ratings[$pillar->id."_".$section->id][2] += $question_rating;

                                $assess_comment = $question->assessorRating($this->campaign->id, $this->entity->id, RatingType::ASSESSOR)->get()->first();
                                $ratings[$pillar->id."_".$section->id."_".$question->id][3] = !empty($assess_comment) ? str_replace("\n"," (*) ",$assess_comment->assessor_comment) : '';
                            }
                            if(/*$submitted['advisor'] && */!empty($question_ratings['advisor'])){
                                $question_rating = (float) $question_ratings['advisor'];
                                $ratings[$pillar->id."_".$section->id."_".$question->id][5] = trans("assessments.advisorrating.type".$question_rating);
                                //$ratings[$pillar->id."_".$section->id][5] += $question_rating;

                                $advisor_comment = $question->typeRating($this->campaign->id, $this->entity->id, RatingType::ADVISOR)->get()->first();
                                $ratings[$pillar->id."_".$section->id."_".$question->id][6] = !empty($advisor_comment) ? str_replace("\n"," (*) ",$advisor_comment->assessor_comment) : '';
                            }
                            if(/*$submitted['maturity'] && */!empty($question_ratings['maturity'])){
                                $question_rating = (float) $question_ratings['maturity'];
                                $ratings[$pillar->id."_".$section->id."_".$question->id][7] += $question_rating;
                                $ratings[$pillar->id."_".$section->id][7] += $question_rating;

                                $ma_comment = $question->typeRating($this->campaign->id, $this->entity->id, RatingType::MATURITY)->get()->first();
                                $ratings[$pillar->id."_".$section->id."_".$question->id][8] = !empty($ma_comment) ? str_replace("\n"," (*) ",$ma_comment->assessor_comment) : '';
                            }
                        }

				    }

			    }

			    $sectionWeight = $this->ratingService->getSectionWeights($section->id);

			    //if( $submitted['self'] ) {
				    $ratings[$pillar->id."_".$section->id][1] = $ratings[$pillar->id."_".$section->id][1] / $sectionWeight;
				    $ratings[$pillar->id][1] += $ratings[$pillar->id."_".$section->id][1];
			    //}

                if($assessment_type == AssessmentType::DEEP_DIVE){
                    //if( $submitted['assessor'] ) {
                    $ratings[$pillar->id."_".$section->id][2] = $ratings[$pillar->id."_".$section->id][2] / $sectionWeight;
                    $ratings[$pillar->id][2] += $ratings[$pillar->id."_".$section->id][2];

                    $assessor_comments = $section->comments($this->campaign->id, $this->entity->id, RatingType::ASSESSOR)->get()->first();

                    //analysis comment
                    $ratings[$pillar->id."_".$section->id][3] = !empty($assessor_comments) ? str_replace("\n"," (*) ", $assessor_comments->analysis_comment) : '';
                    //improvement plan
                    $ratings[$pillar->id."_".$section->id][4] = !empty($assessor_comments) ? str_replace("\n"," (*) ", $assessor_comments->improvement_plan) : '';
                    //}

                    //if( $submitted['advisor'] ) {
                    //$ratings[$pillar->id."_".$section->id][5] = $ratings[$pillar->id."_".$section->id][5] / $sectionWeight;
                    //$ratings[$pillar->id][5] += $ratings[$pillar->id."_".$section->id][5];

                    $advisor_comments = $section->comments($this->campaign->id, $this->entity->id, RatingType::ADVISOR)->get()->first();

                    //analysis comment
                    $ratings[$pillar->id."_".$section->id][6] = !empty($advisor_comments) ? str_replace("\n"," (*) ", $advisor_comments->analysis_comment) : '';
                    //improvement plan
                    //$ratings[$pillar->id."_".$section->id][4] = !empty($advisor_comments) ? $advisor_comments->improvement_plan : '';
                    //}

                    //if( $submitted['maturity'] ) {
                    $ratings[$pillar->id."_".$section->id][7] = $ratings[$pillar->id."_".$section->id][7] / $sectionWeight;
                    $ratings[$pillar->id][7] += $ratings[$pillar->id."_".$section->id][7];

                    $ma_comments = $section->comments($this->campaign->id, $this->entity->id, RatingType::MATURITY)->get()->first();

                    //analysis comment
                    $ratings[$pillar->id."_".$section->id][8] = !empty($ma_comments) ? str_replace("\n"," (*) ", $ma_comments->analysis_comment) : '';
                    //improvement plan
                    $ratings[$pillar->id."_".$section->id][9] = !empty($ma_comments) ? str_replace("\n"," (*) ", $ma_comments->improvement_plan) : '';
                    //}
                }

		    }

		    if( $submitted['self'] ) {
			    $ratings[$pillar->id][1] = $ratings[$pillar->id][1] / count($sections);
			    $ratings_sum['self'] += $ratings[$pillar->id][1];
		    }

            if( $submitted['assessor'] ) {
                $ratings[$pillar->id][2] = $ratings[$pillar->id][2] / count($sections);
                $ratings_sum['assessor'] += $ratings[$pillar->id][2];
            }

            if( $submitted['advisor'] ) {
                //$ratings[$pillar->id][5] = $ratings[$pillar->id][5] / count($sections);
                //$ratings_sum['advisor'] += $ratings[$pillar->id][5];
            }

            if( $submitted['maturity'] ) {
                $ratings[$pillar->id][7] = $ratings[$pillar->id][7] / count($sections);
                $ratings_sum['maturity'] += $ratings[$pillar->id][7];
            }

	    }

	    $ratings_sum['self'] = $ratings_sum['self'] / count($pillars);
        $ratings_sum['assessor'] = $ratings_sum['assessor'] / count($pillars);
        $ratings_sum['advisor'] = $ratings_sum['advisor'] / count($pillars);
        $ratings_sum['maturity'] = $ratings_sum['maturity'] / count($pillars);

	    $code_array = explode("_deleted",$this->entity->code);
	    $name_array = explode("_deleted",$this->entity->name);
	    $entity_name = $code_array[0]." | ".$name_array[0];
	    return view('exports.campaign_entity', compact('ratings', 'ratings_sum', 'entity_name', 'assessment_type'));
    }

    public function view2(): View
    {
        $records = CampaingEntityQuestionsFlatScore::where(
            [
                ['campaign_id', '=', $this->campaign->id],
                ['entity_id', '=', $this->entity->id],
                ['locale', '=', $this->locale]
            ]
        )->get();
        $finalScores = CampaignEntitySummaryScore::where([
            ['campaign_id', '=', $this->campaign->id],
            ['entity_id', '=', $this->entity->id]
        ])->first();
        $selfAssessmentFinalScore = 0;
        $assessorFinalScore = 0;
        $masterAssessorFinalScore =0;
        if($finalScores) {
            $selfAssessmentFinalScore = DataHelper::calculateAverage($finalScores->self_answered_questions_sum, $finalScores->self_answered_questions_count);
            $assessorFinalScore = DataHelper::calculateAverage($finalScores->assessor_answered_questions_sum, $finalScores->assessor_answered_questions_count);
            $masterAssessorFinalScore = DataHelper::calculateAverage($finalScores->master_assessor_answered_questions_sum, $finalScores->master_assessor_answered_questions_count);
        }
        $pillars = $records->groupBy(['pillar_name', 'section_name', 'question_text'])->toArray();
	    $code_array = explode("_deleted",$this->entity->code);
	    $name_array = explode("_deleted",$this->entity->name);
        $entity_name = $code_array[0]." | ".$name_array[0];
        return view('exports.campaign_entity', compact('pillars', 'selfAssessmentFinalScore', 'assessorFinalScore', 'masterAssessorFinalScore', 'entity_name'));
    }

    /**
     * @return string
     */
    public function title(): string
    {
    	$code_array = explode("_deleted",$this->entity->code);
        return substr($code_array[0], 0,25);
    }
}