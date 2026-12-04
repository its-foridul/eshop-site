<?php

return [

    /*
     * Link to the shop software (retail-shop). The token must be the same as
     * ESHOP_API_TOKEN in the shop's .env.
     */
    'api_url' => rtrim((string) env('SHOP_API_URL', 'http://127.0.0.1:8000'), '/'),
    'api_token' => env('SHOP_API_TOKEN'),

    // Online order numbers look like WEB-000123.
    'order_prefix' => 'WEB-',

    /*
     * Default values for Settings in the admin panel. Saved values override these.
     */
    'defaults' => [
        'site_name' => 'Online Shop',
        'site_name_bn' => null,
        'tagline' => 'Mobile accessories, spare parts and electronics',
        'tagline_bn' => 'মোবাইল এক্সেসরিজ, স্পেয়ার পার্টস ও ইলেকট্রনিক্স',
        'logo' => null,
        'banner' => null,
        'phone' => null,
        'whatsapp' => null,
        'email' => null,
        'address' => null,
        'address_bn' => null,
        'facebook_url' => null,
        'default_locale' => 'bn',

        // Payment
        'cod_enabled' => true,
        'bkash_number' => null,
        'nagad_number' => null,
        'mobile_payment_note' => 'Send money to the number above, then type the Transaction ID (TrxID).',
        'mobile_payment_note_bn' => 'উপরের নম্বরে Send Money করে Transaction ID (TrxID) লিখুন।',

        // Delivery
        'delivery_enabled' => true,
        'pickup_enabled' => true,
        'delivery_charge_inside' => 60,
        'delivery_charge_outside' => 120,
        'free_delivery_over' => null,
        'pickup_address' => null,
        'pickup_address_bn' => null,

        // Marketing
        'fb_pixel_id' => null,

        // Look (Admin → Arrange website)
        'header_logo' => 'ostad',
        'header_color' => '#000000',
        'accent_color' => '#f26b1d',
        'notice_enabled' => false,
        'notice_text' => null,
        'notice_text_bn' => null,

        // Products
        'show_out_of_stock' => true,
        'reviews_auto_publish' => false,
        'low_stock_hint' => 5,
    ],

];
