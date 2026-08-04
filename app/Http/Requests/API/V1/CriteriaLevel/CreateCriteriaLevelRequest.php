<?php

namespace App\Http\Requests\API\V1\CriteriaLevel;

use Illuminate\Foundation\Http\FormRequest;

class CreateCriteriaLevelRequest extends FormRequest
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
            'question_cd' => 'nullable|string|max:50',
            'criteria_cd' => 'nullable|string|max:50',
            'criteria_id' => 'nullable|integer',
            'level_id' => 'nullable|integer',
            'or_criteria_id' => 'nullable|integer',
            'criteria_type' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:50',
            'or' => 'nullable|string|max:50',
            'is_deleted' => 'nullable|integer|in:0,1',
        ];
    }
}
