<?php

namespace App\Http\Requests\API\V1\Assessment;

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
    public function rules(): array
    {
        return [
            'services.*' => 'distinct|exists:services,id',
	        'name:ar' => 'required',
	        'name:en' => 'required',

	        'pillars' => 'required',
	        'pillars.*.name:en' => 'required',
	        'pillars.*.name:ar' => 'required',
	        'pillars.*.description:en' => 'required',
	        'pillars.*.description:ar' => 'required',

	        'pillars.*.sections' => "required",
	        'pillars.*.sections.*.name:en' => "required",
	        'pillars.*.sections.*.name:ar' => "required",
	        'pillars.*.sections.*.description:en' => "required",
	        'pillars.*.sections.*.description:ar' => "required",

	        'pillars.*.sections.*.questions' => "required",
            'pillars.*.sections.*.questions.*.question:en' => "required",
            'pillars.*.sections.*.questions.*.question:ar' => "required",
            'pillars.*.sections.*.questions.*.title:en' => "required",
            'pillars.*.sections.*.questions.*.title:ar' => "required",
	        'pillars.*.sections.*.questions.*.description:en' => "required",
	        'pillars.*.sections.*.questions.*.description:ar' => "required",
	        'pillars.*.sections.*.questions.*.weight' => "required|numeric|min:0|max:1000",
            'pillars.*.evidences.*.name:en' => "required",
            'pillars.*.evidences.*.name:ar' => "required",
            'pillars.*.evidences.*.description:en' => "required",
            'pillars.*.evidences.*.description:ar' => "required",
        ];
    }
}
