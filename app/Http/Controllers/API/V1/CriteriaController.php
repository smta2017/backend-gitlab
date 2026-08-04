<?php

namespace App\Http\Controllers\API\V1;

use App\Criteria;
use App\Helpers\API\Client as ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\Criteria\CreateCriteriaRequest;
use App\Http\Requests\API\V1\Criteria\UpdateCriteriaRequest;
use App\Http\Resources\CriteriaDetailsResource;
use Illuminate\Http\Request;

class CriteriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = (int) $request->get('per_page', 15);
            $query = Criteria::query();

            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('CRITERIA_CD', 'like', "%{$search}%")
                        ->orWhere('CRITERIA_TITLE_AR', 'like', "%{$search}%");
                });
            }

            if ($request->filled('question_id')) {
                $query->where('QUESTION_ID', $request->get('question_id'));
            }

            if ($request->filled('criteria_type')) {
                $query->where('CRITERIA_TYPE', $request->get('criteria_type'));
            }

            if ($request->filled('status')) {
                $query->where('STATUS', $request->get('status'));
            }

            $criterias = $query->paginate($perPage);
            $criterias->getCollection()->transform(function ($criteria) {
                return new CriteriaDetailsResource($criteria);
            });
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to list criteria', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria listed successfully', compact('criterias'));
    }

    /**
     * Get all criteria without pagination for dropdowns (id, criteria_cd).
     */
    public function criteriaInstead(Request $request, $assessment_type = null)
    {
        try {
            $query = Criteria::query();
            if ($assessment_type != null) {

                $query->where('ASSESSMENT_TYPE', $assessment_type);
            }

            $criterias = $query->get(['CRITERIA_ID', 'CRITERIA_CD', 'CRITERIA_TITLE_AR', 'CRITERIA_TYPE', 'STATUS'])
                ->map(function ($criteria) {
                    return [
                        'id' => $criteria->CRITERIA_ID,
                        'criteria_cd' => $criteria->CRITERIA_CD,
                        'criteria_title_ar' => $criteria->CRITERIA_TITLE_AR,
                        'criteria_type' => $criteria->CRITERIA_TYPE,
                        'status' => $criteria->STATUS,
                    ];
                });
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to list criteria', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria listed successfully', compact('criterias'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateCriteriaRequest $request)
    {
        try {
            $data = $request->validated();

            $instead_arr = $data['criteria_instead'] ?? null;



            // Determine CRITERIA_ID (use provided or generate max + 1)
            $criteriaId = $request->input('criteria_id') ?? $request->input('id') ?? $request->input('CRITERIA_ID');
            if (!$criteriaId) {
                $criteriaId = (Criteria::max('CRITERIA_ID') ?? 0) + 1;
            }

            $criteria = Criteria::create([
                'CRITERIA_ID' => $criteriaId,
                'ASSESSMENT_TYPE' => $data['assessment_type'] ?? null,
                'QUESTION_ID' => $data['question_id'] ?? null,
                'CRITERIA_CD' => $data['criteria_cd'],
                'CRITERIA_TITLE_AR' => $data['criteria_title_ar'],
                // 'CRITERIA_INSTEAD' => $data['criteria_instead'] ?? null, //********* 
                'CRITERIA_TYPE' => $data['criteria_type'],
                'STATUS' => $data['status'],
                'CRITERIA_NO' => $data['criteria_no'],
                'is_new' => $data['is_new'] ?? 0,
            ]);

            if ($instead_arr) {
                $instead_arr[] = $criteria->CRITERIA_ID;
            }

            $max_criteria_instead = Criteria::max('CRITERIA_INSTEAD');
            if ($instead_arr) {
                Criteria::whereIn('CRITERIA_ID', $instead_arr)->update(['CRITERIA_INSTEAD' => $max_criteria_instead + 1]);
            }
            $criteria = Criteria::find($criteria->CRITERIA_ID);

            $response = new CriteriaDetailsResource($criteria);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to create criteria', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria created successfully', ['criteria' => $response]);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $criteria = Criteria::findOrFail($id);
            $response = new CriteriaDetailsResource($criteria);
        } catch (\Exception $e) {
            return ApiClient::respondError(404, 'Criteria not found', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria details retrieved successfully', ['criteria' => $response]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCriteriaRequest $request, $id)
    {
        try {
            $criteria = Criteria::findOrFail($id);
            $data = $request->validated();

            $updateData = [];
            if (array_key_exists('assessment_type', $data)) $updateData['ASSESSMENT_TYPE'] = $data['assessment_type'];
            if (array_key_exists('question_id', $data)) $updateData['QUESTION_ID'] = $data['question_id'];
            if (array_key_exists('criteria_cd', $data)) $updateData['CRITERIA_CD'] = $data['criteria_cd'];
            if (array_key_exists('criteria_title_ar', $data)) $updateData['CRITERIA_TITLE_AR'] = $data['criteria_title_ar'];
            // 'CRITERIA_INSTEAD' is updated via the group logic below
            if (array_key_exists('criteria_type', $data)) $updateData['CRITERIA_TYPE'] = $data['criteria_type'];
            if (array_key_exists('status', $data)) $updateData['STATUS'] = $data['status'];
            if (array_key_exists('criteria_no', $data)) $updateData['CRITERIA_NO'] = $data['criteria_no'];
            if (array_key_exists('is_new', $data)) $updateData['is_new'] = $data['is_new'];

            $criteria->update($updateData);

            if (array_key_exists('criteria_instead', $data)) {
                $instead_arr = $data['criteria_instead'] ?? null;

                $criteria_instead_id = $criteria['CRITERIA_INSTEAD'];
                if (!$criteria_instead_id) {
                    $criteria_instead_id = Criteria::max('CRITERIA_INSTEAD') + 1;
                    $instead_arr[] = $criteria->CRITERIA_ID;
                }

                if ($instead_arr) {
                    Criteria::whereIn('CRITERIA_ID', $instead_arr)->update(['CRITERIA_INSTEAD' => $criteria_instead_id]);
                }
            }

            $response = new CriteriaDetailsResource($criteria->refresh());
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to update criteria', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria updated successfully', ['criteria' => $response]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $criteria = Criteria::findOrFail($id);
            $criteria->delete();
        } catch (\Exception $e) {
            return ApiClient::respondError(500, 'Failed to delete criteria', $e->getMessage());
        }

        return ApiClient::respondSuccess('Criteria deleted successfully');
    }
}
