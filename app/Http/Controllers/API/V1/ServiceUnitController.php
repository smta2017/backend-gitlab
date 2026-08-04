<?php

namespace App\Http\Controllers\API\V1;

use App\ServiceUnit;
use App\Helpers\API\Client as ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceUnitResource;
use Illuminate\Http\Request;


class ServiceUnitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $locale = $request->header('lang', config('app.locale'));
        app()->setLocale($locale);

        try {
            $perPage = (int) $request->get('per_page', 20);
            $units = ServiceUnit::query()
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->get('search');
                    $query->where('type', 'like', "%{$search}%");
                })
                ->orderByDesc('created_at')
                ->paginate($perPage);
                $units = ServiceUnitResource::collection($units)->response()->getData(true);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to list units', $e->getMessage());
        }

        return ApiClient::respondSuccess('Service Units listed successfully', compact('units'));
    }
}
