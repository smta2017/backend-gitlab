<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CriteriaLevel extends Model
{
    use HasFactory;

    protected $table = "CRITERIA_LEVELS";

    protected $primaryKey = "id";

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'QUESTION_CD',
        'CRITERIA_CD',
        'CRITERIA_ID',
        'LEVEL_ID',
        'OR_CRITERIA_ID',
        'CRITERIA_TYPE',
        'STATUS',
        'Or',
        'is_deleted',
    ];

    /**
     * Get the criteria that this level belongs to.
     */
    public function criteria()
    {
        return $this->belongsTo(Criteria::class, 'CRITERIA_ID', 'CRITERIA_ID');
    }
}
