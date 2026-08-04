<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\EntityTranslation;
use App\Entities\User;
use Exception;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use App\Services\LogsService;
use App\Http\Requests;
use App\Http\Controllers\Controller;
use App\Helpers\API\Client as ApiClient;
use App\Http\Resources\LogEntitiesResource;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class LogsController.
 *
 * @package namespace App\Http\Controllers\API\V1;;
 */
class LogsController extends Controller
{


    /**
     * LogsController constructor.
     *
     * @param LogsService $logsServices
     */
    public function __construct(
        private readonly LogsService $logsServices
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function index(Request $request): Response|ResponseFactory
    {
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());

        if (!$currentUser->isAdmin()) {
            return ApiClient::respondError('UNAUTHORIZED', trans('auth.notauthorized'));
        }

        try {
            // $entity  = $request->entity ;
            // $this->repository->pushCriteria(app('Prettus\Repository\Criteria\RequestCriteria'));
            $logs = $this->logsServices->all($request->all());
        } catch (Exception $e) {

            return ApiClient::respondError(500, __('logs.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('logs.listing.success'), compact('logs'));
    }

    /**
     * get full list of actions
     * @return ResponseFactory|Response
     */
    public function actions(): Response|ResponseFactory
    {
        try {
            $actions = $this->logsServices->getAllActions();
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('logs.listing.actions'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('logs.listing.actions'), compact('actions'));
    }

    public function showEntityLog($id)
    {

        $entitylogs = Activity::where('subject_type', Entity::class)->where('subject_id', $id)->orderByDesc('id')->get();
        $enitiesChanges = LogEntitiesResource::collection($entitylogs);

        // foreach ($entitylogs as $entitylog) {
        //     $newEntLog = [];

        //     $entityTranslationIds = EntityTranslation::whereEntityId($entitylog->subject_id)->pluck('id');
        //     $entityTranslationlogs = Activity::where('subject_type', EntityTranslation::class)
        //         ->whereTime('created_at', $entitylog->created_at)
        //         ->whereDate('created_at', $entitylog->created_at)
        //         ->whereIn('subject_id', $entityTranslationIds)
        //         ->get();
        //     $newEntLog2 = [];
        //     $entitylog['created_by'] = User::find($entitylog->causer_id);
        //     $newEntLog[] =  new LogEntitiesResource($entitylog);
        //     // foreach ($entityTranslationlogs as $entityTranslationlog) {
        //     //     $newEntLog[] = new LogEntitiesResource($entityTranslationlog);
        //     // }

        //     // // $newEntLog[] = $newEntLog2;            

        //     $enitiesChanges[] = $newEntLog;
        // }



        // $collection = LogEntitiesResource::collection($enitiesChanges);
        return ApiClient::respondSuccess(__('logs.listing.actions'), compact('enitiesChanges'));

        return $collection->sortBy('id');
    }

    public function campaignFlowLogs($campaign_id, $entity_id)
    {
        $campaign = Campaign::find($campaign_id);
        $stages = Campaign::STAGES;
        if ($campaign && $campaign->isOldCampaign()) {
            $stages = Campaign::OLD_STAGES;
        }

        $campaignFlowLogs = Activity::where('subject_type', Campaign::class)
            ->where('subject_id', $campaign_id)
            ->where('properties->attributes->entity_id', $entity_id)
            ->get();

        $campaignFlowLogs->transform(function ($log) use ($stages) {
            $properties = $log->properties;
            if ($properties instanceof \Illuminate\Support\Collection) {
                $properties = $properties->toArray();
            }

            if (is_array($properties)) {
                // Handle nested attributes: properties['attributes']['stage']
                if (isset($properties['attributes']['stage'])) {
                    $stageValue = $properties['attributes']['stage'];
                    if (!is_null($stageValue)) {
                        $stageName = null;
                        foreach ($stages as $s) {
                            if (isset($s['stage']) && !is_null($s['stage']) && (string)$s['stage'] === (string)$stageValue) {
                                $stageName = $s['name'];
                                break;
                            }
                        }
                        if ($stageName !== null) {
                            $properties['attributes']['stage'] = $stageName;
                            $log->properties = $properties;
                        }
                    }
                }

                // Handle flat properties: properties['stage']
                if (isset($properties['stage'])) {
                    $stageValue = $properties['stage'];
                    if (!is_null($stageValue)) {
                        $stageName = null;
                        foreach ($stages as $s) {
                            if (isset($s['stage']) && !is_null($s['stage']) && (string)$s['stage'] === (string)$stageValue) {
                                $stageName = $s['name'];
                                break;
                            }
                        }
                        if ($stageName !== null) {
                            $properties['stage'] = $stageName;
                            $log->properties = $properties;
                        }
                    }
                }
            }

            return $log;
        });

        return $campaignFlowLogs;
    }

    public function entitiesLogs()
    {

        $entitylogs = Activity::whereIn('subject_type', [Entity::class])->get();

        $enitiesChanges = [];
        foreach ($entitylogs as $entitylog) {
            $newEntLog = [];
            $entityTranslationIds = EntityTranslation::whereEntityId($entitylog->subject_id)->pluck('id');
            $entityTranslationlogs = Activity::where('subject_type', EntityTranslation::class)->whereTime('created_at', $entitylog->created_at)->whereDate('created_at', $entitylog->created_at)->whereIn('subject_id', $entityTranslationIds)->get();
            foreach ($entityTranslationlogs as $entityTranslationlog) {
                $newEntLog[] = $entityTranslationlog;
            }
            $newEntLog[] = $entitylog;
            $enitiesChanges[] = $newEntLog;
        }

        // $finalRes = [];
        // foreach ($enitiesChanges as $entityGroup) {
        //     $entityNode = [];
        //     foreach ($entityGroup as $entityGroup) {
        //         if ($entityGroup['subject_type'] == "App\\Entities\\Entity") {
        //             $entityNode['id'] = $entityGroup->subject_id;
        //         }
        //         // $entityNode['id'] = $entityGroup->id;
        //         $entityNode["event"] = $entityGroup->event;
        //         if ($entityGroup['subject_type'] == "App\\Entities\\EntityTranslation") {
        //             $entityNode["properties_" . $entityGroup->properties['old']['locale']] = $entityGroup->properties;
        //         } else {
        //             $entityNode["properties"] = $entityGroup->properties;
        //         }
        //     }
        //     $finalRes[] = $entityNode;
        // }




        // $collection = LogEntitiesResource::collection($enitiesChanges);
        return ApiClient::respondSuccess(__('logs.listing.actions'), compact('enitiesChanges'));
        // return $finalRes;

    }
}
