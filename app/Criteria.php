<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Criteria extends Model
{
    use HasFactory;

    protected $table = "CRITERIA";

    protected $primaryKey = "CRITERIA_ID";

    public $incrementing = false;
    
    public $timestamps = false;

    protected $keyType = 'int';

    protected $fillable = [
        'CRITERIA_ID',
        'ASSESSMENT_TYPE',
        'QUESTION_ID',
        'CRITERIA_CD',
        'CRITERIA_TITLE_AR',
        'CRITERIA_INSTEAD',
        'CRITERIA_TYPE',
        'STATUS',
        'CRITERIA_NO',
        'is_new'
    ];


    public function CriteriaInsteads()
    {
        return $this->hasMany(CriteriaInstead::class, 'criteria_id', 'CRITERIA_ID');
    }

    public function CriteriaLevels()
    {
        return $this->hasMany(CriteriaLevel::class, 'CRITERIA_ID', 'CRITERIA_ID');
    }
}
