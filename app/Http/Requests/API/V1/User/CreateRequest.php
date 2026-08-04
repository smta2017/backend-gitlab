<?php

namespace App\Http\Requests\API\V1\User;

use App\Rules\IdNumberRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enums\Role;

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
            'id_number' =>  [
                'required',
                'numeric',
                new IdNumberRule(),
                'digits:10',
                'unique:users',

            ],
            'first_name' => 'required|string|max:255|regex:/^[^<>]*$/',
            'last_name' => 'required|string|max:255|regex:/^[^<>]*$/',
            'email' => 'required|email|unique:users|max:255|regex:/^[^<>]*$/',
            'role_id' => 'required|exists:roles,id',
            'expertise_segment' => 'required_if:role_id,'.Role::ASSESSOR,
        ];
    }
}
