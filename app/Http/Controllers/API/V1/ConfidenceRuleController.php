<?php

namespace App\Http\Controllers\API\V1;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\ConfidenceRuleService;
use App\Helpers\API\Client as ApiClient;

class ConfidenceRuleController extends Controller
{
    public function __construct(ConfidenceRuleService $confidenceRuleService)
    {
        $this->confidenceRuleService = $confidenceRuleService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $confidenceRules = $this->confidenceRuleService->all();
        return ApiClient::respondSuccess(__('confidenceRule.listing.success'), compact('confidenceRules'));
    }

}
