<?php

namespace App\Factories;

use App\Entities\Evidence;
use App\Helpers\DataHelper;
use App\Repositories\EvidenceRepository;

/**
 * Class EvidenceFactory.
 *
 * @package namespace App\Factories;
 */
class EvidenceFactory implements EvidenceFactoryInterface
{
	public function __construct(EvidenceRepository $evidences)
	{
		$this->evidences = $evidences;
	}

	public function create(array $attributes = []) : Evidence
	{
		$evidence = $this->evidences->create($attributes);
		return $evidence;
	}
}
