<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Settings Schema
    |--------------------------------------------------------------------------
    |
    | تم تبسيط هذا الملف ليكون المصدر الأساسي للحقول، أنواعها، وقواعد التحقق.
    | الحقول التي نوعها 'image' أو 'file' يتم التعامل معها بشكل خاص في الـ Repository.
    |
    */

    'fields' => [
        // Basic Info
        'company_name'             => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'company_email'            => ['type' => 'email', 'rules' => ['string', 'email', 'nullable']],
        'company_phone'            => ['type' => 'tel',   'rules' => ['string', 'nullable']],
        'company_whatsapp_number'  => ['type' => 'tel',   'rules' => ['string', 'nullable']],

        // Location
        'company_address'          => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'lat'                      => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'long'                     => ['type' => 'text',  'rules' => ['string', 'nullable']],

        // Social Links
        'facebook_link'            => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'twitter_link'             => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'linkedin_link'            => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'instagram_link'           => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'youtube_link'             => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'google_plus_link'         => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'vimeo_link'               => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],
        'pinterest_link'           => ['type' => 'url',   'rules' => ['string', 'url', 'nullable']],

        // Currency Settings
        'currency_symbol'          => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'currency_symbol_position' => ['type' => 'text',  'rules' => ['string', 'nullable']],

        // Integrations & Additional Info
        'telegram_boot_token'      => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'company_work_hours'       => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'year_experiance'          => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'company_copyright_text'   => ['type' => 'text',  'rules' => ['string', 'nullable']],

        // Images & Files (يجب تحديد الـ folder هنا ليتعرف عليه الـ Repo)
        'company_logo'             => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'business'],
        'company_fav_icon'         => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'business'],
        'footer_logo'              => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'business'],

        'default_category_image'   => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'defaults'],
        'default_item_image'       => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'defaults'],
        'default_user_image'       => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'defaults'],


        // ==========================================
        // Payment Gateways (بوابات الدفع التي أضفناها)
        // ==========================================
        'sham_cach_code'           => ['type' => 'text',  'rules' => ['string', 'nullable']],
        'sham_cach_qr'             => ['type' => 'image', 'rules' => ['file', 'nullable'], 'folder' => 'payments/sham_cash'],
    ],
];
