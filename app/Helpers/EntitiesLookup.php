<?php

namespace App\Helpers;

use App\CampaignEntity;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\EntityTranslation;
use App\EntitiesLookup as AppEntitiesLookup;
use App\Enums\AssessmentType;
use App\Enums\ReportType;
use App\Services\CampaignService;
use Illuminate\Support\Facades\DB;

/**
 * Class EntitiesLookup.
 *
 * @package namespace App\Helpers;
 */
class EntitiesLookup
{

    public  $status = '';

    public function __construct(private readonly CampaignService $campaignService) {}


    public  function syncStatus()
    {

        $entities = Entity::get();

        foreach ($entities as $entity) {

            if ($entity->id==6) {
                $x=0;
            }

            $old_entity_attr = $entity->getOriginal();
            $old_entity_attr['name_ar'] = $entity['name:ar'];
            $old_entity_attr['name_en'] = $entity['name:en'];

            $old_entity_attr['address_ar'] = $entity['address:ar'];
            $old_entity_attr['address_en'] = $entity['address:en'];

            $old_entity_attr['shortname_ar'] = $entity['shortname:ar'];
            $old_entity_attr['shortname_en'] = $entity['shortname:en'];


            // Get the lookup record by code
            $lookup = AppEntitiesLookup::where('ENT_CD', $entity->code)->first();

            if ($lookup) {
                // Check if DELETED_FLG is 1
                if ($lookup->DELETED_FLG == 1) {
                    $this->updateEntityStatus([$entity->id], 'red');
                } elseif (strcasecmp($entity->code, $lookup->ENT_CD) === 0) {
                    $this->updateEntityStatus([$entity->id], 'green');
                    // Update the entity with the lookup data
                    $this->updateEntityData($lookup, $entity);
                }
            } else {
                $entity_name = $entity->translations->where('locale', 'ar')->pluck('name')->first();
                $lookup_by_name = AppEntitiesLookup::where('ENT_NAME_AR', $entity_name)->first();

                if ($lookup_by_name) {
                    $checkEntity = Entity::whereNot('id', $entity->id)->whereCode($lookup_by_name->ENT_CD)->get();

                    if ($checkEntity->isEmpty()) {
                        Entity::where('id', $entity->id)->update([
                            'code' => $lookup_by_name->ENT_CD,
                        ]);
                        $this->updateEntityData($lookup_by_name, $entity);
                        $this->updateEntityStatus([$entity->id], 'green');
                    } else {
                        $ids = array_merge($checkEntity->pluck('id')->toArray(), [$entity->id]);

                        $latest_entity = $this->checkLastDate($ids);

                        $orang_ids = array_filter($ids, fn($id) => $id !== $latest_entity);
                        $this->updateOrangeStatus($orang_ids);

                        if ($latest_entity) {
                            $this->updateGreen($latest_entity, $lookup_by_name);
                            $this->updateEntityData($lookup_by_name, Entity::find($latest_entity));
                        }
                    }
                    // $this->status  = 'orange'; // Code dublicated
                    // $this->status  = 'yellow'; // Name matches, code does not
                } else {
                    // $this->status  = 'gray'; // Code not found in lookup
                    $this->updateEntityStatus([$entity->id], 'gray');
                }
            }

            $new_entity = Entity::find($entity->id);
            $new_entity_attr = $new_entity->getChanges();
            if ($new_entity['name:ar'] != $old_entity_attr['name_ar']) {
                $new_entity_attr['name_ar'] = $new_entity['name:ar'];
            }
            if ($new_entity['name:en'] != $old_entity_attr['name_en']) {
                $new_entity_attr['name_en'] = $new_entity['name:en'];
            }
            if ($new_entity['address:en'] != $old_entity_attr['address_en']) {
                $new_entity_attr['address_en'] = $new_entity['address:en'];
            }
            if ($new_entity['address:ar'] != $old_entity_attr['address_ar']) {
                $new_entity_attr['address_ar'] = $new_entity['address:ar'];
            }
            if ($new_entity['shortname:en'] != $old_entity_attr['shortname_en']) {
                $new_entity_attr['shortname_en'] = $new_entity['shortname:en'];
            }
            if ($new_entity['shortname:ar'] != $old_entity_attr['shortname_ar']) {
                $new_entity_attr['shortname_ar'] = $new_entity['shortname:ar'];
            }
            if ($new_entity['sync_status'] != $old_entity_attr['sync_status']) {
                $new_entity_attr['sync_status'] = $new_entity['sync_status'];
            }


            $filteredOld = array_intersect_key($old_entity_attr, $new_entity_attr);

            if (!empty($new_entity_attr)) {
                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($entity)
                    ->withProperties([
                        'old' => $filteredOld,
                        'attributes' => $new_entity_attr,
                    ])
                    ->log('sync');
            }
        }

        return true;
    }

