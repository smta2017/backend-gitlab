<?php

namespace App\Http\Resources;

use App\Criteria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CriteriaResource extends JsonResource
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
            'code' =>$this->criteria_cd,
            'title_ar' =>$this->criteria_title_ar,
            'no' =>$this->criteria_no,
            'selected' => $this->selected,
        ];
    }
}
