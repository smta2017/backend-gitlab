<?php

namespace App\Http\Requests\API\V1\User;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->route('id') ?? $this->route('user');

           return [
            'first_name' => ['sometimes','required','string','max:255','not_regex:/<(?:.|\n)*?>/m'],
            'last_name' => ['sometimes','required','string','max:255','not_regex:/<(?:.|\n)*?>/m'],
            'email' => ['sometimes', 'required', 'email', 'unique:users,email,' . $userId, 'not_regex:/<(?:.|\n)*?>/m'],
            'id_number' => ['sometimes','nullable','numeric','digits:10','unique:users,id_number,' . $userId],
            'role_id' => 'sometimes|required|exists:roles,id',
            'notes' => ['sometimes','nullable','string','max:5000','not_regex:/<(?:.|\n)*?>/m'],
        ];
    }
}

