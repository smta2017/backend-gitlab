<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Pillar;
use App\Entities\User;
use App\Enums\DurationUnit;
use App\Enums\RatingType;
use App\Enums\ReportType;
use App\Http\Requests\API\V1\Campaign\AssignEURequest;
use App\Http\Requests\API\V1\Campaign\SaveInductionRequest;
use App\Http\Requests\API\V1\Campaign\SkipAdvisorRequest;
use App\Http\Requests\API\V1\Campaign\SkipStageRequest;
use App\Notifications\ECextendassessment;
use App\Notifications\ECUnassignEU;
use App\Notifications\EUAssignedPillars;
use App\Notifications\EUReminder;
use App\Services\PillarService;
use App\Services\QuestionService;
use Exception;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Services\CampaignService;
use App\Services\UserService;
use App\Services\LogsService;
use  App\Enums\LogType;
use App\Enums\AssessmentType;
use App\Http\Requests\API\V1\Campaign\CreateRequest;
use App\Http\Requests\API\V1\Campaign\AssignEntitiesRequest;
use App\Http\Requests\API\V1\Campaign\AssignAssessorsRequest;
use App\Http\Requests\API\V1\Campaign\ExtendSelfAssessmentRequest;
use App\Helpers\API\Client as ApiClient;
use App\Http\Resources\EntitieListForReportResource;
use App\SelfAssessmentDurationStage;
use App\Services\EntityService;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;


