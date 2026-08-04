<?php

namespace App\Services;

use App\CampaignEntity;
use App\Criteria;
use App\CriteriaAssessment;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\Question;
use App\Entities\User;
use App\Factories\AssessmentFactoryInterface;
use App\Factories\PillarFactory;
use App\Factories\QuestionFactory;
use App\Factories\SectionFactory;
use App\Factories\EvidenceFactory;
use App\Repositories\AssessmentRepository;
use App\Repositories\EvidenceRepository;
use App\Repositories\PillarRepository;
use App\Repositories\SectionRepository;
use App\Repositories\QuestionRepository;
use App\Entities\Assessment;
use App\Entities\Pillar;
use App\Entities\Evidence;
use App\Entities\Rating;
use App\Entities\RatingComment;
use App\Service;
use App\Enums\AssessmentType as AssessmentTypeEnum;
use App\Helpers\DataHelper;
use App\Http\Resources\CriteriaResource;
use App\Http\Resources\RatingCommentResource;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AssessmentService
{
    public $stage;
    public function __construct(
        // private readonly ReportService $reportService,
        private readonly AssessmentFactoryInterface $assessmentFactory,
        private readonly AssessmentRepository       $assessments,
        private readonly PillarFactory              $pillarFactory,
        private readonly SectionFactory             $sectionFactory,
        private readonly QuestionFactory            $questionFactory,
        private readonly EvidenceFactory            $evidenceFactory,
        private readonly PillarRepository           $pillars,
        private readonly SectionRepository          $sections,
        private readonly QuestionRepository         $questions,
        private readonly EvidenceRepository         $evidences,

    ) {}

    /**
     * Get list of all assessments
     * @param array $params Extra options or filters params
     */
    public function all(array $params)
    {
        $perPage = $params['per_page'] ?? 10;
        $paginate = $params['paginate'] ?? true;
        $filters = $params['filters'] ?? [];
        $search = $params['search'] ?? '';
        $created_at_from = $params['created_at_from'] ?? '';
        $created_at_to = $params['created_at_to'] ?? '';
        $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';
        $query = $this->assessments->with(['creator', 'campaigns' => function ($q) {
            $q->where('status', '<>', 3);
        }]);
        if (!empty($filters)) {
            $query = $query->filter($filters);
        }

        /* if (!empty($sortBy) && !empty($sort)) {
            $query = $query->OrderByTranslation($query, "", $sortBy, $sort);
        }*/

        if (!empty($sortBy) && !empty($sort)) {
            if (in_array($sortBy, (new Assessment())->getTranslatedAttributes(), true)) {
                $query->orderByTranslation($query, "", $sortBy, $sort);
            } else {
                $query->orderBy($sortBy, $sort);
            }
        }

        if (!empty($created_at_from)) {
            $query =  $query->whereDate('created_at', ">=", $created_at_from);
        }

        if (!empty($created_at_to)) {
            $query =  $query->whereDate('created_at', "<=", $created_at_to);
        }

        if (!empty($search)) {
            $query =  $query
                ->whereHas('campaigns.translations', function ($query) use ($search) {
                    $query->where('name', 'LIKE', "%{$search}%")
                        ->where('locale', App::getLocale());
                })
                ->orWhereHas('translations', function ($subQuery) use ($search) {
                    $subQuery->where('name', 'LIKE', "%{$search}%")
                        ->where('locale', App::getLocale());
                })
                ->orWhereHas('creator', function ($subQuery2) use ($search) {
                    $subQuery2->where('first_name', 'LIKE', "%{$search}%")->orWhere('last_name', 'LIKE', "%{$search}%");
                });
        }

        if (($paginate === "true") || (is_bool($paginate) && $paginate)) {
            $collection = $query->paginate($perPage);
        } else {
            $collection = $query->get();
        }

        return $collection;
    }

    public function createCriteriaAssessmentInstance($assessment)
    {

        if ($assessment instanceof Assessment) {
            //copy criteria table to criteria_assessments linked by assessment id

            // $assessment_type = ($assessment->assessment_type == 3) ? 3 : null;
            $assessment_type = $assessment->assessment_type;

            DB::table('criteria_assessments')->insertUsing(
                [
                    'assessment_id',
                    'criteria_id',
                    'question_id',
                    'criteria_cd',
                    'criteria_title_ar',
                    'criteria_instead',
                    'criteria_type',
                    'status',
                    'criteria_no',
                    'is_new'
                ],
                DB::table('CRITERIA')->selectRaw(
                    '? as assessment_id, CRITERIA_ID, QUESTION_ID, CRITERIA_CD, CRITERIA_TITLE_AR, CRITERIA_INSTEAD, CRITERIA_TYPE, STATUS, CRITERIA_NO, IS_NEW',
                    [$assessment->id]
                )->where('ASSESSMENT_TYPE', $assessment_type)
            );

            DB::table('criteria_level_assessments')->insertUsing(
                [
                    'assessment_id',
                    'criteria_id',
                    'level_id',
                    'or_criteria_id',
                    'criteria_type',
                    'status',
                    'is_deleted'
                ],
                DB::table('CRITERIA_LEVELS')->selectRaw(
                    '? as assessment_id, CRITERIA_ID, LEVEL_ID, OR_CRITERIA_ID, CRITERIA_TYPE, STATUS, is_deleted',
                    [$assessment->id]
                )
            );
        }
    }

    public function create(array $attributes): Assessment
    {

        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if (!$currentUser) {
            throw new RuntimeException("Not authorized!", 401);
        }

        $assessment_att = [
            "name:en" => $attributes['name:en'],
            "name:ar" => $attributes['name:ar'],
            "added_by" => $currentUser->id,
            "assessment_type" => $attributes['assessment_type'] ?? 0,
            "assessment_year" => $attributes['assessment_year'] ?? Carbon::now()->year,
        ];

        $assessment = $this->assessmentFactory->create($assessment_att);
        if ($assessment->id) {
            //$output = $assessment;
            //create pillars
            if (!empty($attributes['pillars'])) {
                //$output['pillars'] = [];
                foreach ($attributes['pillars'] as $pillar_key => $pillar) {
                    $this->createAssessmentPillars($pillar, $assessment);
                }
            } else {
                throw new RuntimeException("Assessment created with no pillars!", 500);
            }
        } else {
            throw new RuntimeException("Error while creating the assessment!", 500);
        }

        if ($assessment instanceof Assessment) {
            $serviceIds = $attributes['services'] ?? [];
            $this->attachServices($assessment, $serviceIds);

            return $assessment;
        }

        throw new RuntimeException("Error while creating the assessment!", 500);
    }

    private function attachServices(Assessment $assessment, array $serviceIds): void
    {
        if (empty($serviceIds)) {
            return;
        }

        $validServiceIds = Service::whereIn('id', $serviceIds)->pluck('id')->all();

        if (empty($validServiceIds)) {
            return;
        }

        $assessment->services()->syncWithoutDetaching($validServiceIds);
    }


    private function syncServices(Assessment $assessment, array $serviceIds): void
    {
        if (empty($serviceIds)) {
            return;
        }

        $validServiceIds = Service::whereIn('id', $serviceIds)->pluck('id')->all();

        if (empty($validServiceIds)) {
            return;
        }

        $assessment->services()->sync($validServiceIds);
    }


    public function createAssessmentPillars($pillar_att, $assessment): void
    {

        $pillar_att["assessment_id"] = $assessment->id;
        $pillar_created = $this->pillarFactory->create($pillar_att);

        if ($pillar_created->id) {
            //$output['pillars'][$pillar_key] = $pillar_created;
            //create sections
            if (!empty($pillar_att['sections'])) {
                foreach ($pillar_att['sections'] as $section_key => $section) {
                    $this->createPillarSections($section, $pillar_created);
                }
            } else {
                throw new RuntimeException("Pillar (" . $pillar_att['name:en'] . ") created with no sections!", 500);
            }
            if (!empty($pillar_att['evidences'])) {
                $this->createPillarEvidences($pillar_created, $pillar_att['evidences']);
            }
        } else {
            throw new RuntimeException("Error while creating pillar (" . $pillar_att['name:en'] . ")!", 500);
        }
    }

    public function createPillarSections($section_att, $pillar): void
    {

        $section_att["pillar_id"] = $pillar->id;
        $section_created = $this->sectionFactory->create($section_att);

        if ($section_created->id) {
            //$output['pillars'][$pillar_key]['sections'][$section_key] = $section_created;
            //create questions
            if (!empty($section_att['questions'])) {
                foreach ($section_att['questions'] as $question_key => $question) {
                    $this->createSectionQuestions($question, $section_created);
                }
            } else {
                throw new RuntimeException("Section (" . $section_att['name:en'] . ") created with no questions!", 500);
            }
        } else {
            throw new RuntimeException("Error while creating section (" . $section_att['name:en'] . ")!", 500);
        }
    }


    public function createSectionQuestions($question_att, $section): Question
    {
        $question_att["section_id"] = $section->id;
        $question_created = $this->questionFactory->create($question_att);
        if (!empty($question_att['evidences'])) {
            $this->createPillarEvidences($question_created, $question_att['evidences']);
        }
        return $question_created;
    }

    /**
     * Create pillar evidences
     * @param Pillar $pillar
     * @param array $evidences
     * @return array
     */
    public function createPillarEvidences(Model $evidencable, array $evidences): array
    {
        $createdEvidences = [];
        foreach ($evidences as $evidence) {
            $evidence['evidencable_id'] = $evidencable->id;
            $evidence['evidencable_type'] = $evidencable::class;
            $createdEvidence = $this->createEvidence($evidence);
            $createdEvidences[] = $createdEvidence;
        }

        return $createdEvidences;
    }

    /**
     * Create Evidence
     * @param array $attributes
     * @return Evidence
     */
    public function createEvidence(array $attributes): Evidence
    {
        $evidence = new Evidence();
        $translatableKeys = DataHelper::getTranslatableFieldsVariations($evidence->translatedAttributes, config('translatable.locales'));
        $allowedAttr = array_merge($translatableKeys, $evidence->getFillable());
        $evidenceArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);
        try {
            $evidence = $this->evidenceFactory->create($evidenceArgs);
        } catch (Exception $e) {
            Log::error($e);
        }
        return $evidence;
    }

    public function edit(array $attributes, int $assessmentId)
    {
        $assessment = $this->findOneByID($assessmentId);
        if ($assessment !== null && $this->isAssessmentInCampaign($assessment)) {
            throw new RuntimeException("this assessment is assigned to campaigns");
        }

        return $this->compare($attributes, $assessment);
    }

    public function paginate(array $params)
    {
        return $this->assessments->select(['*'])->where($params['where'])->paginate($params['limit'], $params['columns']);
    }

    public function findOne($field, $value = "")
    {
        if (!empty($field)) {
            try {
                $data = $this->assessments->findByField($field, $value);
                return $data[0];
            } catch (Exception $e) {
                Log::error($e);
                throw new RuntimeException("Assessment is not found!", 404);
            }
        }
    }

    public function findOneByID($id): Assessment|null
    {
        if (!empty($id)) {
            try {
                return $this->assessments->find($id);
            } catch (Exception $e) {
                throw new RuntimeException("Assessment is not found!" . $e->getMessage());
            }
        }
        return null;
    }

    public function listAll(array $where, array $attributes)
    {
        if (empty($attributes)) {
            $attributes = ['*'];
        }
        return $this->assessments->findWhere($where, $attributes);
    }

    /**
     * Get all pillars associated to an Assessment
     * @param Assessment $assessment Assessment Object
     * @param Campaign|null $campaign
     * @param User|null $currentUser
     * @param Entity|null $entity
     * @return Object
     */
    public function getAssessmentPillars(Assessment $assessment, Campaign $campaign = null, User $currentUser = null, Entity $entity = null): object
    {
        if ($currentUser && $currentUser->isAssessor() && $campaign && $entity) {
            $pillars = $currentUser->pillars($campaign->id, $entity)->get();
        } else {
            $pillars = $assessment->pillars;
        }
        if ($pillars) {
            return $pillars;
        }

        throw new RuntimeException("No pillars assigned to this assessment!", 404);
    }

    /**
     * Get available assessment evaluation types.
     * @return array
     */
    public function getAssessmentTypes()
    {
        $response = AssessmentTypeEnum::getConstantsWithTranslations(['translate' => true, 'translate_file' => 'assessmentType']);
        return $response;
    }

    public function isAssessmentInCampaign(Assessment $assessment)
    {
        return $assessment->campaigns->where('status', '!=', 3)->count() > 0;
    }

    public function destroy(Assessment $assessment)
    {
        if ($assessment->delete()) {
            return true;
        } else {
            throw new RuntimeException("An error occured while removing this assessment!");
        }
    }

    public function details(Assessment $assessment)
    {
        $output = [];

        $output['id'] = $assessment->id;
        $output['name'] = $assessment->name;
        $output['assessment_type'] = $assessment->assessment_type;
        $output['assessment_year'] = $assessment->assessment_year;
        $output['translations'] = $assessment->translations;
        $output['inCampaign'] = $this->isAssessmentInCampaign($assessment);
        $output['services'] = $assessment->services;

        //get assessment pillars
        $pillars = $this->getAssessmentPillars($assessment);
        $output['pillars'] = [];
        foreach ($pillars as $pillar) {
            $evidences = $pillar->evidences;

            $onePillar = [
                'id' => $pillar->id,
                'name' => $pillar->name,
                'description' => $pillar->description,
                'evidences' => $evidences,
                'translations' => $pillar->translations
            ];

            //get pillar sections
            $sections = $pillar->sections;
            $onePillar['sections'] = [];
            foreach ($sections as $section) {
                $oneSection = [
                    'id' => $section->id,
                    'name' => $section->name,
                    'description' => $section->description,
                    'translations' => $section->translations,
                ];

                //get section questions
                $oneSection['questions'] = [];
                $questions = $section->questions;
                foreach ($questions as $question) {
                    $oneQuestion = [
                        'id' => $question->id,
                        'question' => $question->question_text,
                        'description' => $question->description,
                        'code' => $question->code,
                        'evidences' => $question->evidences,
                        'weight' => $question->weight,
                        'translations' => $question->translations

                    ];

                    $oneSection['questions'][] = $oneQuestion;
                }

                $onePillar['sections'][] = $oneSection;
            }
            $output['pillars'][] = $onePillar;
        }

        return $output;
    }

    public function getQuestionCriteriasForLevel($question_code)
    {
        $ok_criteria = DB::table('CRITERIA_LEVELS')
            ->leftJoin('CRITERIA', 'CRITERIA.CRITERIA_ID', '=', 'CRITERIA_LEVELS.CRITERIA_ID')
            ->leftJoin('CRITERIA AS OR_C', 'OR_C.CRITERIA_ID', '=', 'CRITERIA_LEVELS.OR_CRITERIA_ID')
            ->select(
                'CRITERIA.CRITERIA_CD',
                'CRITERIA.CRITERIA_TITLE_AR',
                'CRITERIA.CRITERIA_NO',
                'CRITERIA.CRITERIA_INSTEAD',
                'CRITERIA_LEVELS.LEVEL_ID',
                'OR_C.CRITERIA_CD AS OR_CRITERIA_CD',
            )
            ->where('CRITERIA.CRITERIA_CD', 'LIKE', $question_code . '%')
            ->where('CRITERIA.STATUS', 'Completed')
            ->where('CRITERIA.CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')
            ->get();
        return $ok_criteria;
    }

    public function getQuestionCriteriasForLevelNew($question_code, $assessment_id)
    {
        $ok_criteria = DB::table('criteria_level_assessments')
            ->leftJoin('criteria_assessments', function ($join) use ($assessment_id) {
                $join->on('criteria_assessments.criteria_id', '=', 'criteria_level_assessments.criteria_id')
                    ->where('criteria_assessments.assessment_id', '=', $assessment_id);
            })
            ->leftJoin('criteria_assessments AS OR_C', function ($join) use ($assessment_id) {
                $join->on('OR_C.criteria_id', '=', 'criteria_level_assessments.or_criteria_id')
                    ->where('OR_C.assessment_id', '=', $assessment_id);
            })
            ->select(
                'criteria_assessments.criteria_cd',
                'criteria_assessments.criteria_title_ar',
                'criteria_assessments.criteria_no',
                'criteria_assessments.criteria_instead',
                'criteria_level_assessments.level_id',
                'OR_C.criteria_cd AS OR_CRITERIA_CD',
            )
            ->where('criteria_assessments.criteria_cd', 'LIKE', $question_code . '%')
            ->where('criteria_assessments.status', 'Completed')
            ->where('criteria_assessments.criteria_type', 'QUESTION_CURRENT_CAPABLITIES')
            ->where('criteria_level_assessments.assessment_id', $assessment_id)
            ->get();
        return $ok_criteria;
    }

    public function getQuestionCriterias($question_code, $status = 'Completed', $type = 'QUESTION_CURRENT_CAPABLITIES')
    {
        $ok_criteria = DB::table('CRITERIA')
            ->select(
                'CRITERIA.CRITERIA_ID',
                'CRITERIA.CRITERIA_CD',
                'CRITERIA.CRITERIA_INSTEAD',
                'CRITERIA.CRITERIA_TITLE_AR',
                'CRITERIA.CRITERIA_NO',
            )
            ->where('CRITERIA.CRITERIA_CD', 'LIKE', $question_code . '%')
            ->where('CRITERIA.STATUS', $status)
            ->where('CRITERIA.CRITERIA_TYPE', $type)
            ->distinct()
            ->get();
        return $ok_criteria;
    }

    public function getQuestionCriteriasNew($question_code, $assessment_id, $status = 'Completed', $type = 'QUESTION_CURRENT_CAPABLITIES')
    {
        $ok_criteria = DB::table('criteria_assessments')
            ->select(
                'criteria_assessments.id',
                'criteria_assessments.criteria_cd',
                'criteria_assessments.criteria_instead',
                'criteria_assessments.criteria_title_ar',
                'criteria_assessments.criteria_no',
            )
            ->where('criteria_assessments.criteria_cd', 'LIKE', $question_code . '%')
            ->where('criteria_assessments.status', $status)
            ->where('criteria_assessments.assessment_id', $assessment_id)
            ->where('criteria_assessments.criteria_type', $type)
            ->distinct()
            ->get();
        return $ok_criteria;
    }

    public function getQuestionImprovmentPlanCriterias($question_code, $level)
    {
        $ok_criteria = DB::table('CRITERIA')
            ->select(
                'CRITERIA.CRITERIA_ID',
                'CRITERIA.CRITERIA_CD',
                'CRITERIA.CRITERIA_INSTEAD',
                'CRITERIA.CRITERIA_TITLE_AR',
                'CRITERIA.CRITERIA_NO',
            )
            ->leftJoin('CRITERIA_LEVELS as cl', 'CRITERIA.CRITERIA_ID', '=', 'cl.CRITERIA_ID')
            ->where('CRITERIA.CRITERIA_CD', 'LIKE', $question_code . '%')
            ->where('CRITERIA.STATUS', 'Completed')
            ->where('CRITERIA.CRITERIA_TYPE', 'QUESTION_IMPROVEMENT_PLAN')
            ->where('cl.LEVEL_ID', $level)
            ->distinct()
            ->get();
        return $ok_criteria;
    }
    public function getQuestionImprovmentPlanCriteriasNew($question_code, $level, $assessment_id)
    {
        $ok_criteria = DB::table('criteria_assessments')
            ->select(
                'criteria_assessments.criteria_id',
                'criteria_assessments.criteria_cd',
                'criteria_assessments.criteria_instead',
                'criteria_assessments.criteria_title_ar',
                'criteria_assessments.criteria_no',
            )
            ->leftJoin('criteria_level_assessments as cl', 'criteria_assessments.criteria_id', '=', 'cl.criteria_id')
            ->where('criteria_assessments.criteria_cd', 'LIKE', $question_code . '%')
            ->where('criteria_assessments.status', 'Completed')
            ->where('criteria_assessments.criteria_type', 'QUESTION_IMPROVEMENT_PLAN')
            ->where('cl.level_id', $level)
            ->where('cl.assessment_id', $assessment_id)
            ->distinct()
            ->get();
        return $ok_criteria;
    }

    public function getCriteriaIdByCode($criteria_code)
    {
        $criteria_id = Criteria::where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')->where('STATUS', 'Completed')->whereIn('CRITERIA_CD', [$criteria_code])->first()->CRITERIA_ID;

        return $criteria_id;
    }

    // compare assessment
    public function compare($attributes, $assessment)
    {

        $updated_assessment = [];
        $updated_pillar = [];
        $updated_section = [];
        $updated_question = [];
        $updated_evidence = [];

        $newAssessmentPillars = [];
        $newPillarEvidences = [];
        $newQuestionEvidences = [];
        $newPillarSections = [];
        $newSectionQuestions = [];


        $existAssessmentpillars = ($assessment->pillars)->pluck('id');
        // compare assessment details and push updates to array
        if ($assessment->translate('ar')->name != $attributes['name:ar']) {
            $updated_assessment['name:ar'] = $attributes['name:ar'];
        }

        if ($assessment->translate('en')->name != $attributes['name:en']) {
            $updated_assessment['name:en'] = $attributes['name:en'];
        }

        if ($assessment->assessment_type != $attributes['assessment_type']) {
            $updated_assessment['assessment_type'] = $attributes['assessment_type'];
        }

        if ($assessment->assessment_year != $attributes['assessment_year']) {
            $updated_assessment['assessment_year'] = $attributes['assessment_year'];
        }

        // check if there is any assessment updates
        if (!empty($updated_assessment)) {
            //update assessment
            $this->assessments->update($updated_assessment, $assessment->id);
        }

        // compare pillars details and push changes to array
        foreach ($attributes['pillars'] as $new_pillar) {
            if (array_key_exists('id', $new_pillar)) {
                //push IDs to array to compare
                $newAssessmentPillars[] = $new_pillar['id'];
                $existing_pillar = $this->pillars->find($new_pillar['id']);
                $updated_pillar = [];

                if ($new_pillar['name:ar'] != $existing_pillar->translate('ar')->name) {
                    $updated_pillar['name:ar'] = $new_pillar['name:ar'];
                }
                if ($new_pillar['name:en'] != $existing_pillar->translate('en')->name) {
                    $updated_pillar['name:en'] = $new_pillar['name:en'];
                }
                if ($new_pillar['description:en'] != $existing_pillar->translate('en')->description) {
                    $updated_pillar['description:en'] = $new_pillar['description:en'];
                }
                if ($new_pillar['description:ar'] != $existing_pillar->translate('ar')->description) {
                    $updated_pillar['description:ar'] = $new_pillar['description:ar'];
                }
                // check if there is any pillar updates
                if (!empty($updated_pillar)) {
                    //update pillar
                    $this->pillars->update($updated_pillar, $existing_pillar->id);
                }

                $existPillarEvidences = ($existing_pillar->evidences)->pluck('id');
                // dd($new_pillar);
                foreach ($new_pillar['evidences'] as $new_evidence) {
                    if (array_key_exists('id', $new_evidence)) {
                        //push IDs to array to compare
                        $newPillarEvidences[] = $new_evidence['id'];
                        $existing_evidence = $this->evidences->find($new_evidence['id']);
                        $updated_evidence = [];

                        if ($new_evidence['name:ar'] != $existing_evidence->translate('ar')->name) {
                            $updated_evidence['name:ar'] = $new_evidence['name:ar'];
                        }
                        if ($new_evidence['name:en'] != $existing_evidence->translate('en')->name) {
                            $updated_evidence['name:en'] = $new_evidence['name:en'];
                        }
                        if ($new_evidence['description:en'] != $existing_evidence->translate('en')->description) {
                            $updated_evidence['description:en'] = $new_evidence['description:en'];
                        }
                        if ($new_evidence['description:ar'] != $existing_evidence->translate('ar')->description) {
                            $updated_evidence['description:ar'] = $new_evidence['description:ar'];
                        }
                        if (!empty($updated_evidence)) {
                            //update evidence
                            $this->evidences->update($updated_evidence, $existing_evidence->id);
                        }
                    } else {
                        $new_evidence['evidencable_id'] = $new_pillar['id'];
                        $new_evidence['evidencable_type'] = Pillar::class;
                        $this->createEvidence($new_evidence);
                    }
                }
                $existPillarSections = ($existing_pillar->sections)->pluck('id');
                // compare section details
                foreach ($new_pillar['sections'] as $new_section) {
                    if (array_key_exists('id', $new_section)) {
                        //push IDs to array to compare
                        $newPillarSections[] = $new_section['id'];
                        $existing_section = $this->sections->find($new_section['id']);
                        $updated_section = [];

                        if ($new_section['name:ar'] != $existing_section->translate('ar')->name) {
                            $updated_section['name:ar'] = $new_section['name:ar'];
                        }
                        if ($new_section['name:en'] != $existing_section->translate('en')->name) {
                            $updated_section['name:en'] = $new_section['name:en'];
                        }
                        if ($new_section['description:en'] != $existing_section->translate('en')->description) {
                            $updated_section['description:en'] = $new_section['description:en'];
                        }
                        if ($new_section['description:ar'] != $existing_section->translate('ar')->description) {
                            $updated_section['description:ar'] = $new_section['description:ar'];
                        }
                        // check if there is any section updates
                        if (!empty($updated_section)) {
                            //update sections
                            $this->sections->update($updated_section, $existing_section->id);
                        }
                        $existSectionQuestions = ($existing_section->questions)->pluck('id');

                        //compare questions & push updates to array
                        foreach ($new_section['questions'] as $new_question) {
                            if (array_key_exists('id', $new_question)) {
                                //push IDs to array to compare
                                $newSectionQuestions[] = $new_question['id'];
                                $existing_question = $this->questions->find($new_question['id']);
                                $updated_question = [];

                                if ($new_question['title:ar'] != $existing_question->translate('ar')->title) {
                                    $updated_question['title:ar'] = $new_question['title:ar'];
                                }
                                if ($new_question['title:en'] != $existing_question->translate('en')->question_text) {
                                    $updated_question['title:en'] = $new_question['title:en'];
                                }
                                if ($new_question['question:ar'] != $existing_question->translate('ar')->question_text) {
                                    $updated_question['question_text:ar'] = $new_question['question:ar'];
                                }
                                if ($new_question['question:en'] != $existing_question->translate('en')->question_text) {
                                    $updated_question['question_text:en'] = $new_question['question:en'];
                                }
                                if ($new_question['description:en'] != $existing_question->translate('en')->description) {
                                    $updated_question['description:en'] = $new_question['description:en'];
                                }
                                if ($new_question['description:ar'] != $existing_question->translate('ar')->description) {
                                    $updated_question['description:ar'] = $new_question['description:ar'];
                                }
                                if ($new_question['code'] != $existing_question->code) {
                                    $updated_question['code'] = $new_question['code'];
                                }

                                if ($new_question['weight'] != $existing_question->weight) {
                                    $updated_question['weight'] = $new_question['weight'];
                                }
                                // check if there is any questions updates
                                if (!empty($updated_question)) {
                                    //update questions
                                    $this->questions->update($updated_question, $existing_question->id);
                                }

                                $existQuestionEvidences = ($existing_question->evidences)->pluck('id');

                                foreach ($new_question['evidences'] as $new_evidence) {
                                    if (array_key_exists('id', $new_evidence)) {
                                        //push IDs to array to compare
                                        $newQuestionEvidences[] = $new_evidence['id'];
                                        $existing_evidence = $this->evidences->find($new_evidence['id']);
                                        $updated_evidence = [];

                                        if ($new_evidence['name:ar'] != $existing_evidence->translate('ar')->name) {
                                            $updated_evidence['name:ar'] = $new_evidence['name:ar'];
                                        }
                                        if ($new_evidence['name:en'] != $existing_evidence->translate('en')->name) {
                                            $updated_evidence['name:en'] = $new_evidence['name:en'];
                                        }
                                        if ($new_evidence['description:en'] != $existing_evidence->translate('en')->description) {
                                            $updated_evidence['description:en'] = $new_evidence['description:en'];
                                        }
                                        if ($new_evidence['description:ar'] != $existing_evidence->translate('ar')->description) {
                                            $updated_evidence['description:ar'] = $new_evidence['description:ar'];
                                        }
                                        if (!empty($updated_evidence)) {
                                            //update evidence
                                            $this->evidences->update($updated_evidence, $existing_evidence->id);
                                        }
                                    } else {
                                        // $new_evidence['pillar_id'] = $existing_pillar->id;
                                        $new_evidence['evidencable_id'] = $new_question['id'];
                                        $new_evidence['evidencable_type'] = Question::class;
                                        $this->createEvidence($new_evidence);
                                    }
                                }
                            } else {
                                //create new section
                                $this->createSectionQuestions($new_question, $existing_section);
                            }
                        }

                        //compare the exist Evidence with the user input
                        $deletedQuestionEvidences = array_diff($existQuestionEvidences->toArray(), $newQuestionEvidences);
                        //delete the difference
                        foreach ($deletedQuestionEvidences as $deletedQuestionEvidence) {
                            $this->evidences->delete($deletedQuestionEvidence);
                        }

                        //compare the exist question with the user input
                        $deletedQuestions = array_diff($existSectionQuestions->toArray(), $newSectionQuestions);

                        //delete the difference
                        foreach ($deletedQuestions as $deletedQuestion) {
                            $this->questions->delete($deletedQuestion);
                        }
                    } else {
                        //create new pillar
                        $this->createPillarSections($new_section, $existing_pillar);
                    }
                }
                //compare the exist Evidence with the user input
                $deletedEvidences = array_diff($existPillarEvidences->toArray(), $newPillarEvidences);
                //delete the difference
                foreach ($deletedEvidences as $deletedEvidence) {
                    $this->evidences->delete($deletedEvidence);
                }
                //compare the exist section with the user input
                $deletedSections = array_diff($existPillarSections->toArray(), $newPillarSections);
                //delete the difference
                foreach ($deletedSections as $deletedSection) {
                    $this->sections->delete($deletedSection);
                }
            } else {
                //create new pillar
                $this->createAssessmentPillars($new_pillar, $assessment);
            }
        }
        //compare the exist pillars with the user input
        $deletedPillars = array_diff($existAssessmentpillars->toArray(), $newAssessmentPillars);
        //delete the difference
        foreach ($deletedPillars as $deletedPillar) {
            $this->pillars->delete($deletedPillar);
        }

        if ($assessment instanceof Assessment) {
            $serviceIds = $attributes['services'] ?? [];
            $this->syncServices($assessment, $serviceIds);

            return $assessment;
        }


        return $assessment;
    }


    public function getQuestionCode($questionText)
    {
        $questionCode = $questionText;
        if (str_contains($questionCode, ')')) {
            $questionCode = explode(")", $questionCode)[0];
        }

        if (str_contains($questionCode, '(')) {
            $questionCode = explode("(", $questionCode)[1];
        }

        return $questionCode != $questionText ?  strtoupper(trim($questionCode)) : "";
    }



    public function getQuessionCriteriaGrouped($campaign_id, $entity_id, $question, $stage = null)
    {
        $this->stage = $stage;

        $campaignEntity = CampaignEntity::whereEntityId($entity_id)->whereCampaignId($campaign_id)->first();
        $assessment_id = $campaignEntity->campaign->assessment_id;

        if ($campaignEntity->campaign->isOldCampaign()) {
            return [];
        }
        $question_code = $question->code;
        if (is_null($question->code)) {
            $question_code = $this->getQuestionCode($question->question_text);
        }

        $questionCriterias = $this->getQuestionCriteriasNew($question_code, $assessment_id);

        // Get main criteria (those without CRITERIA_INSTEAD)
        $null_Criteria = $questionCriterias->whereNull('criteria_instead')->pluck('id')->toArray();
        $mainCriterias = $this->getCriteriaWithSelection($null_Criteria, $campaign_id, $entity_id, $assessment_id);

        // Get alternative criteria (those with CRITERIA_INSTEAD)
        $instead_wrappers = $questionCriterias->whereNotNull('criteria_instead')->pluck('criteria_instead')->unique()->toArray();
        $alternativeCriterias = $this->getAlternativeCriterias($instead_wrappers, $campaign_id, $entity_id, $assessment_id);

        $sortedCriteria = $mainCriterias;

        if (!collect($mainCriterias)->pluck('no')->contains(null)) {
            $sortedCriteria = [];
            foreach ($mainCriterias as $criteria) {
                $sortedCriteria[substr($criteria['no'], -1)] = $criteria;
            }
        }

        foreach ($alternativeCriterias as $criteria) {
            usort($criteria, function ($a, $b) {
                return $a['no'] <=> $b['no'];
            });
            $sortedCriteria[substr($criteria[0]['no'], -1)] = $criteria;
        }

        $sortedCriteria = collect($sortedCriteria)->sortKeys();

        $final = [];
        foreach ($sortedCriteria as $key => $value) {
            $final[] = $value;
        }
        return $final;
    }

    /**
     * Retrieves criteria by IDs and appends selection status.
     */
    private function getCriteriaWithSelection(array $criteriaIds, $campaign_id, $entity_id, $assessment_id)
    {
        $criteriaCollection = CriteriaAssessment::whereIn('id', $criteriaIds)
            ->whereAssessmentId($assessment_id)
            ->get()
            ->map(fn($item) => $this->appendSelection($item, $campaign_id, $entity_id));

        return CriteriaResource::collection($criteriaCollection)->resolve();
    }

    /**
     * Retrieves alternative criteria grouped by CRITERIA_INSTEAD.
     */
    private function getAlternativeCriterias(array $instead_wrappers, $campaign_id, $entity_id, $assessment_id)
    {
        $alternativeCriterias = [];

        foreach ($instead_wrappers as $wrapper) {
            $criteriaCollection = CriteriaAssessment::where('criteria_instead', $wrapper)
                ->whereAssessmentId($assessment_id)
                ->get()
                ->map(fn($item) => $this->appendSelection($item, $campaign_id, $entity_id));

            $alternativeCriterias[] = CriteriaResource::collection($criteriaCollection)->resolve(); // ✅ Ensures array without "data"
        }

        return $alternativeCriterias;
    }

    /**
     * Appends the 'selected' attribute to a criteria item.
     */
    private function appendSelection($item, $campaign_id, $entity_id)
    {
        $item['selected'] = Rating::whereCampaignId($campaign_id)
            ->whereEntityId($entity_id)
            ->when($this->stage, function ($query) {
                return $query->whereRateType($this->stage);
            })
            ->whereHas('CriteriaRates', fn($q) => $q->where('criteria_code', $item->criteria_cd))
            ->exists();

        return $item;
    }

    public function getQuestionComments($campaign_id, $entity_id, $question_id, $stage = null)
    {
        $rating_ids = Rating::whereCampaignId($campaign_id)->whereEntityId($entity_id)->whereQuestionId($question_id)->pluck('id')->toArray();
        return RatingCommentResource::collection(RatingComment::with('user')->whereIn('rating_id', $rating_ids)->whereHas('rating', function ($query) use ($stage) {
            if ($stage) {
                $query->where('rate_type', $stage);
            }
        })->get());
    }
}
