<?php

namespace App\Http\Requests;

use HMsoft\Cms\Http\Requests\BusinessSetting\UpdateAllBusinessSettingRequest;
use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\OurValue\OurValueValidationRules;

class AboutUpdateRequest extends MyRequest
{
    use OurValueValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * جلب مفاتيح الصور الخاصة بالإعدادات من الـ Config مباشرة
     * لم يعد هناك حاجة لإضافة أي مفتاح يدوياً هنا!
     */
    protected function getSettingsImageKeys(): array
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

    protected function prepareForValidation(): void
    {
        // 1. معالجة قسم الـ Settings بالكامل ديناميكياً
        // $settings = $this->input('settings', []);

        // 1. استخدام all() بدلاً من input() لضمان جلب النصوص والملفات المرفوعة معاً
        $data = $this->all();

        // 2. معالجة قسم الـ Settings
        $settings = $data['settings'] ?? [];

        if (is_array($settings)) {
            $imageKeys = $this->getSettingsImageKeys();

            foreach ($imageKeys as $key) {
                $flag = "{$key}_delete_image";

                if (array_key_exists($key, $settings) && $settings[$key] === '') {
                    $settings[$flag] = true;
                    unset($settings[$key]);
                } elseif (isset($settings[$flag])) {
                    $settings[$flag] = filter_var($settings[$flag], FILTER_VALIDATE_BOOLEAN);
                }
            }
            $this->merge(['settings' => $settings]);
        }

        // 2. معالجة صورة قسم الـ About
        $about = $data['about'] ?? [];
        if (is_array($about)) {
            if (array_key_exists('image', $about) && $about['image'] === '') {
                $about['delete_image'] = true;
                unset($about['image']);
            } elseif (isset($about['delete_image'])) {
                $about['delete_image'] = filter_var($about['delete_image'], FILTER_VALIDATE_BOOLEAN);
            }
            $this->replace($data);
            // $this->merge(['about' => $about]);
        }
    }

    public function rules(): array
    {
        $rules = [
            // == 1. About ==
            'about' => ['sometimes', 'array'],
            'about.image' => ['nullable', 'file'],
            'about.delete_image' => ['nullable', 'boolean'],
            'about.locales' => ['sometimes', 'array', 'min:1'],
            'about.locales.*.locale' => ['required_with:about.locales', 'string'],
            'about.locales.*.content' => ['required', 'string'],
            'about.locales.*.short_content' => ['nullable', 'string'],

            // == 2. Mission ==
            'mission' => ['sometimes', 'array'],
            'mission.locales' => ['sometimes', 'array', 'min:1'],
            'mission.locales.*.locale' => ['required_with:mission.locales', 'string'],
            'mission.locales.*.content' => ['required', 'string'],

            // == 3. Our Values ==
            'our_values' => ['sometimes', 'array'],

            // == 4. Settings ==
            'settings' => ['nullable', 'array'],
            // تم إزالة sham_cach_qr من هنا لأنه سيُجلب ديناميكياً في السطور القادمة!
        ];

        // دمج قواعد Our Values
        $rules = array_merge($rules, $this->ourValueRules('update', 'our_values.', false));

        // دمج قواعد Business Settings ديناميكياً من الـ Request الأساسي
        $businessRequest = new UpdateAllBusinessSettingRequest();
        $businessRules = $businessRequest->rules();

        foreach ($businessRules as $key => $rule) {
            if ($key === '*') continue;

            // تحويل *.field إلى settings.field
            $newKey = str_replace('*.', 'settings.', $key);
            $rules[$newKey] = $rule;
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'about.locales.*.content' => 'محتوى "عن الشركة"',
            'mission.locales.*.content' => 'محتوى "المهمة"',
            'our_values.*.locales.*.title' => 'عنوان القيمة',
            'settings.company_email' => 'البريد الإلكتروني للشركة',
        ];
    }
}
