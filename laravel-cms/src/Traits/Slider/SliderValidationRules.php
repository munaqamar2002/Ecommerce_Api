<?php

namespace HMsoft\Cms\Traits\Slider;

use HMsoft\Cms\Models\Slider\SliderTranslation;
use HMsoft\Cms\Enums\SliderTypeEnum;
use Illuminate\Validation\Rule;

trait SliderValidationRules
{
    public function sliderRules(string $case = 'store', string $prefix = '', $mediaRequired = true, $required = true): array
    {
        $p = $prefix ? rtrim($prefix, '.') . '.' : '';
        $id = $this->route()?->originalParameter('slider');

        $commonRules = [
            $p . 'type'             => $required ? [
                'required',
                Rule::in(SliderTypeEnum::values())
            ] : [
                Rule::in(SliderTypeEnum::values())
            ],
            $p . 'is_active'             => ['boolean'],
            $p . 'content_position'      => ['nullable', 'string', Rule::in(['left', 'center', 'right'])],
            $p . 'background_color'      => ['nullable', 'string', 'max:50'],
            $p . 'text_color'            => ['nullable', 'string', 'max:50'],
            $p . 'resource_type'         => ['nullable', 'string'],
            $p . 'resource_id'           => ['nullable', 'max:255'],
            $p . 'delete_media'          => ['nullable', 'boolean'],

            $p . 'from_time'             => ['nullable', 'date'],
            $p . 'to_time'               => ['nullable', 'date', 'after:from_time'],

            $p . 'locales'               => ['nullable', 'array'],
            $p . 'locales.*.locale'      => "required_with:{$p}locales",
            $p . 'locales.*.title'       => ['sometimes', 'nullable', 'string', 'max:255'],
            $p . 'locales.*.sub_title'   => ['nullable', 'string', 'max:255'],
            $p . 'locales.*.button_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            $p . 'locales.*.content'     => ['sometimes', 'nullable', 'string'],
            $p . 'locales.*.url'         => ['sometimes', 'nullable', 'string'],
        ];

        $caseRules = [];
        switch ($case) {
            case 'store':
                $caseRules = [
                    'media_type' => $required && $mediaRequired ? ['required', Rule::in(['image', 'video'])] : [],
                    'media'      => $mediaRequired ? ['required'] : [],
                    'locales'    => ['sometimes', 'array'],
                ];
                break;

            case 'update':

                $caseRules = [
                    'media_type' => ['nullable', Rule::in(['image', 'video'])],
                    'media'      => ['nullable'],

                    'locales'    => ['nullable', 'array'],
                ];


                $localesData = $this->input(rtrim($p, '.')); // نأخذ المصفوفة الأب (مثل slider_data)
                $locales = $prefix ? ($localesData['locales'] ?? []) : ($this->locales ?? []);

                foreach ($locales as $index => $locale) {
                    if (!isset($locale['locale'])) continue;

                    $translation = SliderTranslation::where('slider_id', $id)
                        ->where('locale', $locale['locale'])
                        ->first();

                    if ($translation) {
                        $rules[$p . "locales.$index.locale"][] = Rule::unique('sliders_translations', 'locale')
                            ->where('slider_id', $id)
                            ->ignore($translation->id);
                    }
                }
                // foreach (($this->locales ?? []) as $index => $locale) {
                //     if (!isset($locale['locale'])) continue;

                //     $translation = SliderTranslation::where('slider_id', $id)
                //         ->where('locale', $locale['locale'])
                //         ->first();

                //     if ($translation) {
                //         $caseRules["locales.$index.locale"][] = Rule::unique('sliders_translations', 'locale')
                //             ->where('slider_id', $id)
                //             ->ignore($translation->id);
                //     }
                // }
                break;
        }

        return array_merge($commonRules, $caseRules);
    }
}
