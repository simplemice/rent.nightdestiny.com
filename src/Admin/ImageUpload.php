<?php

declare(strict_types=1);

namespace Rent\Admin;

/**
 * Car photo uploads from the admin. Files are verified as real images and re-encoded (strips any embedded payload),
 * resized to max 1600 px, saved as PNG (keeps transparency) + a WebP copy for fast loading, under assets/uploads/cars/
 * with random names. Requires the PHP GD extension (php8.x-gd).
 */
final class ImageUpload
{
    private const DIR = 'uploads/cars';
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_SIDE = 1600;

    /** @return string path relative to /assets/ (stored in the database) */
    public static function store(array $file, string $slug): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(match ($file['error'] ?? 0) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Файл слишком большой (максимум 10 МБ).',
                UPLOAD_ERR_NO_FILE => 'Файл не выбран.',
                default => 'Ошибка загрузки файла.',
            });
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new \RuntimeException('Ошибка загрузки файла.');
        }
        if (filesize($file['tmp_name']) > self::MAX_BYTES) {
            throw new \RuntimeException('Файл слишком большой (максимум 10 МБ).');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new \RuntimeException('Это не изображение JPG, PNG или WebP.');
        }
        if (!function_exists('imagecreatefromstring')) {
            throw new \RuntimeException('На сервере нет PHP GD (apt install php'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'-gd).');
        }
        $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
        if (!$src) {
            throw new \RuntimeException('Не удалось прочитать изображение.');
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $dir = APP_ROOT.'/assets/'.self::DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new \RuntimeException('Папка assets/uploads недоступна для записи (chown -R www-data assets/uploads).');
        }
        $name = (\Rent\Catalog::slugify($slug) ?: 'car').'-'.bin2hex(random_bytes(4));
        $png = $dir.'/'.$name.'.png';
        if (!@imagepng($dst, $png, 6)) {
            throw new \RuntimeException('Не удалось сохранить файл (проверьте права на assets/uploads).');
        }
        if (function_exists('imagewebp')) {
            @imagewebp($dst, $dir.'/'.$name.'.webp', 82);
        }

        return self::DIR.'/'.$name.'.png';
    }

    /** Remove an uploaded file (+ its WebP copy). Original photos in assets/img/ are never deleted. */
    public static function delete(string $rel): void
    {
        if (!str_starts_with($rel, self::DIR.'/') || str_contains($rel, '..')) {
            return;
        }
        $base = APP_ROOT.'/assets/'.$rel;
        @unlink($base);
        @unlink((string)preg_replace('/\.png$/', '.webp', $base));
    }

    /** $_FILES[x] with multiple files → list of single-file arrays. */
    public static function normalizeMulti(array $f): array
    {
        if (!isset($f['name']) || !is_array($f['name'])) {
            return [];
        }
        $out = [];
        foreach ($f['name'] as $i => $n) {
            if ($n === '' || ($f['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }

        return $out;
    }
}
