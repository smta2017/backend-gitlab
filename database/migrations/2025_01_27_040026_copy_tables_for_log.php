<?php

use App\Entities\Entity;
use App\Entities\EntityTranslation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        $old_data = Entity::all();

        foreach ($old_data as $entity) {

            $entityCoordinator = $entity->entityCoordinator;

            // Log Full Entity old and new


            $attributes =  $entity->getOriginal();
            if ($entity && $entity->entityCoordinator) {
                $attributes = array_merge($entityCoordinator->getOriginal(), $entity->getOriginal());
            }

            if ($entity && $entity->advisor) {
                $advisor_attr = $entity->advisor->getOriginal();

                $advisor_attr['advisor_id'] = ($advisor_attr && isset($advisor_attr['id']))?$advisor_attr['id']:'';
                
                $advisor_attr['advisor_first_name'] = ($advisor_attr && isset($advisor_attr['first_name']))?$advisor_attr['first_name']:'';
                unset($advisor_attr['first_name']);

                $advisor_attr['advisor_last_name'] =  ($advisor_attr && isset($advisor_attr['last_name']))?$advisor_attr['last_name']:'';
                unset($advisor_attr['last_name']);
                
                $advisor_attr['advisor_email'] =  ($advisor_attr && isset($advisor_attr['email']))?$advisor_attr['email']:'';
                unset($advisor_attr['email']);

                $attributes = array_merge($advisor_attr, $attributes);
            }else{
                $attributes['advisor_id'] = '';
                $attributes['advisor_first_name'] = '';
                $attributes['advisor_last_name'] = '';
                $attributes['advisor_email'] = '';
            }

            $attributes['sync_status']="";

            $attributes['name_ar'] = $entity['name:ar'];
            $attributes['name_en'] = $entity['name:en'];

            $attributes['address_ar'] = $entity['address:ar'];
            $attributes['address_en'] = $entity['address:en'];

            $attributes['shortname_ar'] = $entity['shortname:ar'];
            $attributes['shortname_en'] = $entity['shortname:en'];

            $filteredAttributes = Arr::only($attributes, Entity::logColumns());

            activity()
                ->causedBy(auth()->user())
                ->performedOn($entity)
                ->withProperties([
                    'attributes' => $filteredAttributes,
                ])
                ->log('created');
        }

        \DB::select('update activity_log set causer_type="App\\\Entities\\\User" , causer_id=549');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}
};
