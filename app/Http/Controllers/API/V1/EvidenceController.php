<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Enums\LogType;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\Assessment\CreateEvidenceEnteryRequest;
use App\Http\Requests\API\V1\Assessment\RemoveEvidenceRequest;
use App\Services\EvidenceService;
use App\Helpers\API\Client as ApiClient;
use App\Entities\Evidence;
use App\Entities\EvidenceEntry;
use App\Entities\EvidenceEntryFile;
use App\Entities\Pillar;
use App\Entities\Question;
use App\Services\LogsService;
use App\Http\Resources\EvidenceEntryListResource;
use Illuminate\Support\Facades\Storage;
use ZipArchive;


class EvidenceController extends Controller
{
	public $evidenceService;

	public function __construct(EvidenceService $evidenceService)
	{
		$this->evidenceService = $evidenceService;
	}


	/**
	 * Create new Evidence Entry
	 * @param  CreateEvidenceEnteryRequest $request [description]
	 * @return [type]                         [description]
	 */
	public function createEvidenceEntry(CreateEvidenceEnteryRequest $request, Evidence $evidence, LogsService $logsService)
	{
		//ApiClient::validateUserCan('create', new Evidence());
		try {
			$request_all = 	$request->all();
			if (isset($request_all['need_to_add'])  && $request_all['need_to_add'] != '') {

				if ($request_all['need_to_add'] == 'true') {
					$request_all['need_to_add'] = 1;
				} else if ($request_all['need_to_add'] == 'false') {
					$request_all['need_to_add'] = 0;
				}
			}
			$response = $this->evidenceService->createOrUpdateEvidenceEntry($evidence, $request_all);

			//log for create evidence
			$action_name = LogType::actions["evidence_upload"];
			$log_parameters = array(
				array(
					'parameter_name' => LogType::evidence_name_ar,
					'parameter_value' =>  $response->evidence->translate('ar')->name,
				),
				array(
					'parameter_name' => LogType::evidence_name_en,
					'parameter_value' =>  $response->evidence->translate('en')->name,
				),
			);

			$logsService->create_logs($action_name, $log_parameters);

			$response = new EvidenceEntryListResource($response);

			return ApiClient::respondSuccess(__('evidences.creation.success'), compact('response'));
		} catch (\Exception $e) {
			return ApiClient::respondError(500, __('evidences.creation.failed'), $e->getMessage());
		}
	}

	public function downloadAll($campaign_id, $entity_id)
	{

		$zipFileName = 'all_files_' . time() . '.zip';
		$zipFilePath = storage_path('app/public/' . $zipFileName);

		$zip = new ZipArchive;

		if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {

			$files = $this->getAllfiles($campaign_id, $entity_id);
			// $pillar_files = $this->getAllfiles($campaign_id, $entity_id,'Pillar');
			if ($files->isEmpty()) {
				return ApiClient::respondError(404, __('evidences.not_found'));
			}

			foreach ($files as $file) {

				$evidencable_id = $file->EvidenceEntry->Evidence->evidencable_id;
				$evidencable_type = class_basename($file->EvidenceEntry->Evidence->evidencable_type);

				// Get the absolute path of the file
				$absolutePath = storage_path('app/evidences/' . $file->file_uploaded);

				// Add the file to the ZIP archive (file, inside_zip_filename)
				if ($evidencable_type == "Question") {
					$question = Question::find($evidencable_id);
					$zip->addFile($absolutePath, "all_evidence/" . $evidencable_type . "/" . $evidencable_type . '_' . $question->code . '_' . basename($file->file_uploaded));
				} else if ($evidencable_type == "Pillar") {
					$pillar = Pillar::find($evidencable_id);
					$zip->addFile($absolutePath, "all_evidence/" . $evidencable_type . "/" . $evidencable_type . '_' . $pillar->name . '_' . basename($file->file_uploaded));
				}
			}

			$zip->close();
		} else {
			return response()->json(['error' => 'Could not create ZIP'], 500);
		}

		//$url = asset($zipFileName);
		$url = route('getFile', [$zipFileName, 'sdasd']);
		$url = $this->filterGenerateReportUrlDependOnEnv($url);

		return ApiClient::respondSuccess(__('reports.success'), compact('url'));
		// return response()->download($zipFilePath, $zipFileName)->deleteFileAfterSend(true);
	}




	public function getAllfiles($campaign_id, $entity_id, $evidence_type = 'Question')
	{
		$files = EvidenceEntryFile::whereHas('evidenceEntry', function ($query) use ($campaign_id, $entity_id, $evidence_type) {
			$query->whereEntityId($entity_id)->whereCampaignId($campaign_id)
				->whereHas('evidence', function ($query) use ($evidence_type) {
					// $query->whereEvidencableType('App\\Entities\\' . $evidence_type);
				});
		})->get();


		return $files;
	}

	public function filterGenerateReportUrlDependOnEnv($url)
	{
		if (env('APP_ENV') == 'production') {
			//$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);

			//$url = str_replace('10.110.128.17', 'ma.adaa.gov.sa/maapi', $url);
			$url = str_replace('localhost', '10.110.128.17', $url);
			$url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
			$url = str_replace('ma.adaa-be.adaa.gov.sa', 'https://ma.adaa.gov.sa/maapi', $url);
			$url = str_replace('http://127.0.0.1:9090', 'https://ma.adaa.gov.sa/maapi', $url);
			$url = str_replace('10.110.128.17', 'ma.adaa.gov.sa', $url);
			$url = str_replace('ma-be.adaa.gov.sa', 'ma.adaa.gov.sa', $url);
		} elseif (env('APP_ENV') == 'staging') {
			//$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);
			//$url = str_replace('10.110.128.17', 'ma-stg.adaa.gov.sa/maapi', $url);
			$url = str_replace('localhost', '10.110.128.17', $url);
			$url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
			$url = str_replace('ma-stg-be.adaa.gov.sa', 'ma-stg.adaa.gov.sa/maapi', $url);
			$url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
			$url = str_replace('10.110.128.17', '10.110.119.42', $url);
			$url = str_replace('10.110.119.42', '10.110.119.42', $url);
		} elseif (env('APP_ENV') == 'development') {
			//$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);
			//$url = str_replace('10.110.128.17', 'ma.adaa.gov.sa/maapi', $url);
			$url = str_replace('localhost', '10.110.128.17', $url);
			$url = str_replace('ma-dev-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
			$url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
			$url = str_replace('http://127.0.0.1:9090', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
			$url = str_replace('10.110.128.17', '10.110.87.19', $url);
			$url = str_replace('10.110.119.42', '10.110.87.19', $url);
		} elseif (env('APP_ENV') == 'restore') {
			$url = str_replace('localhost', '10.110.128.17', $url);
			$url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
			$url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi', $url);
			$url = str_replace('http://127.0.0.1:9090', 'http://10.110.161.91:9090', $url);
			$url = str_replace('10.110.128.17', '10.110.161.91', $url);
			$url = str_replace('10.110.119.42', '10.110.161.91', $url);
		} else {
		}
		return $url;
	}


	public function getEvidenceUploaded($campaign_id, $entity_id)
	{
		$files = $this->getAllfiles($campaign_id, $entity_id);
		return ApiClient::respondSuccess(__('evidences.creation.success'), compact('files'));
	}
}
