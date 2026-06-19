<?php

namespace App\Http\Resources;

use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

use App\Http\Resources\CategoryResource;
use HMsoft\Cms\Http\Resources\Api\{
    DownloadItemResource,
    FeatureResource,
    FaqResource,
    MediaResource,
    PlanResource,
    OrganizationResource,
    SliderResource
};

use App\Http\Resources\{
    ItemVariationResource,
    ItemAddonResource,
    ItemJoinResource,
    ItemRelationshipResource,
};

class ItemResource extends BaseJsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function resolveData(Request $request): array
    {
        // إعداد صورة افتراضية للمنتجات
        $defaultImageFromConfig = config("app.web_config.default_item_image");
        $user = $request->user();

        $data =
            [
                'id' => $this->id,
                'type' => $this->type,
                'sku' => $this->sku,
                // 'price' => $this->price,
                'price' => $this->getPriceForUser($user),
                'brand_id' => $this->brand_id,
                'is_out_of_stock' => $this->is_out_of_stock,
                // The rating SUMMARY belongs to the Item
                'rating' => [
                    'average' => round($this->ratings_avg_rating, 1) ?? 0.0, // {relationship_name}_avg_{column_name}
                    'count' => (int) ($this->ratings_count ?? 0), //{relationship_name}_count
                    'user_rating' => optional($this->userRating)->rating,
                ],
                'brand' => $this->whenLoaded('brand', function () use ($request) {
                    return (new BrandResource($this->brand))->toArray(request());
                }),
                'category_id' => $this->category_id,
                'category' => $this->whenLoaded('category', function () use ($request) {
                    return (new CategoryResource($this->category))->toArray(request());
                }),
                // 'active_price' => $this->calculateActivePrice($request->user()),
                'active_price' => $this->getActivePriceForUser($user),
                'sort_number' => $this->sort_number,
                'tiered_prices' => $this->whenLoaded('tieredPrices', function () use ($request) {
                    return $this->tieredPrices->map(function ($item) use ($request) {
                        return (new TieredPricesResource($item))->toArray(request());
                    });
                }),
                'from_time' => $this->from_time,
                'to_time' => $this->to_time,
                'stock_quantity' => $this->stock_quantity,
                'manage_stock' => $this->manage_stock,
                'minimum_order_qty' => $this->minimum_order_qty,
                'is_virtual' => $this->is_virtual,
                'is_active' => $this->is_active,
                'is_resent' => $this->is_resent,
                'is_featured' => $this->is_featured,
                'is_best_selling' => $this->is_best_selling,
                'is_favorite' => $this->isFavoritedBy($request->user()),
                'created_at' => $this->created_at,
                'updated_at' => $this->updated_at,
                'discount' => $this->discount,
                'discount_type' => $this->discount_type,
                'icon'      => $this->getMediaObject('icon'),
                // --- علاقات الـ Traits (مثل BlogResource) ---
                'slider_data' => $this->whenLoaded('slider_data', function () {
                    return (new  SliderResource($this->slider_data))->toArray(request());
                }),
                'translations' => $this->whenLoaded('translations', function () {
                    return $this->translations;
                }),
                'image_url' => $this->whenLoaded('cmsMedia', function () use ($defaultImageFromConfig) {
                    $defaultImage = collect($this->cmsMedia)
                        ->where('media_type', 'image')
                        ->where('is_default', true)?->map(function ($medium) {
                            return (new MediaResource($medium))->toArray(request());
                        })->first();
                    return $defaultImage ? $defaultImage['url'] : $defaultImageFromConfig;
                }),
                // 'images' => $this->whenLoaded('cmsMedia', function () use ($request) {
                //     return collect($this->cmsMedia)->sortBy('sort_number')?->map(function ($medium) use ($request) {
                //         return (new MediaResource($medium))->toArray(request());
                //     })->all();
                // }),
                // 'image' => $this->whenLoaded('cmsMedia', function () use ($request) {
                //     return collect($this->cmsMedia)->where('is_default', true)?->map(function ($medium) use ($request) {
                //         return (new MediaResource($medium))->toArray(request());
                //     })->first();
                // }),
                'media' => $this->whenLoaded('cmsMedia', function () use ($request) {
                    return collect($this->cmsMedia)->sortBy('sort_number')?->map(function ($medium) use ($request) {
                        return (new MediaResource($medium))->toArray(request());
                    })->all();
                }),
                'categories' => $this->whenLoaded('categories', function () use ($request) {
                    return $this->categories->map(function ($category) use ($request) {
                        return (new CategoryResource($category))->toArray(request());
                    });
                }),
                'category_ids' => $this->whenLoaded('categories', function () use ($request) {
                    return $this->categories->pluck('id');
                }),
                'features' => $this->whenLoaded('features', function () use ($request) {
                    return collect($this->features)->map(function ($item) use ($request) {
                        return (new FeatureResource($item))->toArray(request());
                    });
                }),
                'downloads' => $this->whenLoaded('downloads', function () use ($request) {
                    return collect($this->downloads)->map(function ($item) use ($request) {
                        return (new DownloadItemResource($item))->toArray(request());
                    });
                }),
                'faqs' => $this->whenLoaded('faqs', function () use ($request) {
                    return collect($this->faqs)->map(function ($item) use ($request) {
                        return (new FaqResource($item))->toArray(request());
                    });
                }),
                // --- New E-commerce Relations ---
                'attribute_values' => $this->whenLoaded('attributeValues', function () {
                    return $this->formatAndGroupAttributeValues($this->resource);
                }),

                'variations' => $this->whenLoaded('variations', function () use ($request) {
                    return collect($this->variations)->map(function ($variation) use ($request) {
                        return (new ItemVariationResource($variation))->toArray(request());
                    });
                }),
                'addons' => $this->whenLoaded('addons', function () use ($request) {
                    return collect($this->addons)->map(function ($addon) use ($request) {
                        return (new ItemAddonResource($addon))->toArray(request());
                    });
                }),
                'bundle_components' => $this->whenLoaded('bundleComponents', function () use ($request) {
                    return collect($this->bundleComponents)->map(function ($item) use ($request) {
                        return (new ItemJoinResource($item))->toArray(request());
                    });
                }),
                'similar_items' => $this->whenLoaded('similarItems', function () use ($request) {
                    return collect($this->similarItems)->map(function ($item) use ($request) {
                        return (new ItemResource($item))->toArray(request());
                    });
                }),
                'relationships' => $this->whenLoaded('relationships', function () use ($request) {
                    // Format related items
                    return collect($this->relationships)->map(function ($item) use ($request) {
                        return (new ItemRelationshipResource($item))->toArray(request());
                    });
                }),
            ];

        $isDashboard = $request->isDashboard();
        $currentUser = $request->user();
        $currentUserIsAdmin = $currentUser && $currentUser->type == 'admin';
        if ($currentUserIsAdmin) {
            $data['rating_list'] = $this->whenLoaded('ratings', function () use ($request) {
                return collect($this->ratings)->map(function ($item) use ($request) {
                    return (new RatingResource($item))->toArray(request());
                });
            });
        }
        return $data;
    }


    // protected function calculateActivePrice($user): float
    // {
    //     if (!$user || !$user->price_category_id) {
    //         return (float) $this->price;
    //     }

    //     $tieredPrice = $this->whenLoaded('tieredPrices', function () use ($user) {
    //         $this->tieredPrices->where('price_category_id', $user->price_category_id)
    //             ->first();
    //     });


    //     if (!$tieredPrice) return (float) $this->price;

    //     // المنطق الجديد للحساب
    //     if ($tieredPrice->cms_price_type === 'percentage') {
    //         // خصم بالنسبة المئوية من السعر الأساسي
    //         // مثال: إذا كان السعر 100 والقيمة 10 (أي 10%)، النتيجة 90
    //         $discount = ($this->price * $tieredPrice->price) / 100;
    //         return (float) ($this->price - $discount);
    //     }

    //     return (float) $tieredPrice->price; // السعر الثابت
    // }
}
