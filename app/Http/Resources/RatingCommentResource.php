<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RatingCommentResource extends JsonResource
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
            'user' => [
                'name' => $this->user->first_name . ' ' . $this->user->last_name,
                'role' => $this->user->role->name,
            ],
            'rate_type' => $this->rating->rate_type,
            'comment' => $this->comment,
            'created_at' => Carbon::parse($this->updated_at)->format('Y-m-d H:i')
        ];
    }
}