    public function updateGreen($latest_entity, $lookup_by_name)
    {
        $entity = Entity::find($latest_entity);
        $old = $entity->getOriginal();



        $entity->update([
            'code' => $lookup_by_name->ENT_CD,
            'sync_status' => 'green'
        ]);

        $new = $entity->getChanges();
    }


    public function updateOrangeStatus($entity_id = [])
    {
        $entities = Entity::whereIn('id', $entity_id)->get();

        foreach ($entities as $entity) {
            $code = $entity->code;
            if (preg_match('/_duplicate$/', $code)) {
                $code = preg_replace('/(_duplicate)+$/', '_duplicate', $code);
            } else {
                $code .= '_duplicate';
            }
            $entity->update([
                'code' => $code,
                'sync_status' => 'orange',
            ]);
        }
    }

    public function updateEntityStatus($entity_id = [], $status)
    {
        $entities = Entity::whereIn('id', $entity_id)->get();

        foreach ($entities as $entity) {
            $entity->update([
                'sync_status' => $status,
            ]);
        }
    }


    public function updateEntityData($lookup, $entity)
    {
        $entityTranslation_ar = EntityTranslation::whereLocale('ar')->where('entity_id', $entity->id)->first();
        $entityTranslation_en = EntityTranslation::whereLocale('en')->where('entity_id', $entity->id)->first();

        $entityTranslation_ar->name = $lookup->ENT_NAME_AR;
        $entityTranslation_en->name = $lookup->ENT_NAME_EN;
        $entity->logo = 'data:image/png;base64,' . base64_encode($lookup->LOGO);
        // 'logo' => 'data:image/png;base64,' . base64_encode($lookup->LOGO),

        if ($entityTranslation_ar->isDirty('name') || $entityTranslation_en->isDirty('name') || $entity->isDirty('logo')) {
            $entity->updated_at = now();
            $entity->save();
        }

        $entityTranslation_ar->save();
        $entityTranslation_en->save();

        // if ($entity->isDirty(['logo'])) {
        // $entity->update([
        //     'updated_at'=> '2025-01-29 30:33:40'
        // ]);
        // }
    }



    public function checkLastDate($duplicated_entities_id)
    {

        $entity_dates = [];

        foreach ($duplicated_entities_id as $entity_id) {

            $data = CampaignEntity::where('entity_id', $entity_id)
                ->where('assessment_type', 2)
                ->whereNotNull('finished_at')
                ->pluck('campaign_id');

            $last_campaign = Campaign::whereIn('id', $data)->orderByDesc('created_at')->first();

            if ($last_campaign) {
                $entity_dates[] = [
                    'entity_id' => $entity_id,
                    'last_campaign_date' => $last_campaign->created_at->format('Y-m-d')
                ];
            }
        }


        // Find the entry with the maximum last_campaign_date
        $max_date_entry = collect($entity_dates)->sortByDesc('last_campaign_date')->first();
        $entity_id_with_max_date = '';
        if ($max_date_entry) {
            $entity_id_with_max_date = $max_date_entry['entity_id'];
            // $max_last_campaign_date = $max_date_entry['last_campaign_date'];
        }


        return $entity_id_with_max_date;
    }
}
