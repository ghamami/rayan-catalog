<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** هر عکسی را به WebP تبدیل، کوچک و ذخیره می‌کند (فقط با GD) */
class ImageStore
{
    private const MAX_SIDE = 1600;
    private const THUMB_SIDE = 480;
    private const MAX_PIXELS = 40_000_000;

    /** @return array{0:string,1:?string} مسیر عکس اصلی و بندانگشتی */
    public static function put(string $sourceFile, string $folder, bool $thumb = true, string $field = 'image'): array
    {
        $image = self::read($sourceFile, $field);
        $name = $folder.'/'.Str::random(32);

        $main = $name.'.webp';
        self::write($image, self::MAX_SIDE, $main);

        $small = null;
        if ($thumb) {
            $small = $name.'_thumb.webp';
            self::write($image, self::THUMB_SIDE, $small);
        }

        return [$main, $small];
    }

    public static function delete(?string ...$paths): void
    {
        foreach (array_filter($paths) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** محل فایل‌های قدیمی: هم public/uploads و هم storage/app/public */
    public static function locate(string $path): ?string
    {
        foreach ([Storage::disk('public')->path($path), storage_path('app/public/'.$path)] as $file) {
            if (is_file($file)) {
                return $file;
            }
        }

        return null;
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private static function read(string $file, string $field): GdImage
    {
        if (! function_exists('imagewebp')) {
            self::fail($field, 'افزونه‌ی GD با پشتیبانی WebP روی سرور فعال نیست. از هاست بخواهید آن را فعال کند.');
        }
        $info = @getimagesize($file);
        if ($info && $info[0] * $info[1] > self::MAX_PIXELS) {
            self::fail($field, 'ابعاد عکس بیش از حد بزرگ است.');
        }
        $image = @imagecreatefromstring((string) file_get_contents($file));
        if (! $image) {
            self::fail($field, 'این فایل قابل تبدیل نیست. یک عکس JPG، PNG، GIF، BMP یا WebP انتخاب کنید.');
        }
        imagepalettetotruecolor($image);

        // چرخش خودکار عکس‌های موبایل
        if (($info[2] ?? null) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $angle = match ((int) (@exif_read_data($file)['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
            if ($angle) {
                $image = imagerotate($image, $angle, 0);
            }
        }

        return $image;
    }

    private static function write(GdImage $image, int $maxSide, string $path): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $maxSide / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        $ok = imagewebp($out, null, 82);
        $data = ob_get_clean();

        if (! $ok || ! Storage::disk('public')->put($path, $data)) {
            self::fail('image', 'ذخیره‌ی عکس ناموفق بود؛ دسترسی نوشتن پوشه‌ی uploads را بررسی کنید.');
        }
    }
}
