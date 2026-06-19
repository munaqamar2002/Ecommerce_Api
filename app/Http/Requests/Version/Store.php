<?php

namespace App\Http\Requests\Version;

use HMsoft\Cms\Http\Requests\MyRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class Store extends MyRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return Auth::user()->is_admin;
    }

    public function messages()
    {
        return trans('versions.validation.store.messages');
    }

    public function attributes()
    {
        return trans('versions.validation.store.attributes');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'image' => [
                'nullable',
                'file'
            ],
            'name' => [
                'required',
                Rule::unique('applications_version', 'name')
            ],
        ];


        return  $rules;
    }
}
