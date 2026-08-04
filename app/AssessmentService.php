<?php

namespace App;

use App\Entities\Assessment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentService extends Model
{
    use HasFactory;

    protected $table = 'assessment_services';

    protected $fillable = [
        'assessment_id',
        'service_id',
    ];

    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
    
}
