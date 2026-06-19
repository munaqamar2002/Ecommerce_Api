<?php

return [

    /**
     * =================================================================
     * الإعدادات العامة
     * =================================================================
     */

    // البادئة العامة لكل مسارات الـ API الخاصة بالحزمة.
    // يمكن للمطور تغييرها لتجنب أي تضارب.
    'api_prefix' => '',

    'binding_prefix' => 'cmc_',

    'locales' => [
        'en' => 'English',
        'ar' => 'العربية',
        // Add other supported locales here
    ],

    /**
     * =================================================================
     * Security Settings
     * =================================================================
     * This settings are used to configure the security of the CMS.
     * The header is the name of the header that will be used to identify the client.
     * The stateless clients are the clients that will be treated as stateless.
     */
    'security' => [
        'header' => 'X-Client-Application',
        'stateless_clients' => ['Mobile-App', 'hPanel-React'],
    ],

    /**
     * =================================================================
     * The Polymorphic Map
     * =================================================================
     * This maps a URL-friendly string to a fully qualified model class.
     * This allows the media routes to work for any model.
     * The end-developer can add their own models here.
     */
    'morph_map' => [
        'legals'  => \HMsoft\Cms\Models\Legal\Legal::class,
        'portfolios' => \HMsoft\Cms\Models\Content\Portfolio::class,
        'blogs' => \HMsoft\Cms\Models\Content\Blog::class,
        'services' => \HMsoft\Cms\Models\Content\Service::class,
        'sponsors' => \HMsoft\Cms\Models\Organizations\Organization::class,
        'partners' => \HMsoft\Cms\Models\Organizations\Organization::class,
        'legals' => \HMsoft\Cms\Models\Legal\Legal::class,
        'aboutUs' => \HMsoft\Cms\Models\Legal\Legal::class,
        'privacyPolicy' => \HMsoft\Cms\Models\Legal\Legal::class,
        'termsOfService' => \HMsoft\Cms\Models\Legal\Legal::class,
        'termOfUse' => \HMsoft\Cms\Models\Legal\Legal::class,
        'ourValues' => \HMsoft\Cms\Models\Legal\Legal::class,
        'ourHistory' => \HMsoft\Cms\Models\Legal\Legal::class,
        'ourMission' => \HMsoft\Cms\Models\Legal\Legal::class,
        'ourVision' => \HMsoft\Cms\Models\Legal\Legal::class,
        'ourStory' => \HMsoft\Cms\Models\Legal\Legal::class,
        'statistics' => \HMsoft\Cms\Models\Statistics\Statistics::class,
        'sectors' => \HMsoft\Cms\Models\Sector\Sector::class,
        'attributes' => \HMsoft\Cms\Models\Shared\Attribute::class,
        'slider' => \HMsoft\Cms\Models\Slider\Slider::class,
        'categories' => \HMsoft\Cms\Models\Shared\Category::class,
    ],


    /*
    |--------------------------------------------------------------------------
    | Route Defaults
    |--------------------------------------------------------------------------
    */
    'route_defaults' => [
        'prefix'     => 'api',
        'middleware' => ['api'],
    ],

    'media' => [
        // القرص الافتراضي لتخزين الملفات
        'default_disk' => env('CMS_DEFAULT_DISK', 'public'),

        /*
        | إعدادات معالجة الصور
        | هنا نحدد المحرك المستخدم، الامتداد الموحد (WebP)، وجودة الضغط.
        */
        'image_processing' => [
            'driver'     => 'gd',     // المحرك: gd أو imagick
            'convert_to' => 'webp',   // التحويل التلقائي لجميع الصور لضمان الأداء
            'quality'    => 80,       // جودة الصورة (0-100)
        ],

        /*
        | أطقم أحجام الصور (Size Sets)
        | يمكنك تعريف أطقم مخصصة لكل موديل؛ عند الرفع سيقوم النظام بتوليد
        | نسخ إضافية باللاحقة المحددة (مثل _thumb) وبالمقاسات المطلوبة.
        */
        'image_sets' => [
            'blog' => [
                'card'   => ['width' => 400, 'height' => 250],
                'header' => ['width' => 1200, 'height' => 600],
            ],
            'avatar' => [
                'small'  => ['width' => 100, 'height' => 100],
            ],
            'brand' => [
                'logo'   => ['width' => 200, 'height' => null],
            ],
        ],

        /*
        | البدائل الذكية (Placeholders)
        | الصور التي تظهر تلقائياً في حال عدم وجود صورة مرفوعة.
        */
        'placeholders' => [
            // الصورة الافتراضية العامة
            'default' => 'assets/images/placeholders/no-image.png',

            // بدائل حسب نوع الموديل (Model Type)
            'models' => [
                'category' => 'assets/images/placeholders/category.png',
                'blog'     => 'assets/images/placeholders/blog-default.png',
                'service'  => 'assets/images/placeholders/service.png',
            ],

            // بدائل حسب اسم الحقل (Field Name)
            'fields' => [
                'icon'    => 'assets/images/placeholders/generic-icon.png',
                'cover'   => 'assets/images/placeholders/default-cover.png',
            ]
        ],
    ],
];
