<?php

namespace App\Http\Requests\API\V1\Entity;

use App\Rules\IdNumberRule;
use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;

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
            'code' => 'required|unique:entities|max:255',
            'employees_number' => 'required|numeric|max:1000000|min:0',
            'name:en' => 'required|max:255|unique:entity_translations,name',
            'name:ar' => 'required|max:255|unique:entity_translations,name',
            'address:en' => 'required',
            'address:ar' => 'required',
            'shortname:en' => 'required',
            'shortname:ar' => 'required',
            'onboarding_date' => 'required|date|before_or_equal:' . Carbon::today(),
            'email' => 'required|email|unique:users',
            'id_number' => [
                'required',
                'numeric',
                new IdNumberRule(),
                'digits:10',
                'unique:users',

            ],
            'first_name' => 'required|max:255',
            'last_name' => 'required|max:255',
            'entity_type_id' => 'required|exists:entity_types,id',
        ];
    }
}
