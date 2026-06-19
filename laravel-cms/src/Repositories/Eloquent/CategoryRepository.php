<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\Shared\Category;
use HMsoft\Cms\Repositories\Contracts\CategoryRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use HMsoft\Cms\Facades\CMSMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CategoryRepository implements CategoryRepositoryInterface
{
    use HandlesSingleMedia, HasTranslations;

    private string $folder = 'categories';

    public function __construct(
        private readonly Category $model,
    ) {}


    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $data['parents_id'] = $this->generateParentsId($data['parent_id'] ?? null);
            $model = $this->model->create(Arr::except($data, ['locales', 'image', 'delete_image']));

            // مزامنة الميديا مع المجلد وطقم الأحجام المخصص
            $this->syncSingleImage(
                $model,
                $data['image'] ?? null,
                'image',
                (bool)($data['delete_image'] ?? false),
                $this->folder,
                $model->cmsMediaSet
            );

            if (method_exists($this, 'syncTranslations')) {
                $this->syncTranslations($model, $data['locales'] ?? null);
            }

            return $this->show($model->refresh());
        });
    }

    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {

            $oldParentId = $model->parent_id;
            $newParentId = $data['parent_id'] ?? null;

            // إذا تغير الأب، يجب إعادة حساب المسار وتحديث الأبناء
            if ($oldParentId != $newParentId) {
                $data['parents_id'] = $this->generateParentsId($newParentId);

                // تحديث الأبناء (هنا السحر)
                $this->updateDescendantsPath($model, $data['parents_id']);
            }

            $model->update(Arr::except($data, ['locales', 'type', 'delete_image', 'image', 'delete_image']));

            if (method_exists($this, 'syncTranslations')) {
                $this->syncTranslations($model, $data['locales'] ?? null);
            }

            $this->syncSingleImage(
                $model,
                $data['image'] ?? null,
                'image',
                (bool)($data['delete_image'] ?? false),
                $this->folder,
                $model->cmsMediaSet
            );

            return $this->show($model->refresh());
        });
    }

    public function show(Model $model): Model
    {
        // return $model->load(['translations', 'cmsMedia']);
        return $model->load(['translations']);
    }

    public function delete(Model $model): bool
    {
        return $this->destroy($model);
    }

    public function destroy(Model $model): bool
    {
        $model->delete();
        return true;
    }
    /**
     * الحذف الجماعي المطور (نظيف وذكي)
     */
    public function bulkDelete(array $ids): bool
    {
        return DB::transaction(function () use ($ids) {
            // 1. جلب كل الفئات المستهدفة مع أبنائها في استعلام واحد
            $query = $this->model->whereIn('id', $ids);
            foreach ($ids as $id) {
                $query->orWhere('parents_id', 'LIKE', "%," . $id . ",%");
            }

            // جلب البيانات مع علاقة الميديا لتقليل الاستعلامات (Eager Loading)
            $categories = $query->with('cmsMedia')->get();

            if ($categories->isEmpty()) return false;

            $allPaths = [];
            $allCategoryIds = $categories->pluck('id')->toArray();
            $mediaIds = [];

            foreach ($categories as $category) {
                // أ. جمع مسارات الصور من الأعمدة المباشرة
                if (!empty($category->image)) {
                    $allPaths[] = $category->image;
                }

                // ب. جمع مسارات ومعرفات الميديا من الجدول المنفصل
                foreach ($category->cmsMedia as $medium) {
                    $allPaths[] = $medium->file_path;
                    $mediaIds[] = $medium->id;
                }
            }

            // 2. تنظيف الملفات الفيزيائية بضربة واحدة عبر الفاشاد المطوّر
            CMSMedia::deleteFiles($allPaths);

            // 3. حذف سجلات الميديا من قاعدة البيانات (Mass Delete)
            if (!empty($mediaIds)) {
                DB::table('media')->whereIn('id', $mediaIds)->delete();
            }

            // 4. حذف كل الفئات من قاعدة البيانات (Mass Delete)
            return $this->model->whereIn('id', $allCategoryIds)->delete() > 0;
        });
    }

    public function generateParentsId($parentId): ?string
    {
        if (!$parentId) return null;
        $parent = $this->model->find($parentId);
        if (!$parent) return null;
        $path = $parent->parents_id ?: ',';
        return $path . $parent->id . ',';
    }

    public function updateDescendantsPath($category, $newParentPath)
    {
        $newPathForChildren = ($newParentPath ?: ',') . $category->id . ',';
        $descendants = $this->model->where('parents_id', 'LIKE', "%," . $category->id . ",%")->get();

        foreach ($descendants as $descendant) {
            $relativeOldPath = explode(',' . $category->id . ',', $descendant->parents_id)[1] ?? '';
            $descendant->update([
                'parents_id' => $newPathForChildren . $relativeOldPath
            ]);
        }
    }
}
