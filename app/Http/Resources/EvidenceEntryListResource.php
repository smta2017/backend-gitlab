<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvidenceEntryListResource extends JsonResource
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
            'evidence_id' => $this->evidence_id,
            'comment' => $this->comment,
            'assessor_comment' => $this->assessor_comment,
            'need_to_add' => (bool) $this->need_to_add,
            'entity_id' => $this->entity_id,
            'campaign_id' => $this->campaign_id,
            'added_by' => $this->added_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'evidence' => $this->evidence,
            'files' => EvidenceEntryResource::collection($this->evidenceEntryFiles),
        ];
    }
}
