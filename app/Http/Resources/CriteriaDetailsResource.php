<?php

namespace App\Http\Resources;

use App\Criteria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CriteriaDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $criteria_instead = $this->CRITERIA_INSTEAD 
            ? Criteria::where('CRITERIA_INSTEAD', $this->CRITERIA_INSTEAD)
                ->pluck('CRITERIA_ID')
                ->toArray()
            : [];

            $x=0;

        return [
            'id' => $this->CRITERIA_ID,
            'criteria_id' => $this->CRITERIA_ID,
            'assessment_type' => $this->ASSESSMENT_TYPE,
            'question_id' => $this->QUESTION_ID,
            'criteria_cd' => $this->CRITERIA_CD,
            'criteria_title_ar' => $this->CRITERIA_TITLE_AR,
            'criteria_instead' => $criteria_instead,
            'criteria_type' => $this->CRITERIA_TYPE,
            'status' => $this->STATUS,
            'criteria_no' => $this->CRITERIA_NO,
            'is_new' => $this->is_new,
        ];
    }
}
