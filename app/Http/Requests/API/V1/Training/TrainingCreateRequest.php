<?php

 namespace App\Http\Requests\API\V1\Training;

use Illuminate\Foundation\Http\FormRequest;

class TrainingCreateRequest extends FormRequest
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
            'training.*.year' => 'required',
            'training.*.section'=> 'required',
			"training.*.type"=> 'required',
			"training.*.number_of_attendees"=> 'required',
            "training.*.number_of_hours"=> 'required',

            ];
    }
}
