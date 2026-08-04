<?php

namespace App\Factories;

use App\Entities\Evidence;
use App\Entities\Evidencefile;
use App\Helpers\DataHelper;
use App\Repositories\EvidencefileRepository;
use App\Repositories\EvidenceRepository;

/**
 * Class EvidencefileFactory.
 *
 * @package namespace App\Factories;
 */
class EvidencefileFactory implements EvidenceFactoryInterface
{
	public function __construct(EvidencefileRepository $evidencefiles)
	{
		$this->evidencefiles = $evidencefiles;
	}

	public function create(array $attributes = []) : Evidencefile
	{
		$allowedKeys = [
			"file_uploaded",
			"evidence_id"
		];
		$args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
		return $this->evidencefiles->create( $args );
	}
}
