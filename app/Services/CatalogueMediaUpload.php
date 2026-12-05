<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CatalogueMediaUpload
{
    public function image(UploadedFile $file, array &$written): array
    {
        $source = @imagecreatefromstring($file->get());
        if (! $source) {
            throw ValidationException::withMessages(['file' => 'The image could not be decoded.']);
        }

        $id = (string) Str::uuid();
        $path = $id.'.jpg';
        $small = $id.'-small.jpg';
        foreach ([$path => 1200, $small => 400] as $name => $limit) {
            $ratio = min(1, $limit / max(imagesx($source), imagesy($source)));
            $width = max(1, (int) round(imagesx($source) * $ratio));
            $height = max(1, (int) round(imagesy($source) * $ratio));
            $image = imagecreatetruecolor($width, $height);
            imagefill($image, 0, 0, imagecolorallocate($image, 250, 247, 240));
            imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            $key = 'catalogue-media/'.$name;
            $written[] = $key;
            if (! Storage::disk('local')->put($key, $this->jpeg($image))) {
                throw new RuntimeException('Cannot persist the product image.');
            }
        }

        return ['path' => '/catalogue-media/'.$path, 'small_path' => '/catalogue-media/'.$small, 'type' => 'image'];
    }

    private function jpeg(GdImage $image): string
    {
        ob_start();
        try {
            if (! imagejpeg($image, null, 84)) {
                throw new RuntimeException('Cannot encode the product image.');
            }

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
