<?php

use App\Http\Controllers\API\V1\AssessmentController;
use App\Http\Controllers\API\V1\CampaignController;
use App\Http\Controllers\API\V1\ConfidenceRuleController;
use App\Http\Controllers\API\V1\CriteriaController;
use App\Http\Controllers\API\V1\CriteriaLevelController;
use App\Http\Controllers\API\V1\LevelController;
use App\Http\Controllers\API\V1\EntityController;
use App\Http\Controllers\API\V1\EvidenceController;
use App\Http\Controllers\API\V1\EvidenceEntryFileController;
use App\Http\Controllers\API\V1\ForgotPasswordController;
use App\Http\Controllers\API\V1\ResetPasswordController;
use App\Http\Controllers\API\V1\LogsController;
use App\Http\Controllers\API\V1\NotificationController;
use App\Http\Controllers\API\V1\ReportController;
use App\Http\Controllers\API\V1\RoleController;
use App\Http\Controllers\API\V1\SurveyController;
use App\Http\Controllers\API\V1\TrainingsController;
use App\Http\Controllers\API\V1\ServiceController;
use App\Http\Controllers\API\V1\UserController;
use App\Http\Controllers\FileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\QuestionController;
use App\Http\Controllers\API\V1\RateStrengthPointController;
use App\Http\Controllers\API\V1\ServiceUnitController;
use App\Http\Controllers\CampaignAssessmentNoteController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

//Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//    return $request->user();
//});
Route::group([
    'middleware' => [
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\Cors::class,
        'api'
    ],
    'prefix' => 'v1',
    //    'namespace' => 'API\V1'
], function ($router) {

    Route::post('contact-us', [UserController::class, 'contactUs'])->name('contactUs');


    // authentication Routes
    Route::group(['prefix' => 'auth'], function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('me', [AuthController::class, 'me']);
        //        Route::get('testing', [AuthController::class, 'test']); ///testing routes
    });

    // password routes
    Route::group(['prefix' => 'password'], function () {
        //Send Email
        Route::post('reset_email', [ForgotPasswordController::class, 'getResetToken']);
        // save new password
        Route::post('reset', [ResetPasswordController::class, 'reset']);
        Route::post('validate_token', [ResetPasswordController::class, 'checkToken']);
    });

    /** Report view routes*/
    Route::get('reports/generate/{campaign}/{entity}', [ReportController::class, 'generateCampaignEntityReport'])->name('generateReport');
    Route::get('reports/file/{file}/{campaign}/{entity}', [ReportController::class, 'getReportFiles'])->name('getReportFiles');
    Route::get('reports/generateexecutive/{campaign}/{entity}', [ReportController::class, 'getExecutiveReport'])->name('generateExecutiveReport');
    Route::get('file/{filename}/{token}', [FileController::class, 'getFile'])->where('filename', '^[^/]+$')->name('getFile');

    Route::group(['middleware' => ['auth:api']], function () {
        /**
         * Assessments routes.
         */
        Route::get('assessments/types', [AssessmentController::class, 'getAssessmentTypes']);
        Route::get('assessments/ecview', [AssessmentController::class, 'entityCoordinatorView']);
        Route::get('assessments/{assessment}/pillars', [AssessmentController::class, 'getAssessmentPillars']);
        Route::post('assessments/{assessment}/saveRating', [AssessmentController::class, 'saveRating']);
        Route::post('assessments/ecsaveRating', [AssessmentController::class, 'entityCoordinatorSaveRating']);
        Route::get('assessments/getCriteriasRate', [AssessmentController::class, 'getCriteriasRate']);
        Route::get('assessments/{assessment}/details', [AssessmentController::class, 'details']);
        Route::get('assessments/{assessment}/clone', [AssessmentController::class, 'clone']);
        Route::get('assessments/{assessment}/exportjson', [AssessmentController::class, 'exportjson']);
        Route::resource('assessments', AssessmentController::class);

        /**
         * RateStringhtPoint routes.
         */
        Route::resource('RatePoints', RateStrengthPointController::class);



        /**
         * Users routes.
         */
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/activate', [UserController::class, 'activateUser']);
        Route::post('users/update_user_id_number', [UserController::class, 'updateUserIdNumber']);
        Route::get('users/{user}/campaigns', [UserController::class, 'getUserCampaigns']);

        /**
         * Reports routes
         */
        Route::get('reports/campaign_scores/{campaign}', [ReportController::class, 'getCampaignScores']);
        Route::get('entities/{entity}/trainings/export', [ReportController::class, 'exportEntityTrainings']);
        Route::get('dashboard/lastSubmittedEntities', [ReportController::class, 'getDashboardChart']);
        Route::get('reports/years', [ReportController::class, 'getYears']);
        Route::get('reports/types/{campaign}/{entity}', [ReportController::class, 'getTypes']);
        Route::get('reports/download/{type}/{campaign}/{entity?}', [ReportController::class, 'generateReport'])->name('generateAllReports');
        Route::post('reports/oracle-bi-publisher', [ReportController::class, 'generateOracleBiReport']);

        /**
         * Entities routes.
         */
        Route::get('entities/availableEntities', [EntityController::class, 'availableEntities']);
        Route::get('entities/verifyEntities', [EntityController::class, 'verifyEntities']);
        Route::resource('entities/{entity}/trainings', TrainingsController::class);
        Route::post('entities/bulk-add', [EntityController::class, 'bulkAdd']);
        Route::post('entities/lookup-sync', [EntityController::class, 'lookupSync']);
        Route::resource('entities', EntityController::class);
        Route::resource('entity-types', \App\Http\Controllers\API\V1\EntityTypeController::class);


        /**
         * Logs routes
         */
        Route::get('logs', [LogsController::class, 'index']);
        Route::get('logs/actions', [LogsController::class, 'actions']);
        Route::get('logs/entities', [LogsController::class, 'entitiesLogs']);
        Route::get('logs/campaign-flow/{campaign}/entity/{entity}', [LogsController::class, 'campaignFlowLogs']);
        Route::get('logs/entity/{id}', [LogsController::class, 'showEntityLog']);

        /**
         * Notifications routes
         */
        Route::get('notifications', [NotificationController::class, 'index']);

        /**
         * Survey routes,
         */
        Route::get('survey/questions', [SurveyController::class, 'getSurveyQuestions']);
        Route::POST('survey/questions/answers/{campaign}/{entity}', [SurveyController::class, 'SubmitSurveyQuestionsAnswers']);
        Route::GET('survey/questions/answers/{campaign}/{entity}', [SurveyController::class, 'getEntitySurveyQuestionsAnswers']);
        Route::POST('survey/send-reminder/{campaign}/{entity}', [SurveyController::class, 'sendReminderEmailToSpecificEntity']);
        Route::POST('survey/send-reminder/all', [SurveyController::class, 'sendReminderEmailToAllEntities']);
        Route::GET('survey/reports', [SurveyController::class, 'exportSurveyReport']);

        /**
         * Campaigns routes,
         */
        Route::get('campaigns/year', [CampaignController::class, 'getYearCampaigns']);
        Route::resource('campaigns', CampaignController::class);
        Route::get('campaigns/{campaign}/available_pillars', [CampaignController::class, 'availablePillars']);
        Route::get('campaigns/{campaign}/entity_users', [CampaignController::class, 'entityUsers']);
        Route::post('campaigns/{campaign}/entity_users', [CampaignController::class, 'assignEntityUser']);
        Route::delete('campaigns/{campaign}/entity_users', [CampaignController::class, 'deAssignEntityUser']);
        Route::post('campaigns/{campaign}/cancel', [CampaignController::class, 'cancelCampaign']);
        Route::get('campaigns/{campaign}/entities', [CampaignController::class, 'getCampaignEntities']);
        Route::post('campaigns/{campaign}/entities', [CampaignController::class, 'assignCampaignEntities']);
        Route::get('campaigns/{campaign}/type/{type}', [CampaignController::class, 'getCampaignTypeEntities']);
        Route::post('campaigns/{campaign}/assessors', [CampaignController::class, 'assignCampaignAssessors']);
        Route::delete('campaigns/{campaign}/remove_entity/{entity}', [CampaignController::class, 'removeCampaignEntity']);
        Route::patch('campaigns/{campaign}/extend_assessment_duration/{entity}', [CampaignController::class, 'extendCampaignEntityAssessmentDuration']);
        Route::get('campaigns/sendReminder/{user}', [CampaignController::class, 'sendReminder']);
        Route::post('campaigns/{campaign}/skip_advisor/{entity}', [CampaignController::class, 'skipAdvisor']);
        Route::post('campaigns/{campaign}/induction/{entity}', [CampaignController::class, 'saveInductionDetails']);
        Route::post('campaigns/{campaign}/skip_stage/{entity}', [CampaignController::class, 'skipStage']);
        Route::patch('campaigns/{campaign}/create_assessment_duration/{entity}', [CampaignController::class, 'createCampaignEntityAssessmentDuration']);

        /**
         * Roles routes.
         */
        Route::get('roles', [RoleController::class, 'index']);
        Route::get('roles/filters', [RoleController::class, 'getRolesFilters']);
        /**
         * Confidence rules
         */
        Route::get('confidenece_rules', [ConfidenceRuleController::class, 'index']);

        /**
         * Evidence Routes
         */
        Route::post('evidences/{evidence}/evidence_entry', [EvidenceController::class, 'createEvidenceEntry']);
        Route::delete('evidence_entry_files/{evidenceEntryFile}', [EvidenceEntryFileController::class, 'destroy']);
        Route::get('evidences/{campaign}/{entity}/download', [EvidenceController::class, 'downloadAll']);
        Route::get('evidences/{campaign}/{entity}', [EvidenceController::class, 'getEvidenceUploaded']);

        Route::resource('service-units', ServiceUnitController::class);
        Route::get('criteria/instead/{assessment_type?}', [CriteriaController::class, 'criteriaInstead']);
        Route::resource('criterias', CriteriaController::class);
        Route::resource('criteria-levels', CriteriaLevelController::class);
        Route::get('levels', [LevelController::class, 'index']);

        /**
         * Services routes.
         */
        Route::resource('services', ServiceController::class);

        // campaign assessment notes routes
        Route::resource('campaign-assessment-notes', CampaignAssessmentNoteController::class);

        // campaign entity evidence files entry
        Route::get('campaign-entity-files', [CampaignAssessmentNoteController::class, 'campaignEntityFiles']);



        // criteria levels
        Route::resource('questions', QuestionController::class);
        Route::get('question-criterias', [CriteriaLevelController::class, 'getQuestionsCriterias']);
        Route::put('criterias-levels/{id}', [CriteriaLevelController::class, 'updateCriteriasLevels']);
    });
});
