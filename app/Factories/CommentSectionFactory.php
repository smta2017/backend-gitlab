<?php

namespace App\Factories;

use App\Entities\CommentSection;
use App\Entities\Rating;
use App\Helpers\DataHelper;
use App\Repositories\CommentSectionRepository;

/**
 * Class CommentSectionFactory.
 *
 * @package namespace App\Factories;
 */
class CommentSectionFactory implements CommentSectionFactoryInterface
{
	public function __construct(CommentSectionRepository $comments)
	{
		$this->comments = $comments;
	}

	public function create(array $attributes = []) : CommentSection
	{
		$allowedKeys = ['section_id', 'user_id', 'improvement_plan','analysis_comment', 'skip_advisor_reason', 'entity_id', 'campaign_id', 'rate_type'];

		$args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);

		return $this->comments->updateOrCreate(
			[
			    'section_id' => $args['section_id'],
                'campaign_id' => $args['campaign_id'],
                'entity_id' => $args['entity_id'],
                'rate_type' => $args['rate_type']
            ]
			, $args );
	}
}
