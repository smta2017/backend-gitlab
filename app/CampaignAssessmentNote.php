<?php

namespace App;

use App\Entities\EvidenceEntryFile;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CampaignAssessmentNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_assessment_id',
        'report_page_number',
        'targeted_criteria',
        'change_reason',
        'requested_change',
        'document_page_number',
        'center_response',
        'status',
    ];

    public function campaignAssessment(): BelongsTo
    {
        return $this->belongsTo(CampaignAssessment::class);
    }

    public function evidenceFiles() : BelongsToMany
    {
        return $this->belongsToMany(EvidenceEntryFile::class, 'campaign_assessment_note_evidence_files')
            ->withTimestamps();
    }
}
