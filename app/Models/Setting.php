<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    public $timestamps = false;

    protected $fillable = ['key', 'value'];

    private const DEFAULTS = [
        'company_name' => 'رایان پخش',
        'contact_info' => '',
        'phone' => '',
        'whatsapp' => '',
        'bale' => '',
        'rubika' => '',
        'slogan' => 'کیفیت مطمئن، تأمین به‌موقع',
        'info_title' => 'همراه مطمئن تأمین کالای شما',
        'info_text' => "برای آشنایی با محصولات و ثبت سفارش، کاتالوگ ما را ببینید.",
        'info_features' => '',
        'info_button' => 'مشاهده‌ی محصولات',
        'cover_path' => '',
        'show_prices' => '1',
        'logo_path' => '',
        'custom_columns' => '[]',
    ];

    public static function map(): array
    {
        $map = array_merge(self::DEFAULTS, array_filter(static::pluck('value', 'key')->all(), fn ($v) => $v !== null));
        $map['custom_columns'] = array_values(array_filter(
            json_decode($map['custom_columns'], true) ?: [],
            fn ($c) => ! empty($c['name'])
        ));
        $map['logo_url'] = $map['logo_path'] ? Storage::disk('public')->url($map['logo_path']) : null;

        $map['cover_url'] = $map['cover_path'] ? Storage::disk('public')->url($map['cover_path']) : null;

        return $map;
    }

    /** پیام‌رسان‌هایی که مدیر تنظیم کرده؛ prefill یعنی متن سفارش داخل لینک می‌رود */
    public static function messengers(array $map): array
    {
        return array_values(array_filter([
            $map['whatsapp'] ? ['key' => 'whatsapp', 'label' => 'واتساپ', 'url' => 'https://wa.me/'.$map['whatsapp'], 'prefill' => true] : null,
            $map['bale'] ? ['key' => 'bale', 'label' => 'بله', 'url' => 'https://ble.ir/'.$map['bale'], 'prefill' => false] : null,
            $map['rubika'] ? ['key' => 'rubika', 'label' => 'روبیکا', 'url' => 'https://rubika.ir/'.$map['rubika'], 'prefill' => false] : null,
        ]));
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
