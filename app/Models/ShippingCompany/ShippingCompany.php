<?php

namespace App\Models\ShippingCompany;

use App\Models\GeneralModel;
use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ShippingCompany extends GeneralModel implements Activable
{
    use HasCmsMedia;

    protected $table = "shipping_companies";
    protected $guarded = ['id'];
    protected array $cmsMediaFields = ['image'];
    public string $cmsMediaSet = 'shipping_companies';


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'sort_number' => 'integer',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ShippingCompanyTranslation::class, 'shipping_company_id');
    }

    public function translation()
    {
        return $this->hasOne(ShippingCompanyTranslation::class, 'shipping_company_id')
            ->where('locale', app()->getLocale());
    }

    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }

    public function getRelationshipsExtra(): array
    {
        return [
            'translations' => 'translations',
            'translation' => 'translation',
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {
        return [
            'name' => 'translation.name',
            'image_url' => 'image',
        ];
    }

    public function getFilterableExtra(): array
    {
        return [
            'translation.name',
            'name',
        ];
    }

    public function getSortableExtra(): array
    {
        return [
            'name',
            'sort_number',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['name'],
        ];
    }
}
