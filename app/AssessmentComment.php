<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentComment extends Model
{
    use HasFactory;

    public $fillable = [
        'assessment_id',
        'user_id',
        'entity_id',
        'campaign_id',
        'rate_type',
        'current_capablities',
        'improvement_plan',
        'score',
        'executive_position',
        'next_step',
        'executive_manger_comment',
        'executive_manger_approval',
        'quality_comment',
    ];
}
