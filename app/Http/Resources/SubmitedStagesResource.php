<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmitedStagesResource extends JsonResource
{
    public function toArray($request)
    {
        // return parent::toArray($request);

        return [
            "stage"=> $this->type,
        ];
    }
}

