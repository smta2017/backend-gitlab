<?php

namespace App\Factories;

use App\Entities\Rating;
use App\Entities\RatingComment;
use App\Entities\SubmittedCampaigns;
use App\Helpers\DataHelper;
use App\Repositories\RatingRepository;
use App\Factories\RatingFactoryInterface;

/**
 * Class RatingFactory.
 *
 * @package namespace App\Factories;
 */
class RatingFactory implements RatingFactoryInterface
{
	protected $ratings;

	public function __construct(RatingRepository $ratings)
	{
		$this->ratings = $ratings;
	}

	public function create(array $attributes = []): Rating
	{
		$allowedKeys = [
			"question_id",
			"campaign_id",
			"entity_id",
			"score",
			"rate_type",
			'assessor_comment',
			'assessor_comment2',
			'quality_comment',
			'quality_approval',
			'master_assessor_comment',
			'master_assessor_approval',
			'visit_questions',
			'most_views',
			'added_by',
			'comment'
		];
		$args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
		if ($args['rate_type'] > SubmittedCampaigns::FINAL_STAGE) {
			$args['rate_type'] = 1;
		}

		$rating =  $this->ratings->updateOrCreate(['question_id' => $args['question_id'], 'campaign_id' => $args['campaign_id'], 'entity_id' => $args['entity_id'], 'rate_type' => $args['rate_type']], $args);

		if (!empty($args['comment'])) {
				RatingComment::updateOrCreate([
					'rating_id' => $rating->id,
					'user_id' => $args['added_by'],
					'submitted_at' => 0
				], [
					'rating_id' => $rating->id,
					'user_id' => $args['added_by'],
					'comment' => $args['comment'],
				]);
			// }
		}

		return $rating;
	}
}
