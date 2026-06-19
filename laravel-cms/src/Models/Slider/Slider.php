<?php

namespace HMsoft\Cms\Models\Slider;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Class Slider
 * * @property int $id
 * @property string|null $image
 * @property bool $is_active
 * @property string $type
 * @property string|null $resource_type
 * @property int|null $resource_id
 * @property string|null $background_color
 * @property string|null $text_color
 * @property string $content_position
 * @property string|null $video_url
 * @property \Carbon\Carbon|null $from_time
 * @property \Carbon\Carbon|null $to_time
 * @property int $sort_number
 */
class Slider extends GeneralModel
{
    use HasCmsMedia; // تفعيل تريت الميديا الموحد

    protected $table = "sliders";

    protected $guarded = ['id'];
    protected $appends = ['media_url'];
    // إضافة مسار الصورة كخاصية تلقائية عند جلب البيانات
    protected array $cmsMediaFields = ['media'];
    public string $cmsMediaSet = 'sliders';

    /**
     * تحويل الأنواع تلقائياً
     */
    protected function casts(): array
    {
        return [
            'id'          => 'integer',
            'sort_number' => 'integer',
            'is_active'   => 'boolean', // تم التعديل من status
            'from_time'   => 'datetime',
            'to_time'     => 'datetime',
            'created_at'  => 'datetime',
            'updated_at'  => 'datetime',
        ];
    }


    public function getMorphClass(): string
    {
        return 'slider';
    }

    /*
    |--------------------------------------------------------------------------
    | AutoFilterable & Field Selection Implementation
    |--------------------------------------------------------------------------
    */


    public function getTerminalPaths(): array
    {
        return [
            'translations',
            'resource',
        ];
    }


    /**
     * EN: Define dependencies for virtual fields to ensure columns are selected.
     * AR: تعريف تبعيات الحقول الوهمية لضمان جلب الأعمدة المطلوبة من قاعدة البيانات.
     */
    protected function getVirtualFieldsDependenciesExtra(): array
    {
        return [
            // عند طلب styles، يجب جلب هذه الأعمدة الثلاثة
            'styles'   => ['background_color', 'text_color', 'content_position'],

            // عند طلب media، يجب جلب الأعمدة الأصلية للصورة ونوعها
            'media'    => ['media', 'media_type'],

            // عند طلب schedule، نحتاج أوقات العرض
            'schedule' => ['from_time', 'to_time'],

            // عند طلب texts، نحتاج علاقة الترجمات
            'texts'    => ['translations'],
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        return [
            'id'               => 'id',
            'type'             => 'type',
            'is_active'        => 'is_active',
            'sort_number'      => 'sort_number',
            'resource_type'    => 'resource_type',
            'resource_id'      => 'resource_id',

            // خصائص التصميم المباشرة الجديدة
            'styles'           => 'background_color,text_color,content_position',
            'background_color' => 'background_color',
            'text_color'       => 'text_color',
            'content_position' => 'content_position',

            'from_time'        => 'from_time',
            'to_time'          => 'to_time',
            'sort_number'      => 'sort_number',
            'created_at'       => 'created_at',
            'updated_at'       => 'updated_at',

            // حقول الترجمات
            'title'            => 'translations.title',
            'sub_title'        => 'translations.sub_title',
            'button_text'      => 'translations.button_text',
            'content'          => 'translations.content',
            'url'              => 'translations.url',

            'media'            => 'media,media_type',
            'schedule'         => 'from_time,to_time',
            'resource'         => 'resource_type,resource_id',
            'media.url'        => 'media',
            'media.media_type' => 'media_type',

            'styles' => 'background_color,text_color,content_position',
            // 🎨 هنا السر: ربط الحقول المطلوبة في الـ API بأسماء الأعمدة الحقيقية 🎨
            'styles.background_color' => 'background_color',
            'styles.text_color'       => 'text_color',
            'styles.content_position' => 'content_position',

            // 📝 حقول الترجمات
            'texts.title'       => 'translations.title',
            'texts.sub_title'   => 'translations.sub_title',
            'texts.button_text' => 'translations.button_text',
            'texts.content'     => 'translations.content',
            'texts.url'         => 'translations.url',

            'created_at'       => 'created_at',
            'updated_at'       => 'updated_at',
        ];
    }

    public function defineFilterableAttributes(): array
    {
        // تم تحديث الحقول المسموح فلترتها
        return ['is_active', 'type', 'resource_type', 'resource_id', 'created_at'];
    }

    public function defineSortableAttributes(): array
    {
        return ['id', 'sort_number', 'created_at', 'from_time'];
    }

    public function defineRelationships(): array
    {
        return [
            'translations' => 'translations',
            'resource'     => 'resource',
        ];
    }

    public function defineGlobalSearchTranslationAttributes(): array
    {
        return ['title', 'content', 'sub_title'];
    }

    public function defineTranslationTableName(): ?string
    {
        return 'sliders_translations';
    }

    public function defineForeignKeyInTranslationTable(): ?string
    {
        return 'slider_id';
    }

    /*
    |--------------------------------------------------------------------------
    | Attributes & Relations
    |--------------------------------------------------------------------------
    */

    /**
     * العلاقة السحرية (Polymorphic) لأي موديل
     */
    public function resource(): MorphTo
    {
        return $this->morphTo('resource');
    }


    public function translations(): HasMany
    {
        return $this->hasMany(SliderTranslation::class, 'slider_id');
    }

    public function translation()
    {
        return $this->hasOne(SliderTranslation::class, 'slider_id')
            ->where('locale', app()->getLocale());
    }

    public function mediaUrl(): Attribute
    {
        $cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
        $cmsFile = app(\HMsoft\Cms\Support\CmsFile::class);

        return new Attribute(
            get: function () use ($cmsConfig, $cmsFile) {
                if (!$this->media) return null;
                if ($this->media_type === 'youtube' || filter_var($this->media, FILTER_VALIDATE_URL)) {
                    return $this->media;
                }
                $cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
                $cmsFile = app(\HMsoft\Cms\Support\CmsFile::class);
                return $cmsFile->storageDisk('public')->url($cmsConfig->imageDir('sliders') . "/" . $this->media);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query)
    {
        $query->where('is_active', true); // تم التحديث من status
    }

    public function scopeActiveInPeriod(Builder $query)
    {
        $now = now();
        return $query->where('is_active', true) // تم التحديث من status
            ->where(function ($q) use ($now) {
                $q->where(function ($sub) use ($now) {
                    $sub->whereNull('from_time')->whereNull('to_time');
                })->orWhere(function ($sub) use ($now) {
                    $sub->where('from_time', '<=', $now)->where('to_time', '>=', $now);
                });
            });
    }
}
