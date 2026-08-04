<?php

namespace App\Http\Requests\API\V1\CriteriaLevel;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCriteriaLevelRequest extends FormRequest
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
            'question_cd' => 'sometimes|nullable|string|max:50',
            'criteria_cd' => 'sometimes|nullable|string|max:50',
            'criteria_id' => 'sometimes|nullable|integer',
            'level_id' => 'sometimes|nullable|integer',
            'or_criteria_id' => 'sometimes|nullable|integer',
            'criteria_type' => 'sometimes|nullable|string|max:50',
            'status' => 'sometimes|nullable|string|max:50',
            'or' => 'sometimes|nullable|string|max:50',
            'is_deleted' => 'sometimes|nullable|integer|in:0,1',
        ];
    }
}
