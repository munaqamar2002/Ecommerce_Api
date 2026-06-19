<?php

namespace App\Repositories\Eloquent;

use App\Models\ShippingCompany\ShippingCompany;
use App\Repositories\Contracts\ShippingCompanyRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ShippingCompanyRepository implements ShippingCompanyRepositoryInterface
{
    use HandlesSingleMedia, HasTranslations;

    private string $folder = 'shipping_companies';

    public function __construct(private readonly ShippingCompany $model) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $shippingCompany = $this->model->create(Arr::except($data, ['locales', 'image']));
            $this->syncSingleImage($shippingCompany, $data['image'] ?? null, 'image', false, $this->folder, $shippingCompany->cmsMediaSet);
            $this->syncTranslations($shippingCompany, $data['locales'] ?? null);
            return $shippingCompany->load('translations');
        });
    }

    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {
            $model->update(Arr::except($data, ['locales', 'image', 'delete_image']));
            $this->syncSingleImage($model, $data['image'] ?? null, 'image', (bool)($data['delete_image'] ?? false), $this->folder, $model->cmsMediaSet);
            $this->syncTranslations($model, $data['locales'] ?? null);
            return $model->refresh()->load('translations');
        });
    }

    public function show(Model $model): Model
    {
        return $model->load('translations');
    }

    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    public function bulkDelete(array $ids): bool
    {
        return $this->model->whereIn('id', $ids)->delete();
    }

    public function destroy(Model $model): bool
    {
        return $model->forceDelete();
    }
}
