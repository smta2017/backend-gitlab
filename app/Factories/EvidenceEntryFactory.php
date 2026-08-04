<?php

namespace App\Factories;

use App\Entities\EvidenceEntry;
use App\Helpers\DataHelper;
use App\Repositories\EvidenceEntryRepository;

/**
 * Class EvidenceEntryFactory.
 *
 * @package namespace App\Factories;
 */
class EvidenceEntryFactory implements EvidenceEntryFactoryInterface
{
	public function __construct(EvidenceEntryRepository $evidenceEntries)
	{
		$this->evidenceEntries = $evidenceEntries;
	}

	public function create(array $attributes = []) : EvidenceEntry
	{
		$evidenceEntry = $this->evidenceEntries->create($attributes);
		return $evidenceEntry;
	}
}
