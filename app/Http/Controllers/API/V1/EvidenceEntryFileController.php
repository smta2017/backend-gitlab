<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Entities\EvidenceEntryFile;
use App\Services\CampaignService;
use App\Services\EvidenceService;
use App\Helpers\API\Client as ApiClient;

class EvidenceEntryFileController extends Controller
{
	public function __construct(EvidenceService $evidenceService, CampaignService $campaignService)
	{
		$this->evidenceService = $evidenceService;
		$this->campaignService = $campaignService;
	}

	/**
	 * Destroy Evidence Entry File
	 * @param  EvidenceEntryFile $evidenceEntryFile
	 * @return [type]
	 */
	public function destroy(EvidenceEntryFile $evidenceEntryFile)
	{
		/*Destroy recorde and delete file from the system*/
       //  ApiClient::validateUserCan('delete', $evidenceEntryFile);
        try {
			$response = $this->evidenceService->removeEvidenceEntryFile($evidenceEntryFile);
	        $evidenceEntry = $evidenceEntryFile->evidenceEntry;
			//ApiClient::validateUserCan('delete', $evidenceEntryFile);
	        $evidenceEntry->files = $evidenceEntry->evidenceEntryFiles()->get();
        } catch (\Exception $e) {
            return ApiClient::respondError($e->getCode(), trans('evidences.delete.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(trans('evidences.delete.success'), $evidenceEntry);
	}

}
