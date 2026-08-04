<?php

namespace App\Http\Requests\API\V1\Campaign;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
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
            'name:en' => 'required',
            'name:ar' => 'required',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:'.Carbon::today(),
            'self_assessment_duration' => 'required|integer|min:0|max:1000',
            'assessment_id' => 'required|exists:assessments,id'
        ];
    }
}

