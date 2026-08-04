<?php

namespace App\Http\Requests\API\V1\Campaign;

use App\Enums\AssessmentType;
use Illuminate\Foundation\Http\FormRequest;

class AssignAssessorsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'assessors' => 'required|array',
            'assessors.*.assessor_id' => 'required_if:assessors.*.assessment_type,'.AssessmentType::DEEP_DIVE.'|exists:users,id',
            'assessors.*.entity_id' => 'required|exists:entities,id',
            'assessors.*.pillars' => 'required_if:assessors.*.assessment_type,'.AssessmentType::DEEP_DIVE.'|array',
            'assessors.*.pillars.*' => 'required_if:assessors.*.assessment_type,'.AssessmentType::DEEP_DIVE.'|exists:pillars,id',
            'assessors.*.assessment_type' => 'required',
        ];
    }
}
