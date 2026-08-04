<?php

namespace App\Factories;

use App\Entities\Pillar;
use App\Entities\Section;
use App\Helpers\DataHelper;
use App\Repositories\SectionRepository;

/**
 * Class SectionFactory.
 *
 * @package namespace App\Factories;
 */
class SectionFactory implements SectionFactoryInterface
{
	public function __construct(SectionRepository $sections)
	{
		$this->sections = $sections;
	}

	public function create(array $attributes = []) : Section
	{
		$allowedKeys = [
			"name:en",
			"name:ar",
			"description:en",
			"description:ar",
			'added_by',
			'pillar_id'
		];
		$args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
		return $this->sections->create( $args );
	}
}
