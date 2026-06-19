<?php

namespace HMsoft\Cms\Http\Requests\BusinessSetting;

use HMsoft\Cms\Http\Requests\MyRequest;

class BusinessSettingRequest extends MyRequest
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

    protected function prepareForValidation()
    {
        // نستخدم all() لضمان جلب الملفات والنصوص معاً
        $data = $this->all();
        $imageKeys = $this->getImageKeys();

        foreach ($imageKeys as $key) {
            // التحقق الشامل من القيم الفارغة أو الـ null بكافة أشكالها
            if (array_key_exists($key, $data) && in_array($data[$key], ['', null, 'null'], true)) {
                $data[$key . '_delete_image'] = true;
                unset($data[$key]); // إزالة الحقل حتى لا يفشل الـ Validation
            }
            // معالجة الـ flag العادي إن تم إرساله صراحة
            elseif (isset($data[$key . '_delete_image'])) {
                $data[$key . '_delete_image'] = filter_var($data[$key . '_delete_image'], FILTER_VALIDATE_BOOLEAN);
            }
        }

        $this->replace($data);
    }


    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
        // return $this->isAuthenticated() && $this->getAuthenticatedUser()?->is_admin;
    }


    public function rules(): array
    {
        $fields = config('cms_settings_schema.fields', []);
        $rules = [];

        // جلب القواعد من الـ Config
        foreach ($fields as $key => $config) {
            $fieldRules = $config['rules'] ?? ['string', 'nullable'];
            array_unshift($fieldRules, 'sometimes');
            $rules[$key] = $fieldRules;
        }

        // إضافة قواعد الحذف للصور
        foreach ($this->getImageKeys() as $key) {
            $rules[$key . '_delete_image'] = ['sometimes', 'boolean', 'nullable'];
        }

        return $rules;
    }
}
