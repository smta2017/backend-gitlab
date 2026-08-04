<?php

namespace App\Http\Requests\API\V1\Campaign;

use Illuminate\Foundation\Http\FormRequest;

class AssignEntitiesRequest extends FormRequest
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
            'entities' => 'required',
            'entities.*' => 'required|exists:entities,id',
        ];
    }
}

