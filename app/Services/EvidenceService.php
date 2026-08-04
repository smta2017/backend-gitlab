<?php

namespace App\Services;


use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\User;
use App\Factories\EvidenceFactory;
use App\Factories\EvidenceEntryFactory;
use App\Factories\EvidencefileFactory;
use App\Repositories\EvidencefileRepository;
use App\Repositories\EvidenceRepository;
use App\Repositories\EvidenceEntryRepository;
use App\Entities\EvidenceEntry;
use App\Entities\EvidenceEntryFile;
use App\Entities\Evidence;
use App\Entities\Pillar;
use App\Helpers\DataHelper;
use Log;
use Storage;

class EvidenceService
{
	public function __construct(
		EvidenceRepository $evidences,
		EvidenceEntryFactory $evidenceEntryFactory,
		EvidencefileRepository $evidencefiles,
		EvidencefileFactory $evidencefileFactory,
		EvidenceEntryRepository $evidenceEntries
	)
	{
		$this->evidences = $evidences;
		$this->evidenceEntryFactory = $evidenceEntryFactory;
		$this->evidencefiles = $evidencefiles;
		$this->evidencefileFactory = $evidencefileFactory;
		$this->evidenceEntries = $evidenceEntries;
	}

	/**
	 * Create or update Evidence Entry
	 * @param  Evidence    $evidence
	 * @param  array    	$attributes
	 * @return EvidenceEntry
	 */
	public function createOrUpdateEvidenceEntry(Evidence $evidence, array $attributes)
	{
		$authUser = auth('api')->user();

		if ($authUser->isEntityCoordinator() || $authUser->isEntityUser() || $authUser->isAssessor()) {
			if($authUser->isEntityCoordinator()){
				//get EC entity
				$entity = $authUser->entity;
			}else if($authUser->isEntityUser()){
				//get EU entity
				$entity = $authUser->EntityUserEntity->first();
			}else if(isset($attributes['entity_id']) && $authUser->isAssessor() && $attributes['entity_id'] > 0){
				$entity = Entity::find($attributes['entity_id']);
			}
			$campaign = $entity->activeCampaign[0];
			if(!$campaign) {
				throw new \Exception('No Active campaigns');
			}

			if ($evidence->evidencable_type==Pillar::class) {
				$pillar= Pillar::find($evidence->evidencable_id);
				if ($campaign->assessment_id !== $pillar->assessment_id) {
					throw new \Exception('Evidence doesnt belong to active campaign assessment');
				}
			}
			
			$attributes['campaign_id'] = $campaign->id;
			$attributes['entity_id'] = $entity->id;
			$attributes['evidence_id'] = $evidence->id;
			$attributes['added_by'] = $authUser->id;
			
			$entry = $this->evidenceEntries->findWhere(['campaign_id' => $campaign->id, 'entity_id' => $entity->id, 'evidence_id' => $evidence->id])->first();
			
            $current_stage = $campaign->getCampaignStage($entity->id, $authUser) + 1;
			$attributes['rate_type'] = $current_stage;
			
			if ($entry) {
				if ($entry->added_by !== $authUser->id && $authUser->isEntityCoordinator()) {
					//throw new \Exception('Another user own this evidence entry');
				}
				return $this->updateEvidenceEntry($entry, $attributes);
			}else{
				return $this->createEvidenceEntry($attributes);
			}

		}
		throw new \Exception('User is not allowed to perform action');

	}

	/**
	 * Create Evidence Entry
	 * @param  array    $attributes
	 * @return EvidenceEntry
	 */
	public function createEvidenceEntry(array $attributes)
	{
		$entry = new EvidenceEntry();
		$allowedAttr = $entry->getFillable();
		$entryArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);
		try {
			$entry = $this->evidenceEntryFactory->create($entryArgs);
			$uploadedFiles = $attributes['uploaded_files'] ?? [];
			$entry->files = $this->createEvidenceEntryFiles($entry, $uploadedFiles, $attributes['added_by'],$attributes['rate_type']);
		} catch (\Exception $e) {
			Log::error($e);
		}

		return $entry;
	}

	/**
	 * Update Evidence Entry
	 * @param  EvidenceEntry $evidenceEntry
	 * @param  array    $attributes
	 * @return EvidenceEntry
	 */
	public function updateEvidenceEntry(EvidenceEntry $evidenceEntry, array $attributes)
	{
		$allowedAttr = $evidenceEntry->getFillable();
		$entryArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);
		try {
			$entry = $this->evidenceEntries->update($attributes, $evidenceEntry->id);
			$uploadedFiles = $attributes['uploaded_files'] ?? [];
			$entry->files = $this->createEvidenceEntryFiles($entry, $uploadedFiles, $attributes['added_by'],$attributes['rate_type']);
		} catch (\Exception $e) {
			Log::error($e);
		}
		return $entry;
	}

	/**
	 * Create Evidence Entry associated files.
	 * @param  EvidenceEntry $entry
	 * @param  array         $files
	 * @return
	 */
	public function createEvidenceEntryFiles(EvidenceEntry $entry, array $files = [], int $added_by , int $rate_type)
	{
		$output = $entry->evidenceEntryFiles()->get();
		foreach ($files as $file) {
			$fileName = time() . '_' . $file->getClientOriginalName();
			$path = $file->storeAs('evidences', $fileName);
			$entryFile = EvidenceEntryFile::Create(['file_uploaded' => $fileName, 'evidence_entry_id' => $entry->id, 'added_by' => $added_by,'rate_type' => $rate_type]);
			Log::info("Evidence file named (".$fileName.") uploaded with size (".$file->getSize()." Byte).");
			$output[] = $entry->evidenceEntryFiles()->save($entryFile);
		}
		return $output;
	}

	/**
	 * Remove Evidence Entry file
	 * @param  EvidenceEntryFile $file
	 * @return Boolean $status
	 */
	public function removeEvidenceEntryFile(EvidenceEntryFile $file)
	{
		/*Validate user can delete this file*/
		try {
			$file->delete();
			Storage::delete('evidences/'.$file->file_uploaded);
		} catch (\Exception $e) {
			throw new \Exception("Error while removing files!");
		}
		return true;
	}

	public function paginate(array $params){
		return $this->evidences->select(['*'])->where($params['where'])->paginate($params['limit'],$params['columns']);
	}

	public function findOneByID($id){
		if(!empty($id)){
			try{
				return $this->evidences->find($id);
			}catch(\Exception $e){
				throw new \Exception("Evidence is not found!");
			}
		}
	}

	public function userHasEvidences(User $user, Campaign $campaign, Entity $entity){
        $count = $this->evidencefiles->userEvidencesCount($user, $campaign, $entity);
	    return ($count > 0);
    }

	
}