<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CriteriaLevelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'criteria_id' => $this->CRITERIA_ID,
            'criteria_cd' => $this->criteria->CRITERIA_CD,
            'level_id' => $this->LEVEL_ID,
            'or_criteria_id' => $this->OR_CRITERIA_ID,
            'criteria_type' => $this->criteria->CRITERIA_TYPE,
            'status' => $this->criteria->STATUS,
            // 'is_deleted' => $this->is_deleted,
        ];
    }
}
