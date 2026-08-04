<?php
/**
 * Created by PhpStorm.
 * User: asaed
 * Date: 1/22/19
 * Time: 1:50 PM
 */

namespace App\Http\Requests\API\V1\Campaign;

use Illuminate\Foundation\Http\FormRequest;


class SaveInductionRequest extends FormRequest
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
            'induction_meeting_date' => 'required|date',
            'induction_meeting_attendees' => 'required',
            //'induction_meeting_file' => 'file'
        ];
    }
}