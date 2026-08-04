<?php

namespace App\Http\Controllers\API\V1;

use App\Service;
use App\Helpers\API\Client as ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $locale = $request->header('lang', config('app.locale'));
        app()->setLocale($locale);

        try {
            $perPage = (int) $request->get('per_page', 15);

            $services = Service::query()
                ->with('unit')
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->get('search');
                    $query->where('name', 'like', "%{$search}%");
                })
                ->orderByDesc('created_at')
                ->paginate($perPage);

            // <<< IMPORTANT
            // return ApiClient::respondSuccess('Services listed successfully', compact('services'));
            $services = ServiceResource::collection($services)->response()->getData(true);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to list services', $e->getMessage());
        }

        return ApiClient::respondSuccess(
            'Services listed successfully',
            [
                'services' => $services
            ]
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('services', 'name')->whereNull('deleted_at')
            ],
            'description' => ['nullable', 'string'],
            'type' => ['sometimes', 'string', 'max:100', 'in:text,number'],
            'is_active' => ['sometimes', 'boolean'],
            'unit_id' => ['nullable'],
        ]);

        try {
            $service = Service::create($data);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to create service', $e->getMessage());
        }

        return ApiClient::respondSuccess('Service created successfully', compact('service'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Service $service)
    {
        try {
            // Touching the model ensures it is loaded and can be transformed if needed.
            $service->refresh();
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to show service', $e->getMessage());
        }

        return ApiClient::respondSuccess('Service details retrieved successfully', compact('service'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        $request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('services', 'name')->ignore($service->id)->whereNull('deleted_at')
            ],
            'description' => ['nullable', 'string'],
            'type' => ['sometimes', 'string', 'max:100', 'in:text,number'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        try {
            $service->update($request->all());
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to update service', $e->getMessage());
        }

        return ApiClient::respondSuccess('Service updated successfully', compact('service'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        try {
            $service->delete();
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to delete service', $e->getMessage());
        }

        return ApiClient::respondSuccess('Service deleted successfully');
    }
}
