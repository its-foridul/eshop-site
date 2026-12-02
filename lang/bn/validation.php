<?php

/*
 * Bangla messages for the validation rules this website uses.
 * Rules not listed here fall back to English.
 */
return [
    'required' => ':attribute দিতে হবে।',
    'required_if' => ':attribute দিতে হবে।',
    'email' => 'সঠিক ইমেইল দিন।',
    'url' => 'সঠিক লিংক দিন (https:// দিয়ে শুরু)।',
    'numeric' => ':attribute সংখ্যায় লিখুন।',
    'integer' => ':attribute পূর্ণ সংখ্যায় লিখুন।',
    'boolean' => ':attribute সঠিক নয়।',
    'string' => ':attribute সঠিক নয়।',
    'in' => 'বাছাই করা :attribute সঠিক নয়।',
    'regex' => ':attribute সঠিক নয়।',
    'image' => ':attribute একটা ছবি হতে হবে।',
    'confirmed' => 'দুটো :attribute মিলছে না।',
    'current_password' => 'বর্তমান পাসওয়ার্ড ভুল।',
    'min' => [
        'numeric' => ':attribute কমপক্ষে :min হতে হবে।',
        'string' => ':attribute কমপক্ষে :minটি অক্ষর হতে হবে।',
        'file' => ':attribute কমপক্ষে :min KB হতে হবে।',
        'array' => 'কমপক্ষে :minটি :attribute দিন।',
    ],
    'max' => [
        'numeric' => ':attribute :max-এর বেশি হতে পারবে না।',
        'string' => ':attribute :maxটি অক্ষরের বেশি হতে পারবে না।',
        'file' => ':attribute :max KB-এর বেশি হতে পারবে না।',
        'array' => ':maxটির বেশি :attribute দেওয়া যাবে না।',
    ],
    'password' => [
        'min' => 'পাসওয়ার্ড কমপক্ষে :minটি অক্ষরের হতে হবে।',
    ],

    'attributes' => [
        'email' => 'ইমেইল',
        'password' => 'পাসওয়ার্ড',
        'current_password' => 'বর্তমান পাসওয়ার্ড',
        'new_password' => 'নতুন পাসওয়ার্ড',
        'customer_name' => 'নাম',
        'phone' => 'মোবাইল নম্বর',
        'address' => 'ঠিকানা',
        'delivery_area' => 'এলাকা',
        'delivery_method' => 'ডেলিভারির ধরন',
        'payment_method' => 'পেমেন্টের ধরন',
        'orderNo' => 'অর্ডার নম্বর',
        'form.site_name' => 'সাইটের নাম',
        'form.email' => 'ইমেইল',
        'form.facebook_url' => 'ফেসবুক লিংক',
        'form.delivery_charge_inside' => 'ঢাকার ভেতরের চার্জ',
        'form.delivery_charge_outside' => 'ঢাকার বাইরের চার্জ',
        'logo' => 'লোগো',
        'banner' => 'ব্যানার',
    ],
];
