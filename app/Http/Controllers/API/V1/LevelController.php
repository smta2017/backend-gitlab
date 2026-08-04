<?php

namespace App\Http\Controllers\API\V1;

use App\Level;
use App\Helpers\API\Client as ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Resources\LevelResource;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $levels = Level::all();
            $levels = LevelResource::collection($levels);

            return ApiClient::respondSuccess(
                'Levels retrieved successfully',
                compact('levels')
            );
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to list levels', $e->getMessage());
        }
    }
}
