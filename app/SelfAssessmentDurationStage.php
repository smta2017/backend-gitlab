<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SelfAssessmentDurationStage extends Model
{
    use HasFactory;
    protected $fillable = [
        'campaign_id',
        'entity_id',
        'stage',
        'self_assessment_duration',
    ];
}
