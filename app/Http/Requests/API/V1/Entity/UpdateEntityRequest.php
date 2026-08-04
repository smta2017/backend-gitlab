<?php

namespace App\Http\Requests\API\V1\Entity;

use App\Rules\IdNumberRule;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEntityRequest extends FormRequest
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
    public function checkEmail($user, $requestData)
    {
        $email = $requestData['email'];
        return [
            'email' => [
                'required',
                Rule::unique('users')->ignore($user->id),
            ],
        ];
    }
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $segments = $this->segments();
        $id = $segments[sizeof($segments) - 1];

        return [
            'code' => 'required|unique:entities,code,' . $id,
            'employees_number' => 'required|numeric|max:1000000|min:0',
            'name:en' => 'required|max:255|unique:entity_translations,name,' . $id . ',entity_id',
            'name:ar' => 'required|max:255|unique:entity_translations,name,' . $id . ',entity_id',
            'address:en' => 'required',
            'address:ar' => 'required',
            'shortname:en' => 'required',
            'shortname:ar' => 'required',
            'onboarding_date' => 'required|date|before_or_equal:' . Carbon::today(),
            // 'email' => 'required_with:first_name,last_name|email|unique:users',
            'first_name' => 'required_with:email,last_name',
            'last_name' => 'required_with:email,first_name',
            'id_number' => [
                'required',
                new IdNumberRule(),
                'numeric',
                'digits:10',
            ],
            'advisor.email' => 'nullable|email',
            'entity_type_id' => 'required|exists:entity_types,id',
        ];
    }
}
