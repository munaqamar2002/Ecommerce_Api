<?php

namespace HMsoft\Cms\Traits\Translations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

trait HasTranslations
{

    /**
     * Initialize the HasTranslations trait.
     *
     * @return void
     */
    public function initializeHasTranslations()
    {
        $this->with[] = 'translations';
    }

    /**
     * Get the translations for the model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translations()
    {
        return $this->hasMany($this->getTranslationModelName(), $this->getTranslationRelationKey());
    }


    /**
     * Sync translations for a given attachment model (e.g., Feature, Download).
     *
     * @param Model $model The attachment instance.
     * @param array|null $localesData The array of translation data.
     * @return void
     */
    public function syncTranslations(Model $model, ?array $localesData = null): void
    {

        if ($localesData === null) return;
        if (!method_exists($model, 'translations')) {
            return;
        }

        $locales = collect($localesData)->pluck('locale')->toArray();
        $model->translations()
            ->whereNotIn('locale', $locales)
            ->delete();

        foreach ($localesData ?? [] as $localeData) {
            $model->translations()->updateOrCreate(
                ['locale' => $localeData['locale']],
                Arr::except($localeData, 'locale')
            );
        }
    }


    /**
     * Get the translation model name.
     *
     * @return string
     */
    public function getTranslationModelName(): string
    {
        return get_class($this) . 'Translation';
    }


    /**
     * Get the translation relation key.
     *
     * @return string
     */
    public function getTranslationRelationKey(): string
    {
        return Str::snake(Str::singular($this->getTable())) . '_id';
    }
}
