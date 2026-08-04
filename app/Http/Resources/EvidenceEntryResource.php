<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvidenceEntryResource extends JsonResource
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
            'id' => $this->id,
            "comment"=> $this->comment,
            "file_uploaded"=> $this->file_uploaded, 
            "file_url"=> $this->file_url,
            "evidence_entry_id" => $this->evidence_entry_id,
            "added_by" => $this->added_by,
            "rate_type" => (int) $this->rate_type,
        ];
    }
}
