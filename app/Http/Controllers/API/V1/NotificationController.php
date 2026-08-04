<?php

namespace App\Http\Controllers\API\V1;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use App\Services\LogsService;
use App\Http\Requests;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\Exceptions\ValidatorException;
use App\Http\Requests\API\V1\Logs\logsCreateRequest;
use App\Http\Requests\API\V1\Logs\LogsUpdateRequest;
use App\Repositories\LogsRepository;
use App\Validators\LogsValidator;
use App\Http\Controllers\Controller;
use App\Helpers\API\Client as ApiClient;

/**
 * Class NotificationController.
 *
 * @package namespace App\Http\Controllers\API\V1;;
 */
class NotificationController extends Controller
{
    /**
     * @var LogsRepository
     */
    protected $repository;

    /**
     * @var LogsValidator
     */
    protected $validator;

    /**
     * LogsController constructor.
     *
     * @param LogsRepository $repository
     * @param LogsValidator $validator
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try{
            $notifications = $this->notificationService->all($request->all());
        } catch (\Exception $e) {
    
            return ApiClient::respondError(500, __('notifications.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('notifications.listing.success'), compact('notifications'));
    }
}
