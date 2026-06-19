<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ItemAddonController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ShippingCompanyController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\PromotionRuleController;
use App\Http\Controllers\UserAddressController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FirebaseController;
use App\Http\Controllers\VersionsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RatingController;
use App\Models\Category;
use App\Models\Item\Item;
use HMsoft\Cms\Facades\CmsRoute;
use HMsoft\Cms\Models\OurValue\OurValue;
use HMsoft\Cms\Models\Shared\Feature;
use HMsoft\Cms\Models\Shared\Medium;
use HMsoft\Cms\Models\Slider\Slider;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::post('/encode-filters', function (Request $request) {
    // 1. استلام المصفوفة من الـ Body
    $data = $request->json()->all();

    // 2. تحويل المصفوفة إلى نص JSON
    $json = json_encode($data);

    // 3. ضغط النص (نستخدم gzdeflate لأنه يتوافق مع gzinflate الموجود في المكتبة)
    $compressed = gzdeflate($json);

    // 4. التشفير بـ Base64
    $base64 = base64_encode($compressed);

    // 5. جعل التشفير آمناً للروابط (URL-Safe) كما تتوقع المكتبة
    $urlSafeEncoded = str_replace(['+', '/'], ['-', '_'], $base64);

    return response()->json([
        'original' => $data,
        'encoded' => $urlSafeEncoded,
        'url_example' => '?filters=' . $urlSafeEncoded
    ]);
});

Route::prefix('auth')->group(function () {

    // login
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    Route::get('register-userCategory', [AuthController::class, 'registerUserCategory']);
    Route::post('login/2fa/verify', [AuthController::class, 'verifyLogin']);

    // forgot password
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('user', [AuthController::class, 'user']);
        Route::post('upload-image', [AuthController::class, 'uploadImage']);
        Route::post('update-profile', [AuthController::class, 'updateProfile']);

        Route::prefix('2fa')->group(function () {
            Route::post('enable-totp', [AuthController::class, 'enableTotp']);
            Route::post('confirm-totp', [AuthController::class, 'confirmTotp']);
            Route::post('enable-email', [AuthController::class, 'enableEmail']);
            Route::post('confirm-email', [AuthController::class, 'confirmEmail']);
            Route::post('disable', [AuthController::class, 'disableTotp']);
        });
    });
});

