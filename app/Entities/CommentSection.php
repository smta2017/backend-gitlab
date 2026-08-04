<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class CommentSection.
 *
 * @package namespace App\Entities;
 */
class CommentSection extends Model implements Transformable
{
    use TransformableTrait;

	protected $table = 'comment_section';

	/**
     * The attributes that are mass assignable.test
     *
     * @var array
     */
    protected $fillable = ['section_id', 'user_id', 'improvement_plan','analysis_comment', 'skip_advisor_reason', 'entity_id', 'campaign_id', 'rate_type'];

}
