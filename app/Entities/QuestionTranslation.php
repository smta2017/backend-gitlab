<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class QuestionTranslation.
 *
 * @package namespace App\Entities;
 */
class QuestionTranslation extends Model implements Transformable
{
	use TransformableTrait;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['title', 'question_text','description','current2','current3','current4','current5','future3','future4','future5','future6'];

	public $timestamps = false;

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'current2','current3','current4','current5','future3','future4','future5','future6'
    ];
}