Route::middleware(['cms.optional.auth'])->group(function () {

    Route::apiResource('versions', VersionsController::class)->only(['index', 'show']);
    Route::get("versions/{key}/download", [VersionsController::class, "download"]);
    // Route::apiResource('versions', VersionsController::class)->except(['index', 'show']);


    // home endpoints...
    Route::post('home', [HomeController::class, 'index']);

    Route::get('about', [AboutController::class, 'index']);

    Route::get('privacyPolicy', [PrivacyPolicyController::class, 'index']);

    // brands endpoints...
    Route::group(['prefix' => 'brands', 'as' => 'api.brands.', 'controller' => BrandController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{brand}', 'show')->name('show');
        Route::middleware(['auth:sanctum', 'checkType:admin'])->group(function () {
            Route::post('/updateAll', 'updateAll')->name('updateAll');
            Route::post('/', 'store')->name('store');
            Route::delete('/bulk-delete', 'bulkDelete')->name('bulkDelete');
            Route::delete('/{brand}', 'destroy')->name('destroy');
            Route::post('/{brand}/image', 'updateImage')->name('updateImage');
            Route::post('/{brand}', 'update')->name('update');
        });
    });


    // shipping company endpoints...
    Route::group(['prefix' => 'shippingCompany', 'as' => 'api.shipping.companies.', 'controller' => ShippingCompanyController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{shipping_company}', 'show')->name('show');
        Route::middleware(['auth:sanctum', 'checkType:admin'])->group(function () {
            Route::post('/updateAll', 'updateAll')->name('updateAll');
            Route::post('/', 'store')->name('store');
            Route::delete('/bulk-delete', 'bulkDelete')->name('bulkDelete');
            Route::delete('/{shipping_company}', 'destroy')->name('destroy');
            Route::post('/{shipping_company}/image', 'updateImage')->name('updateImage');
            Route::post('/{shipping_company}', 'update')->name('update');
        });
    });

    // itemAddons endpoints...
    Route::group(['prefix' => 'item-addons', 'as' => 'api.item.addons.', 'controller' => ItemAddonController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{item_addons}', 'show')->name('show');
        Route::middleware(['auth:sanctum', 'checkType:admin'])->group(function () {
            Route::post('/', 'store')->name('store');
            Route::post('/updateAll', 'updateAll')->name('updateAll');
            Route::delete('/bulk-delete', 'bulkDelete')->name('bulkDelete');
            Route::put('/{item_addons}', 'update')->name('update');
            Route::delete('/{item_addons}', 'destroy')->name('destroy');
            Route::post('/reorder', 'reorder')->name('reorder');
        });
    });

    // items endpoints...
    Route::group(['prefix' => 'items', 'as' => 'api.items.', 'controller' => ItemController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{item}', 'show')->name('show');
        Route::middleware(['auth:sanctum', 'checkType:admin'])->group(function () {
            Route::post('/', 'store')->name('store');
            Route::put('/update-all', 'updateAll')->name('updateAll');
            Route::delete('/bulk-delete', 'bulkDelete')->name('bulkDelete');
            Route::post('/bulk-update-prices', 'updatePrices');
            Route::post('/{item}/icon', 'uploadIcon')->name('uploadIcon');
            Route::post('/{item}/attach-downloads', 'attachDownloads')->name('attachDownloads');
            Route::post('/{item}', 'update')->name('update');
            Route::delete('/{item}', 'destroy')->name('destroy');
        });
    });


    Route::group(['prefix' => 'promotion-rules', 'as' => 'promotion_rules.'], function () {

        Route::get('/', [PromotionRuleController::class, 'index'])->name('index');
        Route::get('{promotion_rule}', [PromotionRuleController::class, 'show'])->name('show');

        Route::middleware(['auth:sanctum', 'checkType:admin'])->group(function () {

            Route::post('updateAll', [PromotionRuleController::class, 'updateAll'])->name('update_all');
            Route::delete('bulk-delete', [PromotionRuleController::class, 'bulkDelete'])->name('bulk_delete');

            Route::post('/', [PromotionRuleController::class, 'store'])->name('store');
            Route::post('{promotion_rule}', [PromotionRuleController::class, 'update'])->name('update');
            Route::delete('{promotion_rule}', [PromotionRuleController::class, 'destroy'])->name('destroy');
        });
    });




    CmsRoute::sliders()
        ->prefix('sliders')
        ->name('api.sliders.')
        ->bindWith([
            'cmc_slider' => function ($value) {
                return Slider::where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);


    CmsRoute::settings()->only(['index']);


    // category...
    CmsRoute::category('items')
        ->prefix('item-categories')
        ->name('api.item.categories.')
        ->bindingNames(['cmc_category' => 'item_category'])
        ->bindWith([
            'item_category' => function ($value) {
                return Category::OfType('items')->where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);
    Route::get('item-categories-attributes', [CategoryController::class, 'indexWithAttributes'])->defaults('type', 'items');


    CmsRoute::category('users')
        ->prefix('user-categories')
        ->name('api.user.categories.')
        ->bindingNames(['cmc_category' => 'user_category'])
        ->bindWith([
            'user_category' => function ($value) {
                return Category::OfType('users')->where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);
    Route::get('user-categories-attributes', [CategoryController::class, 'indexWithAttributes'])->defaults('type', 'users');

    CmsRoute::category('price')
        ->prefix('pricing-categories')
        ->name('api.pricing.categories.')
        ->bindingNames(['cmc_category' => 'price_category'])
        ->bindWith([
            'price_category' => function ($value) {
                return Category::OfType('price')->where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);


    // attribute...
    CmsRoute::attribute('items')
        ->prefix('item-attributes')
        ->name('api.item.attributes.')
        ->bindingNames(['cmc_attribute' => 'item_attribute'])
        ->bindWith([
            'item_attribute' => function ($value) {
                return \HMsoft\Cms\Models\Shared\Attribute::ofScope('items')->where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);


    // ->ownerBinding('user')
    CmsRoute::attribute('users')
        ->prefix('user-attributes')
        ->name('api.user.attributes.')
        ->bindingNames(['cmc_attribute' => 'user_attribute'])
        ->bindWith([
            'user_attribute' => function ($value) {
                return \HMsoft\Cms\Models\Shared\Attribute::ofScope('users')->where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);

    // media...
    CmsRoute::media('items')
        ->name('api.items.media.')
        ->prefix('items')
        ->bindingNames(['cmc_owner' => 'item', 'cmc_medium' => 'item_medium'])
        ->bindWith([
            'item' => function ($value) {
                return Item::where('id', $value)->firstOrFail();
            },
            'item_medium' => function ($value) {
                $cms_item = request()->route()->originalParameter('item');
                return Medium::where('id', $value)->where('owner_type', 'items')->where('owner_id', $cms_item)->firstOrFail();
            }
        ])->only(['index', 'show']);



    CmsRoute::features('legal')
        ->prefix('legal')
        ->name('api.legals.features.')
        ->bindingNames(['cmc_owner' => 'legal', 'cmc_feature' => 'feature'])
        ->bindWith([
            'legal' => function ($value) {
                return \HMsoft\Cms\Models\Legal\Legal::where('type', $value)
                    ->orWhere('id', $value)
                    ->firstOrFail();
            },
            'feature' => function ($value) {
                return Feature::where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);


    CmsRoute::ourValues()
        ->prefix('ourValues')
        ->name('api.our_values.')
        ->bindingNames(['cmc_ourValue' => 'our_value'])
        ->bindWith([
            'our_value' => function ($value) {
                return OurValue::where('id', $value)->firstOrFail();
            }
        ])->only(['index', 'show']);


    Route::middleware(['auth:sanctum'])->group(function () {

        // user addresses
        Route::post('user-addresses/{user_addresses}', [UserAddressController::class, 'update'])
            ->name('user-addresses.update');
        Route::apiResource('user-addresses', UserAddressController::class)->except('update');


        // favorites
        Route::group(['prefix' => 'favorites', 'as' => 'api.favorites.', 'controller' => FavoriteController::class], function () {
            Route::get('/', 'index')->name('index');
            Route::post('/toggle', 'toggle')->name('toggle');
        });

        Route::group(['prefix' => 'orders', 'as' => 'api.orders.', 'controller' => OrderController::class], function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{order}', 'show')->name('show');
            Route::post('/', 'store')->name('store');
            Route::put('/{order}', 'update')->name('update');
            Route::put('/{order}/status', 'changeStatus')->name('changeStatus');
            Route::delete('/{order}', 'destroy')->name('destroy');

        });

        Route::post('/fcm/sync', [FirebaseController::class, 'syncSubscription']);
        Route::post('/fcm/unsubscribe', [FirebaseController::class, 'unsubscribeDevice']);


        // notifications
        Route::group(['prefix' => 'notifications', 'as' => 'api.notifications.', 'controller' => NotificationController::class], function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->name('show');
            Route::post('/{id}/read', 'read')->name('read');
            Route::post('/read-all', 'readAll')->name('readAll');
            Route::delete('/{notification}', 'destroy')->name('destroy');
        });


        Route::group([
            'prefix' => 'items/{item}',
            'as' => 'api.items.',
            'controller' => RatingController::class
        ], function () {
            Route::post('/rate', 'store')->name('ratings.store');
        });
    });


    Route::middleware(['auth:sanctum', 'checkType:admin'])->group(function () {

        // orders  endpoints
        // Route::group(['prefix' => 'orders', 'as' => 'api.orders.', 'controller' => OrderController::class], function () {

        //     Route::delete('/{order}', 'destroy')->name('destroy');
        // });

        CmsRoute::settings()->except(['index']);


        // users endpoints...
        Route::group([
            'prefix' => 'users',
            'as' => 'api.users.',
            'controller' => UserController::class
        ], function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{user}', 'show')->name('show');
            Route::post('/updateAll', 'updateAll')->name('updateAll');
            Route::post('/', 'store')->name('store');
            Route::delete('/bulk-delete', 'bulkDelete')->name('bulkDelete');
            Route::delete('/{user}', 'destroy')->name('destroy');
            Route::post('/{user}/image', 'uploadImage')->name('uploadImage');
            Route::post('/{user}', 'update')->name('update');
        });

        CmsRoute::sliders()
            ->prefix('sliders')
            ->name('api.sliders.')
            ->bindWith([
                'cmc_slider' => function ($value) {
                    return Slider::where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);


        // category...
        CmsRoute::category('items')
            ->prefix('item-categories')
            ->name('api.item.categories.')
            ->bindingNames(['cmc_category' => 'item_category'])
            ->bindWith([
                'item_category' => function ($value) {
                    return Category::OfType('items')->where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);
        Route::get('item-categories-attributes', [CategoryController::class, 'indexWithAttributes'])->defaults('type', 'items');


        CmsRoute::category('users')
            ->prefix('user-categories')
            ->name('api.user.categories.')
            ->bindingNames(['cmc_category' => 'user_category'])
            ->bindWith([
                'user_category' => function ($value) {
                    return Category::OfType('users')->where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);
        Route::get('user-categories-attributes', [CategoryController::class, 'indexWithAttributes'])->defaults('type', 'users');

        CmsRoute::category('price')
            ->prefix('pricing-categories')
            ->name('api.pricing.categories.')
            ->bindingNames(['cmc_category' => 'price_category'])
            ->bindWith([
                'price_category' => function ($value) {
                    return Category::OfType('price')->where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);


        // attribute...
        CmsRoute::attribute('items')
            ->prefix('item-attributes')
            ->name('api.item.attributes.')
            ->bindingNames(['cmc_attribute' => 'item_attribute'])
            ->bindWith([
                'item_attribute' => function ($value) {
                    return \HMsoft\Cms\Models\Shared\Attribute::ofScope('items')->where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);


        // ->ownerBinding('user')
        CmsRoute::attribute('users')
            ->prefix('user-attributes')
            ->name('api.user.attributes.')
            ->bindingNames(['cmc_attribute' => 'user_attribute'])
            ->bindWith([
                'user_attribute' => function ($value) {
                    return \HMsoft\Cms\Models\Shared\Attribute::ofScope('users')->where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);

        // media...
        CmsRoute::media('items')
            ->name('api.items.media.')
            ->prefix('items')
            ->bindingNames(['cmc_owner' => 'item', 'cmc_medium' => 'item_medium'])
            ->bindWith([
                'item' => function ($value) {
                    return Item::where('id', $value)->firstOrFail();
                },
                'item_medium' => function ($value) {
                    $cms_item = request()->route()->originalParameter('item');
                    return Medium::where('id', $value)->where('owner_type', 'items')->where('owner_id', $cms_item)->firstOrFail();
                }
            ])->except(['index', 'show']);


        // // notifications
        // Route::group(['prefix' => 'notifications', 'as' => 'api.notifications.', 'controller' => NotificationController::class], function () {
        //     Route::delete('/{notification}', 'destroy')->name('destroy');
        // });


        Route::group([
            'prefix' => 'items/{item}',
            'as' => 'api.items.',
            'controller' => RatingController::class
        ], function () {
            Route::get('/ratings', 'index')->name('ratings.index');
        });


        Route::post('about', [AboutController::class, 'update']);

        Route::post('privacyPolicy', [PrivacyPolicyController::class, 'update']);

        CmsRoute::features('legal')
            ->prefix('legal')
            ->name('api.legals.features.')
            ->bindingNames(['cmc_owner' => 'legal', 'cmc_feature' => 'feature'])
            ->bindWith([
                'legal' => function ($value) {
                    return \HMsoft\Cms\Models\Legal\Legal::where('type', $value)
                        ->orWhere('id', $value)
                        ->firstOrFail();
                },
                'feature' => function ($value) {
                    return Feature::where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);


        CmsRoute::ourValues()
            ->prefix('ourValues')
            ->name('api.our_values.')
            ->bindingNames(['cmc_ourValue' => 'our_value'])
            ->bindWith([
                'our_value' => function ($value) {
                    return OurValue::where('id', $value)->firstOrFail();
                }
            ])->except(['index', 'show']);
    });
});
