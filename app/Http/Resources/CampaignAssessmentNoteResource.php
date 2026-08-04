<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignAssessmentNoteResource extends JsonResource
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
            'report_page_number' => $this->report_page_number,
            'targeted_criteria' => $this->targeted_criteria,
            'change_reason' => $this->change_reason,
            'requested_change' => $this->requested_change,
            'document_page_number' => $this->document_page_number,
            'center_response' => $this->center_response,
            'status' => $this->status,
            'supported_documents' => EvidenceEntryResource::collection($this->evidenceFiles),
        ];
    }
}