class CampaignController extends Controller
{
    public function __construct(
        private readonly CampaignService $campaignService,
        private readonly PillarService   $pillarService,
        private readonly QuestionService $questionService,
        private readonly LogsService     $logsService,
        private readonly UserService     $userService,
        private readonly EntityService   $entityService
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function index(Request $request): Response|ResponseFactory
    {
        try {
            $campaigns = $this->campaignService->all($request->all());

            /** @var User|null $currentUser */
            $currentUser = auth("api")->user();

            if ($currentUser === null) {
                return ApiClient::respondError(401, __('auth.notauthorized'));
            }

            foreach ($campaigns as $key => $campaign) {

                if ($currentUser->isEntityCoordinator()) {
                    $campaigns[$key]['entities_progress'] = $this->campaignService->getCampaignEntityProgress($campaign);
                }
                $campaigns[$key]['entities'] = $this->campaignService->getsubmittedEntitiesCountInCampaign($campaign) . "/" . $campaign->entities()->count();
            }

            $campaignsArray = $campaigns->toArray();

            if (isset($campaignsArray['data'])) {
                foreach ($campaignsArray['data'] as &$campaignData) {
                    $has_stages = SelfAssessmentDurationStage::where('campaign_id', $campaignData['id'])->exists();
                    if ($has_stages) {
                        $max_stage = SelfAssessmentDurationStage::where('campaign_id', $campaignData['id'])->max('stage');
                        $campaignData['self_assessment_duration'] = SelfAssessmentDurationStage::where('campaign_id', $campaignData['id'])->where('stage', $max_stage)->first()['self_assessment_duration'] ?? 0;
                        $campaignData['self_end_date'] = Carbon::parse($campaignData['start_date'])->setTimezone('Asia/Riyadh')->addDays($campaignData['self_assessment_duration'])->subDay()->format('Y-m-d');
                    }
                }
                unset($campaignData);
            } else {
                foreach ($campaignsArray as &$campaignData) {
                    $has_stages = SelfAssessmentDurationStage::where('campaign_id', $campaignData['id'])->exists();
                    if ($has_stages) {
                        $max_stage = SelfAssessmentDurationStage::where('campaign_id', $campaignData['id'])->max('stage');
                        $campaignData['self_assessment_duration'] = SelfAssessmentDurationStage::where('campaign_id', $campaignData['id'])->where('stage', $max_stage)->first()['self_assessment_duration'] ?? 0;
                        $campaignData['self_end_date'] = Carbon::parse($campaignData['start_date'])->setTimezone('Asia/Riyadh')->addDays($campaignData['self_assessment_duration'])->subDay()->format('Y-m-d');
                    }
                }
                unset($campaignData);
            }
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('campaigns.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.listing.success'), ['campaigns' => $campaignsArray]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param CreateRequest $request
     * @return ResponseFactory|Response|void
     */
    public function store(CreateRequest $request)
    {
        //ApiClient::validateUserCan('create', new Campaign());
        $requestData = $request->all();

        $duplicationCount_en = $this->campaignService->checkCampaignNameExists($requestData['name:en'], 'en');
        $duplicationCount_ar = $this->campaignService->checkCampaignNameExists($requestData['name:ar'], 'ar');

        if ($duplicationCount_ar || $duplicationCount_en) {
            if ($duplicationCount_ar) {
                return ApiClient::respondError(400, __('campaigns.creation.duplications_ar'), ['name:ar' => __('campaigns.creation.duplications_ar')]);
            }

            if ($duplicationCount_en) {
                return ApiClient::respondError(400, __('campaigns.creation.duplications_en'), ['name:en' => __('campaigns.creation.duplications_en')]);
            }
        } else {
            try {
                $campaign = $this->campaignService->create($requestData);
            } catch (Exception $e) {
                return ApiClient::respondError(500, __('campaigns.creation.failed'), $e->getMessage());
            }

            return ApiClient::respondSuccess(__('campaigns.creation.success'), compact('campaign'));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return ResponseFactory|Response
     */
    public function show(int $id): Response|ResponseFactory
    {
        $currentUser = auth('api')->user();
        try {
            $campaign = $this->campaignService->getCampaignWithEntitiesProgress($id, $currentUser);
            $campaignArray = $campaign->toArray();

            if ($campaignArray['submitted']['current_stage'] > 1) {
                $max_stage = SelfAssessmentDurationStage::where('campaign_id', $campaign->id)->max('stage');
                $campaignArray['self_assessment_duration'] = SelfAssessmentDurationStage::where('campaign_id', $campaign->id)->where('stage', $max_stage)->first()['self_assessment_duration'] ?? 0;
                $campaignArray['self_end_date'] = Carbon::parse($campaign->start_date)->setTimezone('Asia/Riyadh')->addDays($campaignArray['self_assessment_duration'])->subDay()->format('Y-m-d');
            }
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('campaigns.view.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.view.success'), ['campaign' => $campaignArray]);
    }

    /**
     * Get entities assigned to this campaign.
     *
     * @param Campaign $campaign
     * @return ResponseFactory|Response
     */
    public function getCampaignEntities(Campaign $campaign): Response|ResponseFactory
    {
        try {
            $currentUser = auth('api')->user();
            $entities = $this->campaignService->getCampaignEntities($campaign, $currentUser);
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('campaigns.entities.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.entities.success'), compact('entities'));
    }

    /**
     * Assign entities to campaign.
     *
     * @param AssignEntitiesRequest $request
     * @param Campaign $campaign
     * @return ResponseFactory|Response
     */
    public function assignCampaignEntities(AssignEntitiesRequest $request, Campaign $campaign): Response|ResponseFactory
    {
        try {
            $is_bulk = false;
            if (isset($request['is_bulk']) && $request['is_bulk']) {
                $entities = $this->campaignService->assignCampaignEntitiesBulk($campaign, $request['entities']);
                $is_bulk = true;
            } else {
                $entities = $this->campaignService->assignCampaignEntities($campaign, $request['entities']);
            }
            $assessment_type = $campaign->assessment->assessment_type;
            $assessment_year = $campaign->assessment->assessment_year;
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('campaigns.assignentities.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.assignentities.success'), compact('entities', 'is_bulk', 'assessment_type', 'assessment_year'));
    }

    /**
     * Assign assessors to campaign.
     *
     * @param AssignAssessorsRequest $request
     * @param Campaign $campaign
     * @return ResponseFactory|Response
     */
    public function assignCampaignAssessors(AssignAssessorsRequest $request, Campaign $campaign): Response|ResponseFactory
    {
        try {

            if (isset($request['assessors'][0]['campaign_id']) && $request['assessors'][0]['campaign_id']) {
                $status = $this->campaignService->assignCampaignAssessorsBulk($request['assessors']);
            } else {
                $status = $this->campaignService->assignCampaignAssessors($campaign, $request['assessors']);
            }
            $entity_name_ar = [];
            $entity_name_en = [];

            foreach ($campaign->entities as $entity) {
                $entity_name_ar[] = $entity->translate('ar')->name;
                $entity_name_en[] = $entity->translate('en')->name;
            }

            $CampaignEntitiesParams = $campaignAssessorsParams = [
                [
                    'parameter_name' => LogType::campaign_id,
                    'parameter_value' => $campaign->id,
                ],
                [
                    'parameter_name' => LogType::campaign_name_en,
                    'parameter_value' => $campaign->translate('en')->name,
                ],
                [
                    'parameter_name' => LogType::campaign_name_ar,
                    'parameter_value' => $campaign->translate('ar')->name,
                ],

            ];
            array_push(
                $CampaignEntitiesParams,
                [
                    'parameter_name' => LogType::entity_name_ar,
                    'parameter_value' => implode(",", $entity_name_ar),
                ],
                [
                    'parameter_name' => LogType::entity_name_en,
                    'parameter_value' => implode(",", $entity_name_en),
                ]
            );

            $this->logsService->create_logs(LogType::actions["create_new_campaign"], $CampaignEntitiesParams);
            $this->logsService->create_logs(LogType::actions["assign_entity_to_campaign"], $CampaignEntitiesParams);


            //============================= LOG ============================
            // foreach ($request['assessors'] as $assessor) {
            //     if ($assessor['assessment_type'] == AssessmentType::DEEP_DIVE) {
            //         $assessor_details = $this->userService->get($assessor['assessor_id']);
            //         $entity_details = $this->entityService->get($assessor['entity_id']);

            //         array_push($campaignAssessorsParams, [
            //                 'parameter_name' => LogType::user_name,
            //                 'parameter_value' => $assessor_details->first_name . " " . $assessor_details->last_name,
            //             ],
            //             [
            //                 'parameter_name' => LogType::entity_id,
            //                 'parameter_value' => $assessor['entity_id'],
            //             ],
            //             [
            //                 'parameter_name' => LogType::entity_name_ar,
            //                 'parameter_value' => $entity_details->translate('ar')->name,
            //             ],
            //             [
            //                 'parameter_name' => LogType::entity_name_en,
            //                 'parameter_value' => $entity_details->translate('en')->name,
            //             ]
            //         );

            //         $pillars_names_en = [];
            //         $pillars_names_ar = [];
            //         // dd($campaignAssessorsParams);

            //         foreach ($assessor['pillars'] as $pillar) {
            //             $pillar_details = $this->pillarService->findOneByID($pillar);
            //             $campaignAssessorsParams[] = [
            //                 'parameter_name' => LogType::pillar_id,
            //                 'parameter_value' => $pillar
            //             ];
            //             $pillars_names_en [] = $pillar_details->translate('en')->name;
            //             $pillars_names_ar [] = $pillar_details->translate('ar')->name;
            //         }
            //         array_push($campaignAssessorsParams, [
            //                 'parameter_name' => LogType::pillar_name_en,
            //                 'parameter_value' => implode(',', $pillars_names_en)
            //             ],
            //             [
            //                 'parameter_name' => LogType::pillar_name_ar,
            //                 'parameter_value' => implode(',', $pillars_names_ar)
            //             ]
            //         );
            //         $this->logsService->create_logs(LogType::actions["assign_campaign_assessor"], $campaignAssessorsParams);
            //     }
            // }

        } catch (Exception $e) {
            return ApiClient::respondError(500, __('campaigns.assignassessors.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.assignassessors.success'), compact('status'));
    }

    /**
     * Remove Entity from Campaign
     * @param Campaign $campaign
     * @param Entity $entity
     * @return ResponseFactory|Response
     */
    public function removeCampaignEntity(Campaign $campaign, Entity $entity): Response|ResponseFactory
    {
        try {
            $status = $this->campaignService->removeCampaignEntity($campaign, $entity);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode(), __('campaigns.deassignentities.failed'), $e->getMessage());
        }

        $log_parameters = [
            [
                'parameter_name' => LogType::campaign_id,
                'parameter_value' => $campaign->id,
            ],
            [
                'parameter_name' => LogType::entity_id,
                'parameter_value' => $entity->id,
            ],
            [
                'parameter_name' => LogType::entity_name_en,
                'parameter_value' => $entity->translate('en')->name,
            ],
            [
                'parameter_name' => LogType::entity_name_ar,
                'parameter_value' => $entity->translate('ar')->name,
            ],
            [
                'parameter_name' => LogType::campaign_name_en,
                'parameter_value' => $campaign->translate('en')->name,
            ],
            [
                'parameter_name' => LogType::campaign_name_ar,
                'parameter_value' => $campaign->translate('ar')->name,
            ]
        ];

        $this->logsService->create_logs(LogType::actions["remove_entity_from_campaign"], $log_parameters);
        return ApiClient::respondSuccess(__('campaigns.deassignentities.success'), compact('status'));
    }

    public function cancelCampaign(Campaign $campaign): Response|ResponseFactory
    {
        try {
            $this->campaignService->cancelCampaign($campaign);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode(), __('campaigns.canceled.failed'), $e->getMessage());
        }

        $log_parameters = [
            [
                'parameter_name' => LogType::campaign_id,
                'parameter_value' => $campaign->id,
            ],
            [
                'parameter_name' => LogType::campaign_name_en,
                'parameter_value' => $campaign->translate('en')->name,
            ],
            [
                'parameter_name' => LogType::campaign_name_ar,
                'parameter_value' => $campaign->translate('ar')->name,
            ]
        ];

        $this->logsService->create_logs(LogType::actions["cancel_campaign"], $log_parameters);
        return ApiClient::respondSuccess(__('campaigns.canceled.success'));
    }

    public function createCampaignEntityAssessmentDuration(Request $request, Campaign $campaign, Entity $entity)
    {
        $current_stage = $campaign->getCampaignStage($entity->id, auth()->user()) + 1;

        if ($current_stage == 2 || $current_stage == 4) {

            $current_stage = ($current_stage == 2) ? 3 : 6;
            SelfAssessmentDurationStage::updateOrCreate(
                [
                    'campaign_id' => $campaign->id,
                    'entity_id' => $entity->id,
                    'stage' => $current_stage,
                ],
                ['self_assessment_duration' => $request->input('self_assessment_duration')]
            );
        }

        return ApiClient::respondSuccess(__('campaigns.extendduration.success'));
    }
    /**
     * Extend self assessment duration to  entity per campaign.
     * @param ExtendSelfAssessmentRequest $request
     * @param Campaign $campaign
     * @param Entity $entity
     * @return ResponseFactory|Response
     */
    public function extendCampaignEntityAssessmentDuration(ExtendSelfAssessmentRequest $request, Campaign $campaign, Entity $entity): Response|ResponseFactory
    {
        try {
            $self_assessment_end_date = $request->input('self_assessment_end_date');
            $requestData = [];
            $requestData['self_assessment_duration'] = $this->campaignService->getSelfAssessmentDurationFromDate($campaign, $self_assessment_end_date);
            $requestData['self_assessment_duration_unit'] = DurationUnit::DAYS;
            $status = $this->campaignService->extendCampaignEntityAssessmentDuration($requestData, $campaign, $entity);
            //send notification to Ec when MA extend Self-Assessment duration
            $entity->entityCoordinator->notify(new ECextendassessment($self_assessment_end_date));

            $action_name = LogType::actions["extend_self_duration"];
            $log_parameters = array(
                array(
                    'parameter_name' => LogType::campaign_id,
                    'parameter_value' => $campaign->id,
                ),
                array(
                    'parameter_name' => LogType::entity_id,
                    'parameter_value' => $entity->id,
                ),
                array(
                    'parameter_name' => LogType::entity_name_en,
                    'parameter_value' => $entity->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::entity_name_ar,
                    'parameter_value' => $entity->translate('ar')->name,
                ),
                array(
                    'parameter_name' => LogType::campaign_name_en,
                    'parameter_value' => $campaign->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::campaign_name_ar,
                    'parameter_value' => $campaign->translate('ar')->name,
                ),
                array(
                    'parameter_name' => LogType::self_assessment_end_date,
                    'parameter_value' => $self_assessment_end_date,
                )
            );
            $this->logsService->create_logs($action_name, $log_parameters);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode(), __('campaigns.extendduration.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.extendduration.success'), compact('status'));
    }

    /**
     * get all pillars for this campaign
     * @param Campaign $campaign
     *
     * @return ResponseFactory|Response
     */
    public function availablePillars(Campaign $campaign): Response|ResponseFactory
    {
        try {
            $entity = null;
            /** @var User|null $currentUser */
            $currentUser = auth('api')->user();
            if ($currentUser === null) {
                return ApiClient::respondError(401, __('auth.notauthorized'));
            }

            if ($currentUser->isEntityCoordinator()) {
                $entity = $currentUser->entity;
            }

            $IDs = $this->pillarService->notAvailablePillars($campaign, $entity->id);
            $pillars = $campaign->assessment->pillars($IDs)->get();
            $assessment = $campaign->assessment;


            return ApiClient::respondSuccess(__('campaigns.pillars.success'), compact('pillars', 'assessment', 'entity'));
        } catch (Exception $e) {
            return ApiClient::respondError(400, __('campaigns.pillars.failed'), $e->getMessage());
        }
    }

    /**
     * get all entity users related to campaign for entity coordinator
     * @param Campaign $campaign
     * @return ResponseFactory|Response
     */
    public function entityUsers(Campaign $campaign): Response|ResponseFactory
    {
        try {
            /** @var User|null $currentUser */
            $currentUser = auth('api')->user();
            if ($currentUser === null) {
                return ApiClient::respondError(401, __('auth.notauthorized'));
            }

            if ($currentUser->isEntityCoordinator()) {
                $entity = $currentUser->entity;

                $allEntityUsers = $campaign->entityUsers($entity->id)->get();
                $entityUsers = [];
                foreach ($allEntityUsers as $entityUser) {
                    $entityUser->progress = $this->questionService->getUserProgress($entityUser->id, $campaign->id, $entity->id);
                    $entityUser->submitted = $campaign->isEntityUserSubmit($entity->id, $entityUser);
                    $entityUsers[] = $entityUser;
                }

                return ApiClient::respondSuccess(__('campaigns.entityusers.success'), compact('entityUsers'));
            }

            return ApiClient::respondError(400, __('campaigns.entityusers.failed'), 'your account role is not Entity Coordinator.');
        } catch (Exception $e) {
            return ApiClient::respondError(400, __('campaigns.entityusers.failed'), $e->getMessage());
        }
    }

    /**
     * Assign entity users to pillars inside campaign
     * @param Campaign $campaign
     * @param AssignEURequest $request
     * @return ResponseFactory|Response
     */
    public function assignEntityUser(Campaign $campaign, AssignEURequest $request): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();
        if ($currentUser === null) {
            return ApiClient::respondError(401, __('auth.notauthorized'));
        }

        if ($currentUser->isEntityCoordinator()) {
            try {
                $entityUsers = $request->input('entityusers');

                $entity = $currentUser->entity;

                foreach ($entityUsers as $user_id => $pillars) {
                    if (is_array($pillars)) {
                        $allPillars = [];
                        foreach ($pillars as $pillar_id) {
                            $attachUser = [
                                'user_id' => $user_id,
                                'entity_id' => $entity->id,
                                'pillar_id' => $pillar_id
                            ];

                            $this->campaignService->assignCampaignEntityUserOrSkipOnDuplicate($campaign, $attachUser);
                            $allPillars[] = Pillar::find($pillar_id);
                        }
                        //send notification to this entity user
                        $entityUser = User::find($user_id);
                        $entityUser->notify(new EUAssignedPillars($campaign, $entity, $allPillars));
                    }
                }

                $allEntityUsers = $campaign->entityUsers($entity->id)->get();
                $entityUsers = [];
                foreach ($allEntityUsers as $entityUser) {
                    $entityUser->progress = $this->questionService->getUserProgress($entityUser->id, $campaign->id, $entity->id);
                    $entityUser->submitted = $campaign->isEntityUserSubmit($entity->id, $entityUser);
                    $entityUsers[] = $entityUser;

                    $log_parameters = [
                        [
                            'parameter_name' => LogType::user_name,
                            'parameter_value' => $entityUser->first_name . " " . $entityUser->last_name,
                        ],
                    ];

                    $this->logsService->create_logs(LogType::actions["assign_user_to_pillar"], $log_parameters);
                }

                return ApiClient::respondSuccess(__('campaigns.entityusers.attach.success'), compact('entityUsers'));
            } catch (Exception $e) {
                return ApiClient::respondError(400, __('campaigns.entityusers.attach.failed'), $e->getMessage());
            }
        } else {
            return ApiClient::respondError(400, __('campaigns.entityusers.attach.failed'), 'your account role is not Entity Coordinator.');
        }
    }

    /**
     * De-assign entity user from campaign pillars
     * @param Campaign $campaign
     * @param AssignEURequest $request
     * @return ResponseFactory|Response
     */
    public function deAssignEntityUser(Campaign $campaign, AssignEURequest $request): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();
        if ($currentUser === null) {
            return ApiClient::respondError(401, __('auth.notauthorized'));
        }

        if ($currentUser->isEntityCoordinator()) {
            try {
                $entityUsers = $request->input('entityusers');

                foreach ($entityUsers as $user_id) {
                    $entityUser = User::find($user_id);
                    $currentPillars = $entityUser->pillars($campaign->id, $currentUser->entity)->get();
                    $entityUser->notify(new ECUnassignEU($campaign, $currentPillars));
                    $deattachUser = [
                        'user_id' => $user_id,
                        'entity_id' => $currentUser->entity->id
                    ];
                    $this->campaignService->deAssignCampaignEntityUser($campaign, $deattachUser);

                    $action_name = LogType::actions["deassign_user_to_pillar"];
                    $log_parameters = array(
                        array(
                            'parameter_name' => LogType::user_name,
                            'parameter_value' => $entityUser->first_name . " " . $entityUser->last_name,
                        ),
                    );
                    $this->logsService->create_logs($action_name, $log_parameters);
                }


                return ApiClient::respondSuccess(__('campaigns.entityusers.deattach.success'), compact('entityUsers'));
            } catch (Exception $e) {
                return ApiClient::respondError(400, __('campaigns.entityusers.deattach.failed'), $e->getMessage());
            }
        } else {
            return ApiClient::respondError(400, __('campaigns.entityusers.deattach.failed'), 'your account role is not Entity Coordinator.');
        }
    }

    /**
     * Send reminder from EC to EU to ask him to do his assessment pillars
     * @param User $user
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function sendReminder(User $user, Request $request): Response|ResponseFactory
    {
        $errors = [];

        $entity = $user->EntityUserEntity->first();
        if (!$entity) {
            $errors[] = trans("campaigns.entityusers.noentity");
            return ApiClient::respondError(400, implode(" - ", $errors));
        }
        $campaign = $entity->activeCampaign->first();

        if (!$campaign) {
            $errors[] = trans("campaigns.entityusers.nocampaign");
            return ApiClient::respondError(400, implode(" - ", $errors));
        }

        if (!empty($errors)) {
            return ApiClient::respondError(400, implode(" - ", $errors));
        }

        //check if the user didn't submit his pillars
        if ($campaign->isEntityUserSubmit($entity->id, $user)) {
            return ApiClient::respondError(400, __('campaigns.entityusers.reminder.submitted'));
        }

        $user->notify(new EUReminder());

        $user_name = $user->first_name . ' ' . $user->last_name;
        $log_parameters = [
            [
                'parameter_name' => LogType::user_id,
                'parameter_value' => $user->id,
            ],
            [
                'parameter_name' => LogType::user_name,
                'parameter_value' => $user_name
            ],
        ];
        $action_name = LogType::actions["send_reminder_to_entity_user"];
        $this->logsService->create_logs($action_name, $log_parameters);

        return ApiClient::respondSuccess(__('campaigns.entityusers.reminder.success'));
    }

    public function skipStage(Campaign $campaign, Entity $entity, SkipStageRequest $request): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();
        if ($currentUser === null) {
            return ApiClient::respondError(401, __('auth.notauthorized'));
        }

        if ($currentUser->isMasterAssessor()) {
            //check if this campaign entity now on stage of advisor assessment
            $currentStage = $campaign->getCampaignStage($entity->id) + 1;
            $reason = $request->input('reason');
            try {
                $this->campaignService->skipStage($campaign, $entity, $reason, $currentStage);

                return ApiClient::respondSuccess(__('campaigns.skipadvisor.success'));
            } catch (Exception $e) {
                return ApiClient::respondError(400, __('campaigns.skipadvisor.failed'), $e->getMessage());
            }
        } else {
            return ApiClient::respondError(400, __('campaigns.skipadvisor.failed'), 'your account role is not Master Assessor.');
        }
    }

    /**
     * Skip advisor from answering the assessment
     * @param Campaign $campaign
     * @param Entity $entity
     * @param SkipAdvisorRequest $request
     * @return ResponseFactory|Response
     */
    public function skipAdvisor(Campaign $campaign, Entity $entity, SkipAdvisorRequest $request): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();
        if ($currentUser === null) {
            return ApiClient::respondError(401, __('auth.notauthorized'));
        }

        if ($currentUser->isMasterAssessor()) {
            //check if this campaign entity now on stage of advisor assessment
            $currentStage = $campaign->getCampaignStage($entity->id) + 1;
            if ($currentStage == RatingType::ADVISOR) {
                $reason = $request->input('reason');
                try {
                    $this->campaignService->skipAdvisor($campaign, $entity, $reason);

                    $action_name = LogType::actions["skipAdvisor"];
                    $log_parameters = array(
                        array(
                            'parameter_name' => LogType::campaign_id,
                            'parameter_value' => $campaign->id,
                        ),
                        array(
                            'parameter_name' => LogType::entity_id,
                            'parameter_value' => $entity->id,
                        ),
                        array(
                            'parameter_name' => LogType::entity_name_en,
                            'parameter_value' => $entity->translate('en')->name,
                        ),
                        array(
                            'parameter_name' => LogType::entity_name_ar,
                            'parameter_value' => $entity->translate('ar')->name,
                        ),
                        array(
                            'parameter_name' => LogType::campaign_name_en,
                            'parameter_value' => $campaign->translate('en')->name,
                        ),
                        array(
                            'parameter_name' => LogType::campaign_name_ar,
                            'parameter_value' => $campaign->translate('ar')->name,
                        )
                    );
                    $this->logsService->create_logs($action_name, $log_parameters);

                    return ApiClient::respondSuccess(__('campaigns.skipadvisor.success'));
                } catch (Exception $e) {
                    return ApiClient::respondError(400, __('campaigns.skipadvisor.failed.error'), $e->getMessage());
                }
            } else {
                return ApiClient::respondError(401, __('campaigns.skipadvisor.failed.stage'));
            }
        } else {
            return ApiClient::respondError(401, __('auth.notauthorized'));
        }
    }

    /**
     * Save induction meeting details
     * @param Campaign $campaign
     * @param Entity $entity
     * @param SaveInductionRequest $request
     * @return ResponseFactory|Response
     */
    public function saveInductionDetails(Campaign $campaign, Entity $entity, SaveInductionRequest $request): Response|ResponseFactory
    {
        try {
            $this->campaignService->saveInductionDetails($campaign, $entity, $request->all());

            $log_parameters = array(
                array(
                    'parameter_name' => LogType::campaign_id,
                    'parameter_value' => $campaign->id,
                ),
                array(
                    'parameter_name' => LogType::entity_id,
                    'parameter_value' => $entity->id,
                ),
                array(
                    'parameter_name' => LogType::entity_name_en,
                    'parameter_value' => $entity->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::entity_name_ar,
                    'parameter_value' => $entity->translate('ar')->name,
                ),
                array(
                    'parameter_name' => LogType::campaign_name_en,
                    'parameter_value' => $campaign->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::campaign_name_ar,
                    'parameter_value' => $campaign->translate('ar')->name,
                )
            );
            $action_name = LogType::actions["create_Induction_meeting"];
            $this->logsService->create_logs($action_name, $log_parameters);

            return ApiClient::respondSuccess(__('campaigns.induction.success'), (object)$request->all());
        } catch (Exception $e) {
            return ApiClient::respondError(400, __('campaigns.induction.failed'), $e->getMessage());
        }
    }

    /**
     * for reports tap get campaigns related to one year based on your role
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function getYearCampaigns(Request $request): Response|ResponseFactory
    {
        $requestData = $request->all();
        $year = $requestData['year'] ?? date('Y', time());

        unset($requestData['year']);

        $filters = [];
        $filters[] = [
            'field' => 'created_at',
            'value' => $year . '-01-01',
            'operator' => '>='
        ];
        $filters[] = [
            'field' => 'created_at',
            'value' => $year . '-12-31',
            'operator' => '<='
        ];

        try {
            $requestData['filters'] = $filters;
            $campaigns = $this->campaignService->all($requestData);
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('campaigns.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('campaigns.listing.success'), compact('campaigns'));
    }

    /**
     * Reports: get entities for specific campaign based on the requested report type
     * @param Campaign $campaign
     * @param $type
     * @return ResponseFactory|Response
     */
    public function getCampaignTypeEntities(Campaign $campaign, $type): Response|ResponseFactory
    {

        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());

        try {
            $entities = $campaign->entities($currentUser)->get();
            if (!empty($type) && $entities !== null) {
                $newEntities = [];
                foreach ($entities as $entity) {
                    $assessment_type = $this->campaignService->getAssessmentType($campaign, $entity);

                    if (
                        ($this->campaignService->isEntityFinishedCampaign($campaign, $entity)) &&
                        (
                            ($type === ReportType::DD_PDF && $assessment_type === AssessmentType::DEEP_DIVE) ||
                            ($type === ReportType::EX_PDF && $assessment_type === AssessmentType::DEEP_DIVE) ||
                            ($type === ReportType::SA_PDF && $assessment_type === AssessmentType::SELF_ASSESSMENT) ||
                            (!in_array($type, [ReportType::DD_PDF, ReportType::SA_PDF, ReportType::EX_PDF], true))
                        )
                    ) {
                        $newEntities[] = new EntitieListForReportResource($entity);
                    }
                }
                $entities = $newEntities;
            }
            return ApiClient::respondSuccess(__('entities.listing.success'), compact('entities'));
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('entities.listing.failed'), $e->getMessage());
        }
    }
}
