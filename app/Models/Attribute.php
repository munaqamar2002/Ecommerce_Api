<?php

namespace App\Models;

use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Models\Shared\Attribute as SharedAttribute;
use Illuminate\Support\Collection;


class Attribute extends SharedAttribute implements Activable
{


    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }

    public function defineSortableAttributes(): array
    {
        $baseColumns = parent::defineSortableAttributes();

        $relatedAttributes = [
            'translations.title',
            'title',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }
}
