<?php

namespace App\Services;

use App\Factories\EntityFactoryInterface;
use App\Notifications\EntityDelete;
use App\Repositories\CampaignRepository;
use App\Repositories\EntityRepository;
use App\Helpers\DataHelper;
use App\Entities\Entity;
use App\Entities\User;
use App\EntitiesLookup;
use App\Repositories\EntityTranslationRepository;
use App\Services\LogsService;
use  App\Enums\LogType;
use App\Http\Resources\EntityResource;
use Illuminate\Support\Facades\App;
use Log;
use Spatie\Activitylog\Models\Activity;

class EntityService
{
    public $entityFactory;
    public $entities;
    public $campaigns;
    public $entityTranslations;
    public $logsService;

    public function __construct(EntityFactoryInterface $entityFactory, EntityRepository $entities, CampaignRepository $campaigns, EntityTranslationRepository $entityTranslations, LogsService $logsService)
    {
        $this->entityFactory = $entityFactory;
        $this->entities = $entities;
        $this->campaigns = $campaigns;
        $this->entityTranslations = $entityTranslations;
        $this->logsService = $logsService;
    }

    public function create(array $attributes, User $entityCoordinator = NULL): Entity
    {
        $entity = new Entity();
        if ($entityCoordinator) {
            $attributes['entity_coordinator_id'] = $entityCoordinator->id;
        }
        $translatableKeys = DataHelper::getTranslatableFieldsVariations($entity->translatedAttributes, config('translatable.locales'));
        $allowedAttr = array_merge($translatableKeys, $entity->getFillable());
        $entityArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);

        try {
            $entity = $this->entityFactory->create($entityArgs);
        } catch (\Exception $e) {
            Log::error($e);
        }

