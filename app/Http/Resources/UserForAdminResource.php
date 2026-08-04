<?php

namespace App\Http\Resources;

use App\Entities\Entity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Entities\User;

class UserForAdminResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $currentUser */
       $entities = Entity::whereAdvisorId($this->id)->pluck('id')->toArray();
        $data = [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'expertise_segment' => $this->expertise_segment,
            'notes' => $this->notes,
            'email' => $this->email,
            'id_number' => $this->id_number,
            'deleted_at' => $this->deleted_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'role_id' => $this->role_id,
            'entities'=> $entities
        ];


        return $data;
    }
}
