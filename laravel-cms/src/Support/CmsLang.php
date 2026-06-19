<?php

namespace HMsoft\Cms\Support;

use HMsoft\Cms\Models\Lang;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class CmsLang
{
    public function translate($key = null, $replace = [], $locale = null)
    {
        $locale = $locale ?? $this->getDefaultLanguage();
        return trans($key, $replace, $locale);
    }

    public function getDefaultLanguage(): string
    {
        if (strpos(url()->current(), '/api')) {
            return App::getLocale();
        }

        if (session()->has('locale')) {
            return session('locale');
        }

        $config = app(CmsConfig::class);
        $data = Lang::where('id', $config->getWebConfig('system_default_lang'))->first();
        
        if ($data) {
            session()->put('local', $data->locale);
            Session::put('direction', $data->direction);
            return $data->locale;
        }

        return 'en';
    }

    public function getLocaleDirection($locale = null): string
    {
        $locale = $locale ?? App::getLocale();
        $rtlLocales = ['ar', 'he', 'fa', 'ur'];
        return in_array($locale, $rtlLocales) ? 'rtl' : 'ltr';
    }
}
