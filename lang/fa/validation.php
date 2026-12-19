<?php

return [
    'required' => ':attribute را وارد کنید.',
    'string' => ':attribute باید متن باشد.',
    'numeric' => ':attribute باید عدد باشد.',
    'integer' => ':attribute باید عدد صحیح باشد.',
    'date' => ':attribute معتبر نیست (نمونه: 1405/09/22).',
    'email' => ':attribute معتبر نیست.',
    'confirmed' => 'تکرار :attribute یکسان نیست.',
    'current_password' => 'رمز فعلی اشتباه است.',
    'unique' => 'این :attribute قبلاً ثبت شده است.',
    'exists' => ':attribute انتخاب‌شده وجود ندارد.',
    'in' => ':attribute معتبر نیست.',
    'regex' => ':attribute معتبر نیست.',
    'array' => ':attribute معتبر نیست.',
    'file' => ':attribute بارگذاری نشد.',
    'uploaded' => ':attribute بارگذاری نشد؛ حجم آن از حد سرور بیشتر است.',
    'gt' => ['numeric' => ':attribute باید بیشتر از :value باشد.'],
    'min' => ['numeric' => ':attribute نباید کمتر از :min باشد.', 'string' => ':attribute حداقل :min حرف است.', 'array' => 'حداقل :min مورد برای :attribute لازم است.'],
    'max' => ['numeric' => ':attribute نباید بیشتر از :max باشد.', 'string' => ':attribute حداکثر :max حرف است.', 'array' => ':attribute حداکثر :max مورد است.', 'file' => 'حجم :attribute نباید بیشتر از :max کیلوبایت باشد.'],
    'attributes' => [
        'email' => 'ایمیل', 'password' => 'رمز عبور', 'name' => 'نام', 'phone' => 'تلفن', 'key' => 'کلید راه‌اندازی',
        'items.*.description' => 'شرح کالا', 'items.*.quantity' => 'تعداد', 'items.*.unit_price' => 'قیمت واحد',
        'vat_percent' => 'درصد مالیات', 'discount' => 'تخفیف',
    ],
];
