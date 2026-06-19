<?php

namespace HMsoft\Cms\Support;

class CmsNumber
{
    /**
     * تنسيق الأرقام الكبيرة مع إضافة لاحقة (K, M, B).
     */
    public static function format(string $value): array
    {
        $number = (int) $value;
        $suffix = '';
        $formatted_value = $number;

        if ($number >= 1000000000) {
            $formatted_value = round($number / 1000000000, 1);
            $suffix = 'B';
        } elseif ($number >= 1000000) {
            $formatted_value = round($number / 1000000, 1);
            $suffix = 'M';
        } elseif ($number >= 1000) {
            $formatted_value = round($number / 1000, 1);
            $suffix = 'K';
        }

        return [
            'value' => $formatted_value,
            'suffix' => $suffix
        ];
    }
}
