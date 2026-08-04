<?php

namespace App\Http\Controllers;


use App\Entities\Entity;
use App\Services\EntityService;
use App\Services\ReportService;
use Exception;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use App\Http\Controllers\API\V1\ReportController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileController extends Controller
{
    public function __construct(
        private readonly EntityService $entityService,
        private readonly ReportService $reportService,
        private readonly ReportController $reportController
    )
    {

    }

    public function getFile($filename, $token)
    {
        try {
            if ($this->reportService->validateToken($filename, $token)) {
                $filename = str_replace("!!",".",$filename);
                $res = response()->download(storage_path('app/public/' . $filename), $filename, [], 'attachment');
                return $res;
            }
            throw new RuntimeException("Not Authorized to view this file!", 401);
        } catch (Exception $e) {
            if ($e instanceof \Symfony\Component\HttpFoundation\File\Exception\FileNotFoundException) {
                $baseName = str_replace('.pdf', '', $filename);
                [$typeCode, $campaign_id, $entity_id] = explode('_', $baseName);

                $type = match ($typeCode) {
                    'DD' => \App\Enums\ReportType::DD_PDF,
                    'SelfAssessment' => \App\Enums\ReportType::SA_PDF,
                    'EX' => \App\Enums\ReportType::EX_PDF,
                    default => null
                };

                if ($type) {
                    $response = $this->reportController->generateReport($type, $campaign_id, $entity_id);
                    if ($response instanceof \Illuminate\Http\JsonResponse) {
                        $data = $response->getData(true);
                        if (isset($data['data']['sheet'])) {
                            $sheet = str_replace("!!", ".", $data['data']['sheet']);
                            return response()->download(storage_path('app/public/' . $sheet), $sheet, [], 'attachment');
                        }
                    }
                }

                abort(404, "File not found!");
            }
            abort(404, $e->getMessage());
        }
    }

    public function getInductionFile($filename, $token)
    {
        try {
            if ($this->reportService->validateToken($filename, $token)) {
                $filename_array = explode('_', $filename);
                $campaign_id = array_shift($filename_array);
                $filename = implode('', $filename_array);
                return response()->download(storage_path('app/inductions/' . $campaign_id . "/" . $filename), $filename, [], 'attachment');
            }

            throw new RuntimeException("Not Authorized to view this file!", 401);
        } catch (Exception $e) {
            abort(404, $e->getMessage());
        }
    }

    public function getEntityLogo(Entity $entity): BinaryFileResponse
    {
        try {
            $filename = $this->entityService->getEntityLogo($entity);

            return response()->download(storage_path('app/logos/' . $filename), null, [], null);
        } catch (Exception $e) {
            return response()->download(storage_path('app/logos/NoLogo.png'), null, [], null);
        }
    }

    public function downloadEvidenceFile($filename)
    {
        try {
            Log::info("Evidence file named (" . $filename . ") downloaded.");
            return response()->download(storage_path('app/evidences/' . $filename), null, [], null);
        } catch (Exception $e) {
            abort(404);
        }
    }
}
