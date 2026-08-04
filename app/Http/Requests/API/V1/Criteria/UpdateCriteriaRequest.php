<?php

namespace App\Http\Requests\API\V1\Criteria;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCriteriaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'assessment_type' => 'sometimes|nullable|integer',
            'question_id' => 'sometimes|nullable|integer|exists:questions,id',
            'criteria_cd' => 'sometimes|required|string|max:50',
            'criteria_title_ar' => 'sometimes|required|string|max:512',
            'criteria_instead' => 'sometimes|nullable|array',
            'criteria_instead.*' => 'integer',
            'criteria_type' => 'sometimes|required|string|max:50',
            'status' => 'sometimes|required|string|max:50',
            'criteria_no' => 'sometimes|required|integer',
            'is_new' => 'sometimes|nullable|integer|in:0,1',
        ];
    }
}
