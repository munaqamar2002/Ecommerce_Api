<?php

namespace App\Http\Requests\Version;

use HMsoft\Cms\Http\Requests\MyRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class Update extends MyRequest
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

    public function prepareForValidation()
    {
        $this->merge([
            'id' =>  $this->route()?->originalParameter('version'),
        ]);
    }

    public function messages()
    {
        return trans('versions.validation.update.messages');
    }

    public function attributes()
    {
        return trans('versions.validation.update.attributes');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {

        $rules = [
            'id' => [Rule::exists('applications_version', 'id')],
            'image' => [
                'nullable',
                'file'
            ],
            'is_active' => ['sometimes', 'boolean'],
            'delete_image' => ['boolean'],
            'name' => [
                'string',
                Rule::unique('applications_version', 'name')->ignore($this->id)
            ]
        ];
        return  $rules;
    }
}
