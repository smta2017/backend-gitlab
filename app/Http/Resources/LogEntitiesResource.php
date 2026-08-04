<?php

namespace App\Http\Resources;

use App\Entities\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogEntitiesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);
        $res = [
                    "id"=>$this->id,
                    "log_name"=>$this->log_name,
                    "description"=>$this->description,
                    "subject_type"=>$this->subject_type,
                    "event"=>$this->event,
                    "subject_id"=>$this->subject_id,
                    "properties"=>$this->properties,
                    "batch_uuid"=> $this->batch_uuid,
                    "created_at"=> $this->created_at->toDateTimeString(),
                    "updated_at"=> $this->updated_at->toDateTimeString(),
                    "created_by"=> User::find($this->causer_id)->only(['first_name', 'last_name','email'])
        ];

     
        return $res;
    }
}
