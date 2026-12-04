<?php

return [
    'status' => [
        'pending' => 'New',
        'confirmed' => 'Confirmed',
        'packed' => 'Packed',
        'shipped' => 'Sent with courier',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ],
    'payment' => [
        'cod' => 'Cash on delivery',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
    ],
    'delivery' => [
        'delivery' => 'Home delivery',
        'pickup' => 'Pickup from shop',
    ],
    'section' => [
        'promo_banners' => 'Promo banners',
        'featured_categories' => 'Featured categories',
        'featured_products' => 'Featured products',
        'new_arrivals' => 'New arrivals',
        'category_products' => 'Products of a category',
        'brands' => 'Brands',
        'recently_viewed' => 'Recently viewed',
        'testimonials' => 'What customers say',
        'flash_sale' => 'Flash sale',
    ],
    'banner' => [
        'slider' => 'Slider (top)',
        'side' => 'Side banners (next to slider)',
        'promo' => 'Promo banners (wide strip)',
    ],
    'role' => [
        'owner' => 'Owner',
        'staff' => 'Staff',
    ],
    'area' => [
        'orders' => 'Orders',
        'products' => 'Products',
        'categories' => 'Categories',
        'design' => 'Arrange website',
        'settings' => 'Settings',
        'sales' => 'Sales figures',
        'marketing' => 'Offers & reviews',
    ],
    'area_hint' => [
        'orders' => 'See orders, change status (confirm, pack, courier, delivered, cancel), check bKash/Nagad payments.',
        'products' => 'Add products from the shop, edit photos, names, details and online price, show or hide them.',
        'categories' => 'Make, edit, order and delete website categories.',
        'design' => 'Banners, home page sections, notice line and colours.',
        'settings' => 'Shop info, logo, payment numbers, delivery charges.',
        'sales' => 'See money totals (sold today / this month) on the dashboard.',
        'marketing' => 'Coupons, buy-together offers, approving reviews and customer quotes.',
    ],
    'sms' => [
        'order_placed' => 'Order placed',
        'order_confirmed' => 'Order confirmed',
        'order_shipped' => 'Given to courier',
        'order_delivered' => 'Delivered',
        'order_cancelled' => 'Order cancelled',
        'back_in_stock' => 'Product back in stock',
        'admin_new_order' => 'New order came',
        'otp' => 'Login code',
    ],
];
