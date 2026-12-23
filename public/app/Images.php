<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * Turns an upload into WebP files in media/, and an icon into two PNG files. The original is never stored:
 * decoding and re-encoding drops metadata such as GPS and anything that is not pixels.
 *
 * @phpstan-import-type Image from Types
 */
final class Images
{
    public const WIDTHS = [480, 960, 1920];
    public const ICON_SIZES = [32, 180];
    private const MAX_BYTES = 30 * 1024 * 1024;
    private const MAX_PIXELS = 50_000_000;
    private const QUALITY = 82;
    /** WebP holds no longer side; imagewebp() returns true for one and writes an empty file. */
    private const MAX_SIDE = 16383;

    public function __construct(private readonly string $dir)
    {
    }

    /** The largest upload in MB that both Baselayer and this server's PHP settings accept. */
    public static function limitMb(): int
    {
        $limits = [self::MAX_BYTES];
        foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
            $bytes = self::bytes((string) ini_get($setting));
            if ($bytes > 0) {
                $limits[] = $bytes;
            }
        }
        return max(1, intdiv(min($limits), 1024 * 1024));
    }

    /**
     * @param mixed $file one entry of $_FILES
     * @return Image|string|null the stored image, an error key for t(), or null when no file was sent
     */
    public function store(mixed $file): array|string|null
    {
        $source = $this->read($file);
        if (!$source instanceof \GdImage) {
            return $source;
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $id = random_id();
        $targets = array_values(array_filter(self::WIDTHS, static fn (int $w): bool => $w < $width));
        if ($width <= max(self::WIDTHS)) {
            $targets[] = $width;
        }
        if ($height * min($width, max(self::WIDTHS)) / $width > self::MAX_SIDE) {
            return 'err_image_tall';
        }
        // On a source 1 or 2 pixels high, IMG_BICUBIC crashes PHP.
        $mode = $height < 3 ? IMG_BILINEAR_FIXED : IMG_BICUBIC;
        foreach ($targets as $target) {
            $scaled = $target === $width ? $source : imagescale($source, $target, max(1, (int) round($height * $target / $width)), $mode);
            $path = $this->path($id, $target);
            $ok = $scaled !== false && imagealphablending($scaled, false) && imagesavealpha($scaled, true)
                && imagewebp($scaled, $path . '.tmp', self::QUALITY) && filesize($path . '.tmp') > 0 && rename($path . '.tmp', $path);
            if (!$ok) {
                @unlink($path . '.tmp');
                $this->delete(['id' => $id, 'widths' => $targets]);
                return 'err_image_write';
            }
            chmod($path, 0644);
        }
        return ['id' => $id, 'w' => $width, 'h' => $height, 'widths' => $targets, 'alt' => '', 'credit' => ''];
    }

    /**
     * The site's icon: the centred square of the upload as PNG, in the sizes of a browser tab and a home screen.
     *
     * @param mixed $file one entry of $_FILES
     * @return array{id: string}|string|null the stored icon, an error key for t(), or null when no file was sent
     */
    public function storeIcon(mixed $file): array|string|null
    {
        $source = $this->read($file);
        if (!$source instanceof \GdImage) {
            return $source;
        }
        if (!function_exists('imagepng')) {
            return 'err_image_gd';
        }
        $side = min(imagesx($source), imagesy($source));
        $x = intdiv(imagesx($source) - $side, 2);
        $y = intdiv(imagesy($source) - $side, 2);
        $id = random_id();
        foreach (self::ICON_SIZES as $size) {
            $canvas = imagecreatetruecolor($size, $size);
            $path = $this->iconPath($id, $size);
            // Blending off: the copy writes the source's alpha instead of mixing it with the black canvas.
            $ok = imagealphablending($canvas, false) && imagesavealpha($canvas, true)
                && imagecopyresampled($canvas, $source, 0, 0, $x, $y, $size, $size, $side, $side)
                && imagepng($canvas, $path . '.tmp', 9) && rename($path . '.tmp', $path);
            if (!$ok) {
                @unlink($path . '.tmp');
                $this->deleteIcon($id);
                return 'err_image_write';
            }
            chmod($path, 0644);
        }
        return ['id' => $id];
    }

    public function deleteIcon(string $id): void
    {
        foreach (self::ICON_SIZES as $size) {
            @unlink($this->iconPath($id, $size));
        }
    }

    /**
     * Every check of an upload, up to the decoded and upright image; media/ exists afterwards.
     *
     * @param mixed $file one entry of $_FILES
     * @return \GdImage|string|null the image, an error key for t(), or null when no file was sent
     */
    private function read(mixed $file): \GdImage|string|null
    {
        if (!is_array($file) || !is_int($file['error'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return 'err_image_size';
        }
        $tmp = $file['tmp_name'] ?? null;
        if ($file['error'] !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)) {
            return 'err_image_upload';
        }
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromjpeg')) {
            return 'err_image_gd';
        }
        if (filesize($tmp) > self::MAX_BYTES) {
            return 'err_image_size';
        }
        $info = @getimagesize($tmp);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return 'err_image_type';
        }
        [$width, $height, $type] = $info;
        $orientation = $type === IMAGETYPE_JPEG ? self::orientation((string) file_get_contents($tmp, false, null, 0, 256 * 1024)) : 1;
        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS || !self::fitsMemory($width * $height, $orientation >= 3)) {
            return 'err_image_pixels';
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            IMAGETYPE_PNG => @imagecreatefrompng($tmp),
            default => @imagecreatefromwebp($tmp),
        };
        if ($source === false) {
            return 'err_image_type';
        }
        $source = self::upright($source, $orientation);
        imagepalettetotruecolor($source);
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0755, true) && !is_dir($this->dir)) {
            return 'err_image_write';
        }
        return $source;
    }

    /** @param array{id: string, widths: list<int>, ...}|null $image */
    public function delete(?array $image): void
    {
        foreach ($image['widths'] ?? [] as $width) {
            @unlink($this->path($image['id'], $width));
        }
    }

    private function path(string $id, int $width): string
    {
        return $this->dir . '/' . $id . '-' . $width . '.webp';
    }

    private function iconPath(string $id, int $size): string
    {
        return $this->dir . '/' . $id . '-' . $size . '.png';
    }

    /**
     * GD needs about 5 bytes per pixel for the source plus the largest copy, and a full copy more to rotate.
     * Refuse what the limit cannot hold. A system libgd allocates outside the limit; MAX_PIXELS caps it there.
     */
    private static function fitsMemory(int $pixels, bool $rotates): bool
    {
        $need = (int) ($pixels * 5 * ($rotates ? 2.4 : 1.4)) + 32 * 1024 * 1024;
        $limit = self::bytes((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < $need) {
            @ini_set('memory_limit', (string) $need);
            $limit = self::bytes((string) ini_get('memory_limit'));
        }
        return $limit <= 0 || $limit >= $need;
    }

    private static function bytes(string $ini): int
    {
        $value = (int) $ini;
        return match (strtolower(substr(trim($ini), -1))) {
            'g' => $value * 1024 ** 3,
            'm' => $value * 1024 ** 2,
            'k' => $value * 1024,
            default => $value,
        };
    }

    /** Applies the EXIF orientation, which re-encoding would otherwise lose. */
    private static function upright(\GdImage $image, int $orientation): \GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        // imagerotate() turns counter-clockwise.
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };
        $rotated = $angle === 0 ? $image : imagerotate($image, $angle, 0);
        return $rotated === false ? $image : $rotated;
    }

    /**
     * Reads EXIF tag 0x0112 from the head of a JPEG. Own reader: the exif extension is missing on many hosts.
     *
     * @return int 1 to 8; 1 means upright or unknown
     */
    public static function orientation(string $head): int
    {
        $start = strpos($head, "Exif\0\0");
        if ($start === false) {
            return 1;
        }
        $tiff = substr($head, $start + 6);
        $order = substr($tiff, 0, 2);
        if (($order !== 'II' && $order !== 'MM') || strlen($tiff) < 14) {
            return 1;
        }
        $short = $order === 'II' ? 'v' : 'n';
        $long = $order === 'II' ? 'V' : 'N';
        $read = static function (string $format, int $at) use ($tiff): int {
            $value = unpack($format, $tiff, $at);
            return $value === false || !is_int($value[1] ?? null) ? 0 : $value[1];
        };
        $ifd = $read($long, 4);
        if ($ifd + 2 > strlen($tiff)) {
            return 1;
        }
        $count = $read($short, $ifd);
        for ($i = 0; $i < $count; $i++) {
            $entry = $ifd + 2 + $i * 12;
            if ($entry + 12 > strlen($tiff)) {
                break;
            }
            if ($read($short, $entry) === 0x0112) {
                $value = $read($short, $entry + 8);
                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }
        return 1;
    }
}
