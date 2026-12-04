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
     * Default SMS texts (Bangla). {placeholders} are filled in; each can be changed in Settings.
     */
    'sms_templates' => [
        'order_placed' => '{name}, আপনার অর্ডার {order} পেয়েছি। মোট ৳{total}। শীঘ্রই কল করে কনফার্ম করব। ট্র্যাক: {track} - {shop}',
        'order_confirmed' => '{name}, আপনার অর্ডার {order} কনফার্ম হয়েছে। ধন্যবাদ! - {shop}',
        'order_shipped' => '{name}, আপনার অর্ডার {order} কুরিয়ারে দেওয়া হয়েছে। ট্র্যাক: {track} - {shop}',
        'order_delivered' => '{name}, আপনার অর্ডার {order} ডেলিভারি হয়েছে। আমাদের থেকে কেনার জন্য ধন্যবাদ! রিভিউ দিন: {track} - {shop}',
        'order_cancelled' => '{name}, আপনার অর্ডার {order} বাতিল হয়েছে। কোনো প্রশ্ন থাকলে কল করুন। - {shop}',
        'back_in_stock' => '{product} আবার স্টকে এসেছে! এখনই অর্ডার করুন: {link} - {shop}',
        'admin_new_order' => 'নতুন অর্ডার {order}: {name} ({phone}), ৳{total}',
        'otp' => '{shop} লগইন কোড: {code}। ৫ মিনিট কার্যকর। কাউকে বলবেন না।',
    ],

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

        // SMS (any HTTP gateway). sms_events: comma list of SmsService::EVENTS keys.
        'sms_enabled' => false,
        'sms_api_url' => null,
        'sms_api_key' => null,
        'sms_sender_id' => null,
        'sms_events' => 'order_placed,order_shipped,order_delivered,back_in_stock',
        'sms_admin_numbers' => null,

        // Fake order check: warn when a number's delivered share is below this (with enough past orders).
        'fraud_min_orders' => 2,
        'fraud_warn_success_below' => 60,

        // Courier (Steadfast). courier_auto_deliver: mark the order delivered when Steadfast says delivered.
        'steadfast_base_url' => 'https://portal.packzy.com/api/v1',
        'steadfast_api_key' => null,
        'steadfast_secret_key' => null,
        'courier_note' => null,
        'courier_auto_deliver' => true,

        // Look (Admin → Arrange website)
        'header_logo' => 'ostad',
        // Admin login page: ostad | upload. Admin menu: name | ostad | upload. App icon: own square picture (PNG paths), empty = Ostad icon.
        'login_logo' => 'ostad',
        'admin_menu_logo' => 'name',
        'app_icon' => null,
        'app_icon_small' => null,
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