        return $entity;
    }

    public function edit(array $attributes, int $entityId, User $entityCoordinator = NULL, User $currentUser = null): Entity
    {
        $entity = new Entity();

        if ($entityCoordinator) {
            $attributes['entity_coordinator_id'] = $entityCoordinator->id;
        }
        $translatableKeys = DataHelper::getTranslatableFieldsVariations($entity->translatedAttributes, config('translatable.locales'));
        $allowedAttr = array_merge($translatableKeys, $entity->getFillable());
        $entityArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);

        if ($currentUser->isEntityCoordinator()) {
            unset($entityArgs['name:en'], $entityArgs['name:ar']);
        }

        try {
            // activity()->disableLogging();
            $entity = $this->entities->update($entityArgs, $entityId);
            // activity()->enableLogging();
        } catch (\Exception $e) {
            Log::error($e);
        }
        return $entity;
    }

    public function softDelete(int $id): bool
    {
        $isDeleted = false;
        try {
            $entity = $this->entities->with('entityCoordinator')->find($id);
            if ($entity) {
                if ($entity->entitycoordinator) {
                    $entityUsers = $entity->users;
                    $entity->entitycoordinator->notify(new EntityDelete());
                    if ($entityUsers) {
                        foreach ($entityUsers as $entityUser) {
                            $entityUser->notify(new EntityDelete());
                            $entityUser->update(['email' => $entityUser->email . '_deleted_' . time(), 'id_number' => null]);
                            $entityUser->delete();
                        }
                    }

                    $entity->entitycoordinator->update(['email' => $entity->entitycoordinator->email . '_deleted_' . time(), 'id_number' => null]);
                    $entity->entitycoordinator->delete();
                }
                $entity->update(['code' => $entity->code . '_deleted_' . time(), 'name:ar' => $entity->translate('ar')->name . '_deleted_' . time(), 'name:en' => $entity->translate('en')->name . '_deleted_' . time()]);
                $entity->delete();
            }
            $isDeleted = true;
        } catch (\Exception $e) {
            throw $e;
        }
        return $isDeleted;
    }

    public function all(array $params, User $currentUser = null)
    {
        $perPage = $params['per_page'] ?? 10;
        $paginate = $params['paginate'] ?? true;
        $filters = $params['filters'] ?? [];
        $search = $params['search'] ?? [];
        $created_at = $params['created_at'] ?? [];
        $onboarding_date = $params['onboarding_date'] ?? [];
        $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';
        $sync_status = $params['sync_status'] ?? '';

        $withLastCampaign = $params['with_last_campaignt'] ?? false;

        $query = Entity::with(['entityCoordinator', 'advisor']);

        if (!empty($currentUser)) {
            if ($currentUser->isEntityCoordinator()) {
                $query->whereEntityCoordinatorId($currentUser->id);
            } else if ($currentUser->isAdvisor()) {
                $query->whereAdvisorId($currentUser->id);
            }
        }

        if ($sync_status) {
            $query->whereSyncStatus($sync_status);
        }

        if (!empty($search)) {
            $query = $query->filter(['search' => $search]);
        } 
        
        if (!empty($created_at)) {
            $query = $query->whereDate('created_at' ,'>=', $created_at);
        }
        
        if (!empty($onboarding_date)) {
            $query = $query->whereDate('onboarding_date', '>=', $onboarding_date);
        }
       

        /*if(!empty($sortBy) && !empty($sort)){
		    $query = $query->OrderByTranslation($query, "", $sortBy, $sort);
	    }*/

        if (!empty($sortBy) && !empty($sort)) {
            if (in_array($sortBy, (new Entity())->getTranslatedAttributes(), true)) {
                $query->orderByTranslation($query, "", $sortBy, $sort);
            } else {
                $query->orderBy($sortBy, $sort);
            }
        }

        if ($paginate === true || $paginate === "true") {
            $collection = $query->paginate($perPage);
        } else {
            $collection = $query->get();
        }

        if ($withLastCampaign) {
            $data = $this->withLastCampaignScores($collection);
            $collection = $collection->toArray();
            $collection['data'] = EntityResource::collection($data);
        } else {
            $data = EntityResource::collection($collection);
            $collection = $collection->toArray();
            $collection['data'] = $data;
        }



        return $collection;
    }

    public function getVerifyEntities()
    {
        $entities = Entity::pluck('code');
        return EntitiesLookup::where('DELETED_FLG', 0)->whereNotIn('ENT_CD', $entities)->get();
    }

    public function getAvailableEntities($params)
    {
        if (!empty($params['campaign_id'])) {

            $perPage = $params['per_page'] ?? 10;
            $paginate = $params['paginate'] ?? true;
            $filters = $params['filters'] ?? [];
            $search = $params['search'] ?? '';
            $created_at = $params['created_at'] ?? [];
            $onboarding_date = $params['onboarding_date'] ?? [];
            $sync_status = $params['sync_status'] ?? '';
            $sortBy = $params['sort_by'] ?? 'id';
            $sort = $params['sort'] ?? 'desc';
            $withLastCampaign = false;

            if (array_key_exists("with_last_campaignt", $params)) {
                if ((is_string($params['with_last_campaignt']) && $params['with_last_campaignt'] == "true") || (is_bool($params['with_last_campaignt']) && $params['with_last_campaignt'] == true)) {
                    $withLastCampaign = true;
                }
            }

            $campaign = $this->campaigns->find($params['campaign_id']);
            if ($campaign) {
                $start_date = $campaign->start_date;
                $end_date = $campaign->end_date;

                $entitiesIDs = $this->entities->getAvailableEntitiesIDs($campaign->id, $start_date);
                $entitiesIDs_final = [];
                if ($entitiesIDs->count()) {
                    foreach ($entitiesIDs->get() as $entity) {
                        $entitiesIDs_final[] = $entity->entity_id;
                    }
                }

                $query = $this->entities->with(['entityCoordinator', 'advisor']);

                $query = $query->findWhereNotInIDs($entitiesIDs_final)->has('entityCoordinator');

                // if (!empty($filters)) {
                //     $query = $query->filter($filters);
                // }

                if (!empty($search)) {
                    $query = $query->filter(['search' => $search]);
                } 
                if ($sync_status) {
                    $query->whereSyncStatus($sync_status);
                }
                
                if (!empty($created_at)) {
                    $query = $query->whereDate('created_at' ,'>=', $created_at);
                }
                
                if (!empty($onboarding_date)) {
                    $query = $query->whereDate('onboarding_date', '>=', $onboarding_date);
                }

                if (!empty($sortBy) && !empty($sort)) {
                    $query = $query->OrderByTranslation("", $sortBy, $sort);
                }

                // if (!empty($search)) {
                //     $query =  $query->where('code', $search)->orWhere('id', $search)
                //         ->orWhereHas('translations', function ($subQuery) use ($search) {
                //             $subQuery->where('name', 'LIKE', "%{$search}%")
                //                 ->where('locale', App::getLocale());
                //         });
                // }

                if ((is_string($paginate) && $paginate == "true") || (is_bool($paginate) && $paginate == true)) {
                    $collection = $query->paginate($perPage);
                } else {
                    $collection = $query->all();
                }

                if ($withLastCampaign) {
                    $data = $this->withLastCampaignScores($collection);
                    $collection = $collection->toArray();
                    $collection['data'] = EntityResource::collection($data);
                } else {
                    $data = EntityResource::collection($collection);
                    $collection = $collection->toArray();
                    $collection['data'] = $data;
                }

                return $collection;
            } else {
                throw new \Exception("Not valid campaign ID!");
            }
        } else {
            throw new \Exception("Please provide campaign ID!");
        }
    }

    public function withLastCampaignScores($campaigns)
    {
        $data = $campaigns->transform(function ($item, $key) {
            return $item->append('last_campaign_info');
        });

        return $data;
    }

    public function get(int $id)
    {

        return $this->entities->with('trainings')->with("entityCoordinator")->with("advisor")->find($id);
    }

    public function getWithTrashed(int $id)
    {
        return $this->entities->withTrashed()->find($id);
    }

    public function adjustEntityName(Entity $entity): Entity
    {
        if (strstr($entity->name, '_deleted_')) {
            $name_array = explode("_deleted_", $entity->name);
            $name_array[1] = '_deleted_' . $name_array[1];
            $entity->name = str_replace($name_array[1], "", $entity->name);
            $entity->translations[0]->name = str_replace($name_array[1], "", $entity->translations[0]->name);
            $entity->translations[1]->name = str_replace($name_array[1], "", $entity->translations[1]->name);
        }

        return $entity;
    }

    public function checkEntityNameExists(string $name, string $locale = '', array $except = array())
    {
        return $this->entityTranslations->checkEntityNameExists($name, $locale, $except)->count() > 0;
    }

    public function getEntityLogo(Entity $entity)
    {
        $logo = $entity->logo;
        if (empty($logo)) {
            $logo = strtoupper($entity->code) . ".png";
        }
        return $logo;
    }

    public function deleteEntityCoordinator($id)
    {
        //  try {
        $this->entities->update(["entity_coordinator_id" => null], $id);
        // } catch (\Exception $e) {
        //  Log::error($e);
        //}
    }
    public function deleteEntityAdvisor($user)
    {
        return $this->entities->deAssignAdvisorFromAllEntities($user->id);
    }
}
