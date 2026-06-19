<?php

namespace App\Models\Item;

use App\Http\Resources\ItemResource;
use App\Models\Brand\Brand;
use App\Models\Rating;
use App\Models\GeneralModel;
use HMsoft\Cms\Contracts\Sliderable;
use App\Models\OrderItem;
use App\Models\Slider;
use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Models\Shared\Attribute as CustomAttribute;
use HMsoft\Cms\Models\Shared\Category;
use HMsoft\Cms\Traits\Attributes\HasAttributeValues;
use HMsoft\Cms\Traits\Categories\Categorizable;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class Item extends GeneralModel implements Sliderable, Activable
{
    use
        Categorizable,
        HasAttributeValues,
        HasTranslations,
        HasCmsMedia;

    protected $table = 'items';

    protected $guarded = ['id'];

    protected array $cmsMediaFields = ['icon'];

    protected function casts(): array
    {
        return [
            'type' => 'string',
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_featured' => 'boolean',
            'is_best_selling' => 'boolean',
            'manage_stock' => 'boolean',
            'is_virtual' => 'boolean',
            'is_active' => 'boolean',
            'is_resent' => 'boolean',
            'is_favorite' => 'boolean',
            'is_out_of_stock' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'created_by' => 'integer',
            'updated_by' => 'integer',
            'sort_number' => 'integer',
            'minimum_order_qty' => 'integer',
            'discount' => 'integer',
        ];
    }

    public function getMorphClass()
    {
        // استخدام 'items' ليتطابق مع CmsRoute و morph_map
        return 'items';
    }


    public function translations(): HasMany
    {
        return $this->hasMany(ItemTranslation::class, 'item_id');
    }

    public function translation()
    {
        return $this->hasOne(ItemTranslation::class, 'item_id')
            ->where('locale', app()->getLocale());
    }




    // =================================================================
    // Translations Settings
    // =================================================================

    public function getTranslationModelName(): string
    {
        return ItemTranslation::class;
    }

    public function getTranslationRelationKey(): string
    {
        return 'item_id';
    }


    // =================================================================
    // E-COMMERCE RELATIONS
    // =================================================================

    /**
     * جلب جميع التوليفات (Variants) للمنتج
     */
    public function variations(): HasMany
    {
        return $this->hasMany(ItemVariation::class);
    }

    /**
     * جلب جميع مجموعات الإضافات (Addons) للمنتج
     */
    public function addons(): HasMany
    {
        return $this->hasMany(ItemAddon::class);
    }

    public function bundleComponents(): HasMany
    {
        return $this->hasMany(ItemJoin::class, 'parent_item_id');
    }


    /**
     * جلب المنتجات المرتبطة (Related, Upsell, cross_sell)
     */
    public function relationships(): HasMany
    {
        return $this->hasMany(ItemRelationship::class, 'item_id');
    }

    public function userCategoryPrices(): HasMany
    {
        return $this->hasMany(ItemPrice::class, 'item_id');
    }


    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id', 'id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // =================================================================
    // TRAIT RELATIONS (e.g., Categories)
    // =================================================================

    /**
     * جلب الأقسام (Categories)
     */
    public function categories(): MorphToMany
    {
        return $this->morphToMany(
            Category::class,
            'owner',
            'categorizables',
            'owner_id',
            'category_id'
        );
    }


    /**
     * جلب السلايدر المرتبط بهذا المنتج (إن وجد)
     */
    public function slider_data(): MorphOne
    {
        // نستخدم 'resource' لأن أسماء الأعمدة في قاعدة البيانات هي resource_id و resource_type
        return $this->morphOne(Slider::class, 'resource');
    }


    public function tieredPrices(): HasMany
    {
        return $this->hasMany(ItemPrice::class, 'item_id');
    }

    public function favoritedBy(): HasMany
    {
        return $this->hasMany(\App\Models\Favorite::class, 'item_id');
    }

    /**
     * Check if a specific user has favorited this item.
     */
    public function isFavoritedBy(?\App\Models\User $user): bool
    {
        if (!$user) return false;


        if ($this->relationLoaded('favoritedBy')) {
            return $this->favoritedBy->contains('user_id', $user->id);
        }

        return $this->favoritedBy()->where('user_id', $user->id)->exists();
    }

    public function orderItem(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'item_id', 'id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'item_id', 'id');
    }

    /**
     * A relationship to get the rating for the *currently authenticated* user.
     */
    public function userRating(): HasOne
    {
        return $this->hasOne(Rating::class, 'item_id', 'id')->where('user_id', Auth::id());
    }

    /**
     * Calculate the average rating for the item.
     */
    public function averageRating(): float
    {
        return $this->ratings()->avg('rating');
    }

    /**
     * Count the total number of ratings for the item.
     */
    public function totalRatings(): int
    {
        return $this->ratings()->count();
    }


    /**
     * EN: Relationship to get similar items in the same category.
     * AR: علاقة لجلب المنتجات المشابهة التي تنتمي لنفس القسم.
     * * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function similarItems(): HasMany
    {
        return $this->hasMany(self::class, 'category_id', 'category_id')
            ->activeInPeriod()
            ->orderBy('sort_number', 'desc');
    }

    public function getPriceForUser($user): float
    {
        $basePrice = (float) $this->price;

        if (request()->isDashboardAndAdmin()) {
            return $basePrice;
        }

        if ($user && $user->price_category_id) {
            // توحيد النوع إلى (int) لضمان عدم فشل الـ PHP Collection Matching
            $tierId = (int) $user->price_category_id;

            $tieredPrice = $this->relationLoaded('tieredPrices')
                // استخدام دالة التطابق المرن أو التحويل لمنع أخطاء الـ Types
                ? $this->tieredPrices->firstWhere('price_category_id', '==', $tierId)
                : $this->tieredPrices()->where('price_category_id', $tierId)->first();

            if ($tieredPrice) {
                if ($tieredPrice->cms_price_type === 'percentage') {
                    $basePrice -= ($basePrice * $tieredPrice->price) / 100;
                } else {
                    $basePrice = (float) $tieredPrice->price;
                }
            }
        }

        return max(0, $basePrice);
    }

    public function getActivePriceForUser($user): float
    {
        // 1. جلب السعر بعد تطبيق الفئة السعرية (إعادة استخدام الدالة لمنع التكرار!)
        $basePrice = $this->getPriceForUser($user);

        // 2. استخدام (?? 0) كحماية قوية جداً في حال نسينا جلب العمود من الداتابيز
        $discount = (float) ($this->discount ?? 0);
        $discountType = $this->discount_type ?? null;

        if ($discount > 0 && $discountType) {
            if ($discountType === 'percentage') {
                $basePrice -= ($basePrice * $discount) / 100;
            } elseif ($discountType === 'fixed') {
                $basePrice -= $discount;
            }
        }

        return max(0, $basePrice);
    }

    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }

    public function getTerminalPaths(): array
    {
        return [
            'translations',
            'media',
        ];
    }

    // =================================================================
    // AutoFilterable Settings (The Smart Engine)
    // =================================================================

    public function defineRelationships(): array
    {
        // 💡 استخدام التحميل المتسلسل (Chained Eager Loading) لضمان عدم وجود N+1 Queries
        return [
            'translations' => 'translations',
            'translation' => 'translation',
            'media' => 'cmsMedia',
            'cmsMedia' => 'cmsMedia',

            // شحن الماركة والأقسام مع ترجماتها دائماً
            'brand' => [
                'brand',
                'brand.translations'
            ],

            'categories' => ['categories', 'categories.translations'],

            'attributeValues' => [
                'attributeValues',
                'attributeValues.attribute.translations',
                'attributeValues.attribute.options.translations',
                'attributeValues.selectedOptions.option.translations',
            ],
            // شحن التنويعات مع صورها وخياراتها المترجمة
            'variations' => [
                'variations',
                'variations.media',
                'variations.attributeOptions.translations',
                'variations.attributeOptions.attribute.translations'
            ],

            // شحن الإضافات مع خياراتها وترجماتها
            'addons' => [
                'addons',
                'addons.translations',
                'addons.options.translations'
            ],

            'relationships' => [
                'relationships',
                'relationships.relatedItem.translations'
            ],

            'tieredPrices' => [
                'tieredPrices',
                'tieredPrices.priceCategory.translations'
            ],

            'bundleComponents' => [
                'bundleComponents',
                'bundleComponents.childItem.translations',
                'bundleComponents.childItem.cmsMedia',
            ],
            'similarItems' => [
                'similarItems',
                'similarItems.childItem.translations',
                'similarItems.childItem.cmsMedia',
            ],
            'category' => [
                'category',
                'category.translations'
            ],
            'slider_data' => [
                'slider_data',
                'slider_data.translations'
            ],
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        $defaultMap = parent::defineFieldSelectionMap();

        $customMap = [
            // حقول المودل الوهمية (تأتي من الترجمة)
            'title' => 'translation.title',
            'content' => 'translation.content',
            'short_content' => 'translation.short_content',
            'slug' => 'translation.slug',

            'media' => 'cmsMedia',
            'cmsMedia' => 'cmsMedia',
            'category' => 'category',

            // الأسماء المستعارة (Aliases) للعلاقات
            'category_ids' => 'categories.id',
            'category_id' => 'categories.id',

            // لتشغيل الفلترة على الباركود الخاص بالتنويعات
            'variation_sku' => 'variations.sku',
        ];
        return array_merge($defaultMap, $customMap);
    }

    public function defineFilterableAttributes(): array
    {
        $baseColumns = parent::defineFilterableAttributes();

        $relatedAttributes = [
            'title',
            'slug',
            'categories.id',
            'category.id',
            'brand.id',
            'type',
            'sku',
            'price',
            'stock_quantity',
            'is_active',
            'is_virtual',
            'manage_stock',
            'is_featured',
            'is_best_selling',
            'is_resent',
            'active_price',
            // 'variations.sku', // السماح بالبحث بالفلتر عن SKU الخاص بـ variation
        ];

        // جلب معرفات الـ Custom Attributes الديناميكية
        $customAttributeIds = CustomAttribute::ofScope($this->getMorphClass())->where('is_filterable', true)
            ->pluck('id')
            ->toArray();
        $customAttributeFilters = array_map(fn($id) => 'attribute_' . $id, $customAttributeIds);

        return array_merge($baseColumns, $relatedAttributes, $customAttributeFilters);
    }

    public function defineSortableAttributes(): array
    {
        $baseColumns = parent::defineSortableAttributes();

        $relatedAttributes = [
            'title',
            'category.translation.title',
            'price',
            'stock_quantity',
            'sort_number',
            'created_at',
            'active_price',
        ];

        $customAttributeIds = CustomAttribute::ofScope($this->getMorphClass())->where('is_sortable', true)
            ->pluck('id')
            ->toArray();
        $customAttributeFilters = array_map(fn($id) => 'attribute_' . $id, $customAttributeIds);

        return array_merge($baseColumns, $customAttributeFilters, $relatedAttributes);
    }

    public function defineGlobalSearchBaseAttributes(): array
    {
        return [
            'sku',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            // إذا بحث المستخدم في مربع البحث العام، سيبحث المحرك في:
            'translation' => ['title', 'short_content', 'slug', 'meta_keywords'], // عنوان المنتج ومحتواه
            'brand.translation' => ['name'], // اسم الماركة
            'categories.translation' => ['title'], // اسم القسم التابع له

            // 💡 المسار الأول: البحث في النصوص (يبحث داخل عمود value للأنواع النصية فقط)
            'textAttributeValues' => ['value'],

            // 💡 المسار الثاني: البحث في الخيارات الفردية (select, radio)
            // يبحث في الترجمة عبر جسر الـ singleOption
            'singleOptionAttributeValues.singleOption.translations' => ['title'],

            // 💡 المسار الثالث: البحث في الخيارات المتعددة (checkbox)
            // يبحث في الترجمة عبر جسر الـ selectedOptions
            'multiOptionAttributeValues.selectedOptions.option.translations' => ['title'],
        ];
    }

    // =====================================================================
    // 💡 دعم الحقول الوهمية (Virtual Fields) لمحرك البحث
    // =====================================================================

    /**
     * 1. تحديد العلاقات المطلوبة للحقول الوهمية عند طلبها في الـ fields
     */
    public function defineVirtualFieldsDependencies(): array
    {
        return [
            'active_price' => [
                'relations' => ['tieredPrices'], // العلاقات التي نحتاجها
                'columns'   => [
                    'price',
                    'discount',
                    'discount_type',
                    'from_time',
                    'to_time'
                ]        // الأعمدة الحقيقية المطلوبة للعملية الحسابية
            ],
            'price' => [
                'relations' => ['tieredPrices'],
                'columns'   => [
                    'price',
                    'discount',
                    'discount_type',
                    'from_time',
                    'to_time'
                ]
            ]
        ];
    }



    public function scopeFilterActivePrice($query, \HMsoft\Cms\Data\ColumnFilterData $filter)
    {
        $user = auth()->user();
        // تحويله لـ int لدمجه في الاستعلام بأمان تام
        $userTierId = $user ? (int) $user->price_category_id : null;

        // 1. تحديد معادلة السعر
        if ($userTierId) {
            $calculationSql = "
                (
                    COALESCE(
                        (SELECT IF(price_type = 'percentage', items.price - ((items.price * price)/100), price) 
                         FROM item_tiered_prices 
                         WHERE item_tiered_prices.item_id = items.id 
                         AND price_category_id = {$userTierId} LIMIT 1), 
                        items.price
                    )
                    - 
                    IF(items.discount > 0, 
                        IF(items.discount_type = 'percentage', 
                            (COALESCE((SELECT IF(price_type = 'percentage', items.price - ((items.price * price)/100), price) FROM item_tiered_prices WHERE item_tiered_prices.item_id = items.id AND price_category_id = {$userTierId} LIMIT 1), items.price) * items.discount / 100), 
                            items.discount
                        ), 
                        0
                    )
                )
            ";
        } else {
            $calculationSql = "(items.price - IF(items.discount > 0, IF(items.discount_type = 'percentage', (items.price * items.discount / 100), items.discount), 0))";
        }

        // 2. السحر هنا: نقوم باستبدال الـ ID (الذي كان active_price) بمعادلة الـ SQL كـ Raw!
        $filter->id = \Illuminate\Support\Facades\DB::raw($calculationSql);

        // 3. نطلب من الكلاس الذكي معالجة كل شيء (الـ BETWEEN, IN, LIKE, إلخ) بناءً على هذه المعادلة!
        $filter->buildQueryWhereStatment($query, $filter, null, false);
    }

    /**
     * 3. ترتيب المنتجات بناءً على السعر الفعلي
     */
    public function scopeSortActivePrice($query, string $direction)
    {
        $user = auth()->user();
        $userTierId = $user ? $user->price_category_id : null;

        if ($userTierId) {
            // ترتيب ذكي يأخذ في الحسبان سعر الفئة ونوع الخصم والسعر الأساسي كبديل
            $query->orderByRaw("
                COALESCE(
                    (SELECT IF(price = 'percentage', items.price - ((items.price * price)/100), price) 
                     FROM item_tiered_prices 
                     WHERE item_tiered_prices.item_id = items.id 
                     AND price_category_id = ? LIMIT 1), 
                    items.price
                ) {$direction}
            ", [$userTierId]);
        } else {
            // ترتيب عادي على السعر الأساسي
            $query->orderBy('price', $direction);
        }
    }

    public function isInActiveInPeriod()
    {
        $now = now();
        $fromTime = $this->from_time;
        $toTime = $this->to_time;

        if (!$fromTime && !$toTime) {
            return true;
        }
        if ($fromTime && $toTime) {
            if ($now >= $fromTime && $now <= $toTime) {
                return true;
            }
        }
        if ($fromTime && !$toTime) {
            if ($now >= $fromTime) {
                return true;
            }
        }
        if (!$fromTime && $toTime) {
            if ($now <= $toTime) {
                return true;
            }
        }
        return false;
    }


    public function scopeActiveInPeriod(Builder $query)
    {
        $now = now();
        $model = $query->getModel();

        // 💡 نقوم بتعريف العمود "المؤهل" (Qualified) لكل حقل
        return $query->where($model->qualifyColumn('is_active'), true)
            ->where(function ($q) use ($now, $model) {
                $q->where(function ($sub) use ($now, $model) {
                    // استخدام qualifyColumn داخل الـ Closures أيضاً
                    $sub->whereNull($model->qualifyColumn('from_time'))
                        ->orWhere($model->qualifyColumn('from_time'), '<=', $now);
                })
                    ->where(function ($sub) use ($now, $model) {
                        $sub->whereNull($model->qualifyColumn('to_time'))
                            ->orWhere($model->qualifyColumn('to_time'), '>=', $now);
                    });
            });
    }

    public function getSliderFallbackImage()
    {

        $this->loadMissing('cmsMedia');
        // 1. محاولة جلب أول صورة من معرض الصور (علاقة cmsMedia)
        $firstMedia = $this->cmsMedia->first();
        if ($firstMedia) {
            // افترض أن المودل Medium لديه دالة مساعدة لجلب الرابط، أو استخدم الحقل المباشر
            return [
                'url' => $firstMedia->file_url ?? url($firstMedia->file),
            ];
        }

        // 2. إذا لم يكن لديه صور في المعرض، نستخدم الـ icon كصورة بديلة (Fallback)
        return $this->getMediaObject('icon');
    }

    public function sliderResource()
    {
        return new ItemResource($this);
    }
}
