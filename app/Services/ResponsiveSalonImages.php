<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ResponsiveSalonImages
{
    public function store(UploadedFile $file, string $directory, string $field): string
    {
        if (! function_exists('imagewebp')) {
            $path = $file->store($directory, 'public');
            if (! $path) {
                throw new RuntimeException(__('admin_messages.the_image_could_not_be_saved'));
            }

            return $path;
        }
        $size = getimagesize($file->getPathname());
        if (! $size || $size[0] * $size[1] > 16000000) {
            throw ValidationException::withMessages([$field => __('admin_messages.choose_an_image_of_16_megapixels_or_less')]);
        }

        $image = imagecreatefromstring($file->getContent());
        if (! $image) {
            throw ValidationException::withMessages([$field => __('admin_messages.the_image_could_not_be_read_choose_a')]);
        }
        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($file->getPathname())['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, IMG_FLIP_HORIZONTAL);
            }
            $rotation = match ($orientation) {
                3, 4 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if ($rotation) {
                $image = imagerotate($image, $rotation, 0);
            }
        }

        $width = min(1600, imagesx($image));
        $master = $directory.'/r'.$width.'x'.Str::random(40).'.webp';
        $written = [];
        try {
            foreach ($this->variants($master, $width) as $targetWidth => $path) {
                $written[] = $path;
                $this->write($image, $targetWidth, $path);
            }
        } catch (Throwable $error) {
            Storage::disk('public')->delete($written);
            throw $error;
        }

        return $master;
    }

    public function srcset(?string $path): ?string
    {
        if (! $path || ! preg_match('/^r(\d+)x[a-zA-Z0-9]{40}\.webp$/', basename($path), $matches)) {
            return null;
        }
        $sources = [];
        foreach ($this->variants($path, (int) $matches[1]) as $width => $variant) {
            if ($path === $variant || Storage::disk('public')->exists($variant)) {
                $sources[] = asset('storage/'.$variant).' '.$width.'w';
            }
        }

        return implode(', ', $sources);
    }

    /** @return array<int, string> */
    private function variants(string $master, int $width): array
    {
        $paths = [];
        foreach ([480, 800] as $target) {
            if ($target < $width) {
                $paths[$target] = substr($master, 0, -5).'-'.$target.'.webp';
            }
        }
        $paths[$width] = $master;

        return $paths;
    }

    private function write(GdImage $image, int $width, string $path): void
    {
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $result = imagecreatetruecolor($width, $height);
        imagealphablending($result, false);
        imagesavealpha($result, true);
        imagecopyresampled($result, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        $stream = fopen('php://temp', 'w+b');
        try {
            if (! imagewebp($result, $stream, 80) || ftell($stream) === 0) {
                throw new RuntimeException(__('admin_messages.the_webp_image_could_not_be_created'));
            }
            rewind($stream);
            if (! Storage::disk('public')->put($path, $stream)) {
                throw new RuntimeException(__('admin_messages.the_image_could_not_be_saved'));
            }
        } finally {
            fclose($stream);
        }
    }
}
