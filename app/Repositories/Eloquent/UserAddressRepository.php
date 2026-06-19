<?php

namespace App\Repositories\Eloquent;

use App\Models\UserAddress\UserAddress;
use App\Repositories\Contracts\UserAddressRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UserAddressRepository implements UserAddressRepositoryInterface
{
    use HandlesSingleMedia;


    public function __construct(private readonly UserAddress $model) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $userAddress = $this->model->create($data);
            return $userAddress;
        });
    }

    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {
            $model->update($data);
            return $model->refresh();
        });
    }

    public function show(Model $model): Model
    {
        return $model;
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
