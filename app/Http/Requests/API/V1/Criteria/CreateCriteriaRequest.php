<?php

namespace App\Http\Requests\API\V1\Criteria;

use Illuminate\Foundation\Http\FormRequest;

class CreateCriteriaRequest extends FormRequest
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
            'assessment_type' => 'nullable|integer',
            'question_id' => 'nullable|integer|exists:questions,id',
            'criteria_cd' => 'required|string|max:50',
            'criteria_title_ar' => 'required|string|max:512',
            'criteria_instead' => 'nullable|array',
            'criteria_instead.*' => 'integer',
            'criteria_type' => 'required|string|max:50',
            'status' => 'required|string|max:50',
            'criteria_no' => 'required|integer',
            'is_new' => 'nullable|integer|in:0,1',
        ];
    }
}
