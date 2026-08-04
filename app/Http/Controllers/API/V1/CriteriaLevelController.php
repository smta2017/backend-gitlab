<?php

namespace App\Http\Controllers\API\V1;

use App\Criteria;
use App\CriteriaLevel;
use App\Entities\Question;
use App\Helpers\API\Client as ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\CriteriaLevel\CreateCriteriaLevelRequest;
use App\Http\Requests\API\V1\CriteriaLevel\UpdateCriteriaLevelRequest;
use App\Http\Resources\CriteriaLevelResource;
use App\Services\AssessmentService;
use Illuminate\Http\Request;

class CriteriaLevelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = (int) $request->get('per_page', 15);
            $query = CriteriaLevel::with('criteria');

            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('CRITERIA_CD', 'like', "%{$search}%")
                        ->orWhere('QUESTION_CD', 'like', "%{$search}%");
                });
            }

            if ($request->filled('criteria_id')) {
                $query->where('CRITERIA_ID', $request->get('criteria_id'));
            }

            if ($request->filled('level_id')) {
                $query->where('LEVEL_ID', $request->get('level_id'));
            }

            if ($request->filled('criteria_type')) {
                $query->where('CRITERIA_TYPE', $request->get('criteria_type'));
            }

            if ($request->filled('status')) {
                $query->where('STATUS', $request->get('status'));
            }

            if ($request->filled('is_deleted')) {
                $query->where('is_deleted', $request->get('is_deleted'));
            }

            $criteriaLevels = $query->paginate($perPage);
            $criteriaLevels->getCollection()->transform(function ($criteriaLevel) {
                return new CriteriaLevelResource($criteriaLevel);
            });
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to list criteria levels', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria levels listed successfully', compact('criteriaLevels'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateCriteriaLevelRequest $request)
    {
        try {
            $data = $request->validated();

            // Determine id (use provided or generate max + 1)
            $id = $request->input('id');
            if (!$id) {
                $id = (CriteriaLevel::max('id') ?? 0) + 1;
            }

            $criteriaLevel = CriteriaLevel::create([
                'id' => $id,
                'QUESTION_CD' => $data['question_cd'] ?? null,
                'CRITERIA_CD' => $data['criteria_cd'] ?? null,
                'CRITERIA_ID' => $data['criteria_id'] ?? null,
                'LEVEL_ID' => $data['level_id'] ?? null,
                'OR_CRITERIA_ID' => $data['or_criteria_id'] ?? null,
                'CRITERIA_TYPE' => $data['criteria_type'] ?? null,
                'STATUS' => $data['status'] ?? null,
                'Or' => $data['or'] ?? null,
                'is_deleted' => $data['is_deleted'] ?? 0,
            ]);

            $criteriaLevel->load('criteria');
            $response = new CriteriaLevelResource($criteriaLevel);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to create criteria level', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria level created successfully', ['criteria_level' => $response]);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $criteriaLevel = CriteriaLevel::with('criteria')->findOrFail($id);
            $response = new CriteriaLevelResource($criteriaLevel);
        } catch (\Exception $e) {
            return ApiClient::respondError(404, 'Criteria level not found', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria level details retrieved successfully', ['criteria_level' => $response]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCriteriaLevelRequest $request, $id)
    {
        try {
            $criteriaLevel = CriteriaLevel::findOrFail($id);
            $data = $request->validated();

            $updateData = [];
            if (array_key_exists('question_cd', $data)) $updateData['QUESTION_CD'] = $data['question_cd'];
            if (array_key_exists('criteria_cd', $data)) $updateData['CRITERIA_CD'] = $data['criteria_cd'];
            if (array_key_exists('criteria_id', $data)) $updateData['CRITERIA_ID'] = $data['criteria_id'];
            if (array_key_exists('level_id', $data)) $updateData['LEVEL_ID'] = $data['level_id'];
            if (array_key_exists('or_criteria_id', $data)) $updateData['OR_CRITERIA_ID'] = $data['or_criteria_id'];
            if (array_key_exists('criteria_type', $data)) $updateData['CRITERIA_TYPE'] = $data['criteria_type'];
            if (array_key_exists('status', $data)) $updateData['STATUS'] = $data['status'];
            if (array_key_exists('or', $data)) $updateData['Or'] = $data['or'];
            if (array_key_exists('is_deleted', $data)) $updateData['is_deleted'] = $data['is_deleted'];

            $criteriaLevel->update($updateData);

            $response = new CriteriaLevelResource($criteriaLevel->refresh()->load('criteria'));
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to update criteria level', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria level updated successfully', ['criteria_level' => $response]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $criteriaLevel = CriteriaLevel::findOrFail($id);
            $criteriaLevel->delete();
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to delete criteria level', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria level deleted successfully');
    }

    public function getQuestionsCriterias(Request $request)
    {
        $question_code = $request->get('question_code');
        $questions = Criteria::select('CRITERIA_ID', 'CRITERIA_CD', 'CRITERIA_TITLE_AR', 'CRITERIA_TYPE', 'STATUS', 'CRITERIA_NO')
            ->with(['CriteriaLevels' => function ($query) {
                $query->select('CRITERIA_ID', 'LEVEL_ID');
            }])
            ->where('CRITERIA_CD', 'LIKE', $question_code . '%')
            ->where('STATUS', 'Completed')
            ->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')
            ->get();

        $questions->each(function ($criteria) {
            $criteria->setRelation('CriteriaLevels', $criteria->CriteriaLevels->pluck('LEVEL_ID'));
        });

        return ApiClient::respondSuccess('Questions Criterias retrieved successfully', $questions);
    }


    public function updateCriteriasLevels($id, Request $request)
    {
        try {
            $criteria = Criteria::findOrFail($id);
            $levels = (array) $request->input('levels', []);

            $criteria->CriteriaLevels()->delete();

            $maxId = (CriteriaLevel::max('id') ?? 0);
            foreach ($levels as $levelId) {
                $maxId++;
                CriteriaLevel::create([
                    'id'          => $maxId,
                    'CRITERIA_ID' => $criteria->CRITERIA_ID,
                    'CRITERIA_CD' => $criteria->CRITERIA_CD,
                    'STATUS'      => $criteria->STATUS,
                    'LEVEL_ID'    => $levelId,
                ]);
            }
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to update criteria levels', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria levels updated successfully', 'ok');
    }
}
