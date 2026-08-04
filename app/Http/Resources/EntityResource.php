<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);

        return [
            "id" => $this->id,
            "code" => $this->code,
            "sync_status" => $this->sync_status,
            "code_lookup" => $this->code_lookup,
            "employees_number" => $this->employees_number,
            "onboarding_date" => $this->onboarding_date,
            "include_beneficiary_experience" => $this->include_beneficiary_experience,
            "advisor_id" => $this->advisor_id,
            "entity_coordinator_id" => $this->entity_coordinator_id,
            "added_by" => $this->added_by,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
            // "logo" => $this->logo,
            "last_campaign_info" => $this->last_campaign_info,
            "name" => $this->name,
            "address" => $this->address,
            "shortname" => $this->shortname,
            "entity_coordinator" => $this->entityCoordinator,
            "advisor" => $this->advisor,
            "entity_type_id" => $this->entity_type_id,
            "entity_type" => $this->entityType,
            "translations" => $this->translations
        ];
    }
}
