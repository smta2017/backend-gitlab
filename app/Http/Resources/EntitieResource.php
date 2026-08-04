<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntitieResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        // return parent::toArray($request);
        // $this->translations[0]['name']= $this->shortname;
        // $this->translations[1]['name']= $this->shortname;
        return [
            // "id" => $this->ENT_ID,
            "code" => $this->ENT_CD,
            // "logo" => $this->LOGO,
            "name_ar" => $this->ENT_NAME_AR,
            "name_en" => $this->ENT_NAME_EN,
            // "address" => $this->address,
            // employees_number=>null,
            // "shortname" => $this->shortname
            "shortname_ar" => $this->ENT_NAME_AR,
            "shortname_en" => $this->ENT_NAME_EN,
            "created_at" => $this->CREATED_ON,
            // onboarding_date
            // include_beneficiary_experience

        ];
    }
}
