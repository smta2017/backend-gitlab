<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\EntityTypeService;
use App\Helpers\API\Client as ApiClient;
use Illuminate\Http\Request;
use Exception;

class EntityTypeController extends Controller
{
    protected $entityTypeService;

    public function __construct(EntityTypeService $entityTypeService)
    {
        $this->entityTypeService = $entityTypeService;
    }

    public function index(Request $request)
    {
        try {
            $lang = $request->header('lang', config('app.locale'));
            \Illuminate\Support\Facades\App::setLocale($lang);

            $entityTypes = $this->entityTypeService->all($request->all());
            $entityTypes = \App\Http\Resources\EntityTypeResource::collection($entityTypes);

            return ApiClient::respondSuccess('Entity types retrieved successfully', compact('entityTypes'));
        } catch (Exception $e) {
            return ApiClient::respondError(500, 'Failed to retrieve entity types', $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'name:ar' => 'required|string',
            'name:en' => 'required|string',
            'code' => 'nullable|string|unique:entity_types,code',
        ]);

        try {
            $entityType = $this->entityTypeService->create($request->all());
            return ApiClient::respondSuccess('Entity type created successfully', compact('entityType'));
        } catch (Exception $e) {
            return ApiClient::respondError(500, 'Failed to create entity type', $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $entityType = $this->entityTypeService->get($id);
            return ApiClient::respondSuccess('Entity type retrieved successfully', compact('entityType'));
        } catch (Exception $e) {
            return ApiClient::respondError(404, 'Entity type not found', $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name:ar' => 'sometimes|required|string',
            'name:en' => 'sometimes|required|string',
            'code' => 'nullable|string|unique:entity_types,code,' . $id,
        ]);

        try {
            $entityType = $this->entityTypeService->update($request->all(), $id);
            return ApiClient::respondSuccess('Entity type updated successfully', compact('entityType'));
        } catch (Exception $e) {
            return ApiClient::respondError(500, 'Failed to update entity type', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $this->entityTypeService->delete($id);
            return ApiClient::respondSuccess('Entity type deleted successfully', []);
        } catch (Exception $e) {
            return ApiClient::respondError(500, 'Failed to delete entity type', $e->getMessage());
        }
    }
}
