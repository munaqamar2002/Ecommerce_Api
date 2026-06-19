<?php

namespace HMsoft\Cms\Http\Requests\BusinessSetting;

use HMsoft\Cms\Http\Requests\MyRequest;

class UpdateAllBusinessSettingRequest extends MyRequest
{
    protected function getImageKeys(): array
    {
        $fields = config('cms_settings_schema.fields', []);
        $imageKeys = [];
        foreach ($fields as $key => $config) {
            if (isset($config['type']) && in_array($config['type'], ['image', 'file'])) {
                $imageKeys[] = $key;
            }
        }
        return $imageKeys;
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // نستخدم all() لضمان جلب الملفات والنصوص معاً
        $data = $this->all();
        $imageKeys = $this->getImageKeys();

        // معالجة المصفوفات نظراً لأن هذا الـ Request يستقبل Array of settings
        foreach ($data as $index => $item) {
            if (is_array($item)) {
                foreach ($imageKeys as $key) {
                    // التحقق الشامل من القيم الفارغة أو الـ null بكافة أشكالها داخل المصفوفة
                    if (array_key_exists($key, $item) && in_array($item[$key], ['', null, 'null'], true)) {
                        $data[$index][$key . '_delete_image'] = true;
                        unset($data[$index][$key]);
                    } elseif (isset($item[$key . '_delete_image'])) {
                        $data[$index][$key . '_delete_image'] = filter_var($item[$key . '_delete_image'], FILTER_VALIDATE_BOOLEAN);
                    }
                }
            }
        }

        $this->replace($data);
    }

    public function rules(): array
    {
        $fields = config('cms_settings_schema.fields', []);

        $rules = [
            '*' => ['required', 'array'],
        ];

        foreach ($fields as $key => $config) {
            $fieldRules = $config['rules'] ?? ['string', 'nullable'];
            array_unshift($fieldRules, 'sometimes');
            $rules["*.$key"] = $fieldRules;
        }

        foreach ($this->getImageKeys() as $key) {
            $rules["*.$key" . "_delete_image"] = ['sometimes', 'boolean', 'nullable'];
        }

        return $rules;
    }

    public function messages()
    {
        $file = 'cms.business_settings.validation.update_all.messages';
        return is_array(trans($file)) ? trans($file) : [];
    }

    public function attributes()
    {
        $file = 'cms.business_settings.validation.update_all.attributes';
        return is_array(trans($file)) ? trans($file) : [];
    }
}
