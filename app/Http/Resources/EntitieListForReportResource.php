<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntitieListForReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {


        return [
            'added_by' => $this->added_by,
            'address' => $this->address,
            'advisor_id' => $this->advisor_id,
            'code' => $this->code,
            'code_lookup' => $this->code_lookup,
            'created_at' => $this->created_at,
            'employees_number' => $this->employees_number,
            'entity_coordinator_id' => $this->entity_coordinator_id,
            'id' => $this->id,
            'include_beneficiary_experience' => $this->include_beneficiary_experience,
            'logo' => $this->logo,
            'name' => $this->name,
            'onboarding_date' => $this->onboarding_date,
            'pivot'=> $this->pivo,
            'shortname' => $this->shortname,
            'sync_status' => $this->sync_status,
            'translations' =>   $this->translations,
            'updated_at' => $this->updated_at,
        ];
    }
}
