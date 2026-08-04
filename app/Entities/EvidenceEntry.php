<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class EvidenceEntry.
 *
 * @package namespace App\Entities;
 */
class EvidenceEntry extends Model implements Transformable
{
    use TransformableTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['evidence_id', 'comment','assessor_comment','need_to_add', 'entity_id', 'campaign_id', 'added_by'];

    /**
     * Get the evidenceEntryFiles for the blog post.
     */
    public function evidenceEntryFiles()
    {
        return $this->hasMany(EvidenceEntryFile::class);
    }

    public function evidence(){
    	return $this->belongsTo(Evidence::class);
    }

	public function campaign(){
		return $this->belongsTo(Campaign::class);
	}

	public function entity(){
		return $this->belongsTo(Entity::class);
	}

}
