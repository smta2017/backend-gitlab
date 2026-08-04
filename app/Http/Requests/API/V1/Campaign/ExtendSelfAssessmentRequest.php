<?php

namespace App\Http\Requests\API\V1\Campaign;

use Illuminate\Foundation\Http\FormRequest;

class ExtendSelfAssessmentRequest extends FormRequest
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
            'self_assessment_end_date' => 'required|date'
        ];
    }
}

