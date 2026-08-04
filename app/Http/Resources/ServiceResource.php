<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "id"=> $this->id,
            "name"=> $this->name,
            "description"=> $this->description,
            "type"=> $this->type,
            "unit_id"=> $this->unit->id,
            "is_active" => $this->assessmentServices()->exists() ? false : true,
            "unit_name"=> $this->unit->name,
        ];
    }
}

