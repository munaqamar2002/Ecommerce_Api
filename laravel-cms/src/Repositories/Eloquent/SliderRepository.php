<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\Slider\Slider;
use HMsoft\Cms\Repositories\Contracts\SliderRepositoryInterface;
use HMsoft\Cms\Traits\Media\HandlesSingleMedia;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SliderRepository implements SliderRepositoryInterface
{
    use HandlesSingleMedia, HasTranslations;

    private string $folder = 'sliders';

    public function __construct(
        private readonly Slider $model,
    ) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $model = $this->model->create(Arr::except($data, ['locales', 'media', 'delete_media']));

            $this->handleMedia($model, $data);

            if (method_exists($this, 'syncTranslations')) {
                $this->syncTranslations($model, $data['locales'] ?? null);
            }

            return $this->show($model->refresh());
        });
    }

    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {

            $updateData = Arr::except($data, ['locales', 'media', 'delete_media']);

            if (isset($data['resource_type']) && $data['resource_type'] == 'none') {
                $data['resource_type'] = null;
                $data['resource_id'] = null;
            }

            $model->update($updateData);

            $this->handleMedia($model, $data);

            if (method_exists($this, 'syncTranslations')) {
                $this->syncTranslations($model, $data['locales'] ?? null);
            }

            return $this->show($model->refresh());
        });
    }

    /**
     * معالجة الميديا بذكاء مع الاستنتاج التلقائي للحذف (Auto-Replace)
     */
    // private function handleMedia(Model $model, array $data): void
    // {
    //     $hasMedia = array_key_exists('media', $data);
    //     $mediaValue = $data['media'] ?? null;

    //     // 🌟 السحر هنا: الحذف يكون (true) إذا تم طلبه صراحة، أو إذا تم إرسال ميديا جديدة للاستبدال
    //     $explicitDelete = isset($data['delete_media']) && filter_var($data['delete_media'], FILTER_VALIDATE_BOOLEAN);
    //     $deleteMedia = $explicitDelete || ($hasMedia && $mediaValue !== null);

    //     // 1. إذا تم إرسال ميديا وكانت عبارة عن "نص" (رابط خارجي مثل يوتيوب)
    //     if ($hasMedia && is_string($mediaValue)) {
    //         // نحذف الملف الفيزيائي القديم فوراً لتوفير المساحة
    //         $this->syncSingleImage($model, null, 'media', true, $this->folder, $model->cmsMediaSet);

    //         // نحفظ الرابط النصي ونحدث النوع
    //         $model->update([
    //             'media'      => $mediaValue,
    //             'media_type' => 'video'
    //         ]);
    //     }
    //     // 2. إذا تم إرسال ملف (File) أو كان الطلب هو مسح الميديا فقط (explicitDelete)
    //     elseif ($hasMedia || $explicitDelete) {
    //         $this->syncSingleImage($model, $mediaValue, 'media', $deleteMedia, $this->folder, $model->cmsMediaSet);

    //         // تحديث النوع إلى صورة إذا كان المرفق ملفاً حقيقياً
    //         if ($mediaValue && !is_string($mediaValue)) {
    //             $model->update(['media_type' => 'image']);
    //         }
    //         // إذا كان الطلب مسحاً كاملاً للميديا، نقوم بتصفير النوع أيضاً
    //         elseif ($explicitDelete && empty($mediaValue)) {
    //             $model->update(['media_type' => null]);
    //         }
    //     }
    // }
    /**
     * معالجة الميديا بذكاء مع الاستنتاج التلقائي للحذف (Auto-Replace)
     */
    private function handleMedia(Model $model, array $data): void
    {
        $hasMedia = array_key_exists('media', $data);
        $mediaValue = $data['media'] ?? null;

        // 🌟 السحر هنا: الحذف يكون (true) إذا تم طلبه صراحة، أو إذا تم إرسال ميديا جديدة للاستبدال
        $explicitDelete = isset($data['delete_media']) && filter_var($data['delete_media'], FILTER_VALIDATE_BOOLEAN);
        $deleteMedia = $explicitDelete || ($hasMedia && $mediaValue !== null);

        // 1. إذا تم إرسال ميديا وكانت عبارة عن "نص" (رابط خارجي مثل يوتيوب)
        if ($hasMedia && is_string($mediaValue)) {
            // نحذف الملف الفيزيائي القديم فوراً لتوفير المساحة
            $this->syncSingleImage($model, null, 'media', true, $this->folder, $model->cmsMediaSet);

            // نحفظ الرابط النصي ونحدث النوع
            $model->update([
                'media'      => $mediaValue,
                'media_type' => 'video'
            ]);
        }
        // 2. إذا تم إرسال ملف (File) أو كان الطلب هو مسح الميديا فقط (explicitDelete)
        elseif ($hasMedia || $explicitDelete) {
            $this->syncSingleImage($model, $mediaValue, 'media', $deleteMedia, $this->folder, $model->cmsMediaSet);

            // تحديث النوع بناءً على الملف المرفوع
            if ($mediaValue && $mediaValue instanceof \Illuminate\Http\UploadedFile) {
                // جلب نوع الملف (MIME Type) مثل: video/mp4 أو image/jpeg
                $mimeType = $mediaValue->getMimeType();

                // التحقق مما إذا كان نوع الملف يبدأ بكلمة video
                if (str_starts_with($mimeType, 'video/')) {
                    $model->update(['media_type' => 'video']);
                } else {
                    // افتراضياً نعتبره صورة إذا لم يكن فيديو
                    $model->update(['media_type' => 'image']);
                }
            }
            // إذا كان الطلب مسحاً كاملاً للميديا، نقوم بتصفير النوع أيضاً
            elseif ($explicitDelete && empty($mediaValue)) {
                $model->update(['media_type' => null]);
            }
        }
    }

    public function show(Model $model): Model
    {
        return $model->load(['translations']);
    }

    public function delete(Model $model): bool
    {
        return $this->destroy($model);
    }

    public function destroy(Model $model): bool
    {
        return $model->delete();
    }

    public function bulkDelete(array $ids): bool
    {
        return DB::transaction(function () use ($ids) {
            $sliders = $this->model->whereIn('id', $ids)->get();
            foreach ($sliders as $slider) {
                $this->delete($slider);
            }
            return true;
        });
    }
}
