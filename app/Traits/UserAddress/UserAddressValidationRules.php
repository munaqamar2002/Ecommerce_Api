<?php

namespace App\Traits\UserAddress;

use HMsoft\Cms\Traits\Media\InteractsWithMediaRules;
use Illuminate\Validation\Rule;

trait UserAddressValidationRules
{
    use InteractsWithMediaRules;

    protected $commonRules = [
        'name'        => ['string', 'max:255'],
        'description' => ['string'],
        'latitude'    => ['nullable', 'numeric', 'between:-90,90'],
        'longitude'   => ['nullable', 'numeric', 'between:-180,180'],
        'first_name'    => ['string', 'max:50'],
        'last_name'     => ['string', 'max:50'],
        'phone'         => ['string', 'max:20'], // Allows "+966 55..."
        'city'          => ['string', 'max:100'],
        'address_type'  => ['nullable', 'string', 'max:50'], // Optional
    ];

    private function getStoreRules(): array
    {
        $rules = $this->commonRules;
        $requiredFields = ['name', 'description', 'first_name', 'last_name', 'phone', 'city'];

        foreach ($requiredFields as $field) {
            $rules[$field] = array_merge($rules[$field], ['required']);
        }
        $rules['name'][] = Rule::unique('user_addresses', 'name')
            ->where('user_id', $this->user()->id);

        // $rules['name'] = array_merge($rules['name'], [
        //     'required',
        //     Rule::unique('user_addresses', 'name')
        //     ->where('user_id', $this->user()->id)
        // ]);
        // $rules['description'] = array_merge($rules['description'], [
        //     'required',
        // ]);
        return $rules;
    }

    private function getUpdateRules(): array
    {
        $rules = $this->commonRules;
        // Get the ID of the address being updated from the URL
        $addressId = $this->route()->originalParameter('user_addresses');
        $fields = ['name', 'description', 'first_name', 'last_name', 'phone', 'city', 'address_type'];
        foreach ($fields as $field) {
            $rules[$field] = array_merge($rules[$field], ['sometimes', 'required']);
        }
        $rules['name'][] = Rule::unique('user_addresses', 'name')
            ->where('user_id', $this->user()->id)
            ->ignore($addressId);

        // $rules['name'] = array_merge($rules['name'], [
        //     'sometimes',
        //     'required',
        //     Rule::unique('user_addresses', 'name')
        //     // 1. Ensure we only check names belonging to THIS user
        //     ->where('user_id', $this->user()->id)
        //     // 2. Ignore the address we are currently updating
        //     ->ignore($addressId),
        // ]);
        // $rules['description'] = array_merge($rules['description'], [
        //     'sometimes',
        //     'required',
        // ]);
        return $rules;
    }

    private function getDeleteRules(): array
    {
        return [
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:user_addresses,id'],
        ];
    }
}
